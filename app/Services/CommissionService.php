<?php

namespace App\Services;

use App\Models\CommissionEntry;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\SalesReturnLine;
use Illuminate\Support\Facades\DB;

class CommissionService
{
    /**
     * تُستدعى بعد ترحيل فاتورة بيع محدد فيها بائع — تحسب عمولته وتحفظها كسجل واحد،
     * بدون أي تأثير على منطق الترحيل المحاسبي نفسه (مجرد أثر جانبي اختياري).
     */
    public function recordForInvoice(SalesInvoice $invoice): ?CommissionEntry
    {
        if (! $invoice->seller_id) {
            return null;
        }

        if (CommissionEntry::where('employee_id', $invoice->seller_id)
            ->where('sales_invoice_id', $invoice->id)
            ->exists()) {
            return null;
        }

        $setting = $invoice->seller?->commissionSetting;

        if (! $setting || ! $setting->enabled || ! $setting->method) {
            return null;
        }

        $invoice->loadMissing('lines.jewelryItem.variantValues');

        [$amount, $details] = match ($setting->method) {
            'invoice_percent' => $this->calcInvoicePercent($invoice, $setting),
            'profit_percent' => $this->calcProfitPercent($invoice, $setting),
            'fixed_per_invoice' => $this->calcFixedPerInvoice($setting),
            'gem_rates' => $this->calcGemRates($invoice, $setting),
            default => [0, []],
        };

        $amount = round((float) $amount, 2);

        if ($amount <= 0) {
            return null;
        }

        return DB::transaction(fn () => CommissionEntry::create([
            'employee_id' => $invoice->seller_id,
            'sales_invoice_id' => $invoice->id,
            'method' => $setting->method,
            'amount' => $amount,
            'details' => $details,
        ]));
    }

    public function reverseForReturn(SalesReturn $return): float
    {
        $return->loadMissing('lines.salesInvoiceLine.jewelryItem', 'salesInvoice.lines');
        $entry = CommissionEntry::where('sales_invoice_id', $return->sales_invoice_id)
            ->lockForUpdate()
            ->first();

        if (! $entry) {
            return 0.0;
        }

        $details = $entry->details ?? [];
        $amount = match ($entry->method) {
            'invoice_percent' => $this->returnedInvoiceCommission($return, $details),
            'profit_percent' => $this->returnedProfitCommission($return, $details),
            'fixed_per_invoice' => $this->isInvoiceFullyReturned($return) ? (float) $entry->amount : 0.0,
            'gem_rates' => $this->returnedGemCommission($return, $details),
            default => 0.0,
        };

        $remaining = max(0, round((float) $entry->amount - (float) $entry->reversed_amount, 2));
        $amount = min($remaining, max(0, round($amount, 2)));
        if ($amount <= 0) {
            return 0.0;
        }

        $entry->update([
            'reversed_amount' => round((float) $entry->reversed_amount + $amount, 2),
        ]);

        return $amount;
    }

    private function returnedInvoiceCommission(SalesReturn $return, array $details): float
    {
        $percent = (float) ($details['percent'] ?? 0);
        $total = $return->lines->sum(fn ($line) => $line->salesInvoiceLine->grossAmount($return->salesInvoice?->tax_mode)
        );

        return (float) $total * $percent / 100;
    }

    private function returnedProfitCommission(SalesReturn $return, array $details): float
    {
        $percent = (float) ($details['percent'] ?? 0);
        $profit = $return->lines->sum(function ($line) {
            $saleLine = $line->salesInvoiceLine;

            return (float) $saleLine->line_total - (float) optional($saleLine->jewelryItem)->total_cost;
        });

        return max(0, (float) $profit) * $percent / 100;
    }

    private function returnedGemCommission(SalesReturn $return, array $details): float
    {
        $itemIds = $return->lines->pluck('jewelry_item_id')->map(fn ($id) => (int) $id);

        return (float) collect($details['breakdown'] ?? [])
            ->filter(fn ($row) => $itemIds->contains((int) ($row['item_id'] ?? 0)))
            ->sum('amount');
    }

    private function isInvoiceFullyReturned(SalesReturn $return): bool
    {
        $invoiceLineIds = $return->salesInvoice->lines->pluck('id');
        $returnedLineIds = SalesReturnLine::whereIn('sales_invoice_line_id', $invoiceLineIds)
            ->where(function ($query) use ($return) {
                $query->where('sales_return_id', $return->id)
                    ->orWhereHas('salesReturn', fn ($q) => $q->where('status', 'posted'));
            })
            ->pluck('sales_invoice_line_id')
            ->unique();

        return $invoiceLineIds->diff($returnedLineIds)->isEmpty();
    }

    private function calcInvoicePercent(SalesInvoice $invoice, $setting): array
    {
        $percent = (float) ($setting->invoice_percent ?? 0);
        $amount = (float) $invoice->total * $percent / 100;

        return [$amount, ['invoice_total' => (float) $invoice->total, 'percent' => $percent]];
    }

    private function calcProfitPercent(SalesInvoice $invoice, $setting): array
    {
        $cost = round((float) $invoice->lines->sum(fn ($line) => (float) optional($line->jewelryItem)->total_cost), 2);
        $profit = round((float) $invoice->subtotal - $cost, 2);
        $percent = (float) ($setting->profit_percent ?? 0);
        $amount = $profit * $percent / 100;

        return [$amount, ['profit' => $profit, 'percent' => $percent]];
    }

    private function calcFixedPerInvoice($setting): array
    {
        $amount = (float) ($setting->fixed_per_invoice ?? 0);

        return [$amount, ['fixed_per_invoice' => $amount]];
    }

    private function calcGemRates(SalesInvoice $invoice, $setting): array
    {
        $variantRates = $setting->variantRates()->pluck('rate', 'variant_definition_id');
        $goldRate = (float) ($setting->gold_rate ?? 0);

        $amount = 0.0;
        $breakdown = [];

        foreach ($invoice->lines as $line) {
            $item = $line->jewelryItem;
            if (! $item) {
                continue;
            }

            if ($goldRate > 0 && (float) $item->weight_g > 0) {
                $goldAmount = (float) $item->weight_g * $goldRate;
                $amount += $goldAmount;
                $breakdown[] = ['type' => 'gold', 'item_id' => $item->id, 'weight_g' => (float) $item->weight_g, 'rate' => $goldRate, 'amount' => round($goldAmount, 2)];
            }

            foreach ($item->variantValues as $value) {
                $rate = (float) ($variantRates[$value->variant_definition_id] ?? 0);
                if ($rate <= 0) {
                    continue;
                }

                $variantAmount = (float) $value->value * $rate;
                $amount += $variantAmount;
                $breakdown[] = ['type' => 'variant', 'item_id' => $item->id, 'variant_definition_id' => $value->variant_definition_id, 'value' => (float) $value->value, 'rate' => $rate, 'amount' => round($variantAmount, 2)];
            }
        }

        return [$amount, ['breakdown' => $breakdown]];
    }
}
