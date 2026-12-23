<?php

namespace App\Services;

use App\Models\PriceQuote;
use App\Models\PriceQuoteLine;
use App\Models\PriceQuoteReturn;
use App\Models\PriceQuoteReturnLine;
use App\Models\SalesInvoiceLine;
use App\Models\SalesReturnLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * كميات «عرض السعر»: المعروض = المباع + المرتجع + الباقي لدى العميل.
 * المباع = أسطر فواتير البيع المرتبطة غير الملغاة (المسودة تحجز الوزن؛ إلغاؤها يعيده، وتعديل وزنها يغيّره).
 * مرتجع البيع على الفاتورة لا يعيد فتح العرض: الذهب عاد للمحل لا للعميل.
 * مرتجع العرض (return_remaining) لا تحجبه مسودة فاتورة: يُحسب فقط على المباع بفواتير مرحّلة والمرتجع السابق.
 */
class PriceQuoteService
{
    /** يجب أن يُستدعى داخل معاملة وقبل قراءة الكميات: كتابة على صف العرض تقفله حتى نهايتها. */
    public function lock(int $quoteId): void
    {
        PriceQuote::whereKey($quoteId)->increment('lock_version');
    }

    /**
     * @return array{lines: array<int, array<string, float>>, totals: array<string, float>, status: string}
     */
    public function progress(PriceQuote $quote, ?int $excludeInvoiceId = null, ?int $excludeReturnId = null): array
    {
        $lines = PriceQuoteLine::where('price_quote_id', $quote->id)->get(['id', 'weight_g']);
        $ids = $lines->pluck('id');

        $invoiceLines = SalesInvoiceLine::with('salesInvoice:id,status')
            ->whereIn('price_quote_line_id', $ids)
            ->whereHas('salesInvoice', fn ($q) => $q->where('status', '!=', 'canceled'))
            ->when($excludeInvoiceId, fn ($q) => $q->where('sales_invoice_id', '!=', $excludeInvoiceId))
            ->get();
        $returned = PriceQuoteReturnLine::whereIn('price_quote_line_id', $ids)
            ->whereIn('price_quote_return_id', PriceQuoteReturn::where('price_quote_id', $quote->id)->where('status', 'active')->when($excludeReturnId, fn ($q) => $q->where('id', '!=', $excludeReturnId))->select('id'))
            ->get()->groupBy('price_quote_line_id');
        $salesReturned = SalesReturnLine::whereIn('sales_invoice_line_id', $invoiceLines->pluck('id'))
            ->whereHas('salesReturn', fn ($q) => $q->where('status', 'posted'))
            ->get();

        $rows = [];
        foreach ($lines as $line) {
            $sales = $invoiceLines->where('price_quote_line_id', $line->id);
            $row = [
                'quoted' => (float) $line->weight_g,
                'sold' => round((float) $sales->sum('weight_g'), 3),
                'draft' => round((float) $sales->filter(fn ($s) => $s->salesInvoice->status === 'draft')->sum('weight_g'), 3),
                'returned' => round((float) ($returned->get($line->id)?->sum('weight_g') ?? 0), 3),
                'sales_returned' => round((float) $salesReturned->whereIn('sales_invoice_line_id', $sales->pluck('id')->all())->sum('weight_g_returned'), 3),
            ];
            $row['remaining'] = max(0.0, round($row['quoted'] - $row['sold'] - $row['returned'], 3));
            // المباع بفواتير مرحّلة فقط (المسودة تحجز الوزن للبيع لا للإرجاع).
            $row['sold_posted'] = round($row['sold'] - $row['draft'], 3);
            $row['return_remaining'] = max(0.0, round($row['quoted'] - $row['sold_posted'] - $row['returned'], 3));
            $rows[$line->id] = $row;
        }

        $totals = [];
        foreach (['quoted', 'sold', 'draft', 'returned', 'sales_returned', 'remaining', 'sold_posted', 'return_remaining'] as $key) {
            $totals[$key] = round((float) array_sum(array_column($rows, $key)), 3);
        }

        $status = $totals['remaining'] <= PriceQuote::EPSILON ? 'closed'
            : ($totals['sold'] + $totals['returned'] > PriceQuote::EPSILON ? 'partial' : 'open');

        return ['lines' => $rows, 'totals' => $totals, 'status' => $status];
    }

    /**
     * أوزان مختارة من أسطر العرض (بيع أو إرجاع) بعد التأكد أنها لا تتجاوز الباقي. يُستدعى بعد lock().
     *
     * @param  array<int|string, mixed>  $weights  [معرّف السطر => الوزن]، الفارغ يُتجاهل
     * @return array<int, array{line: PriceQuoteLine, weight: float}>
     */
    public function selectWeights(PriceQuote $quote, array $weights, bool $forReturn = false, ?int $excludeReturnId = null): array
    {
        $lines = $quote->lines()->get()->keyBy('id');
        $progress = $this->progress($quote, null, $excludeReturnId);
        $cap = $forReturn ? 'return_remaining' : 'remaining';
        $selected = [];

        foreach ($weights as $lineId => $weight) {
            if ($weight === null || $weight === '' || round((float) $weight, 3) <= 0) {
                continue;
            }

            $line = $lines->get((int) $lineId);
            if (! $line) {
                throw ValidationException::withMessages(['weights' => 'أحد الأسطر المختارة لا يتبع هذا العرض.']);
            }

            $weight = round((float) $weight, 3);
            $this->assertWithinRemaining($weight, $progress['lines'][$line->id][$cap]);
            $selected[] = ['line' => $line, 'weight' => $weight];
        }

        if (! $selected) {
            throw ValidationException::withMessages(['weights' => 'أدخل وزنًا لسطر واحد على الأقل.']);
        }

        return $selected;
    }

    /**
     * فحص أسطر فاتورة البيع المرتبطة بعروض قبل حفظها (إنشاءً أو تعديلًا). داخل معاملة.
     *
     * @param  array<int|string, array<string, mixed>>  $lines
     */
    public function assertInvoiceLines(array $lines, ?int $excludeInvoiceId = null): void
    {
        $linked = collect($lines)->filter(fn ($line) => ! empty($line['price_quote_line_id']));
        if ($linked->isEmpty()) {
            return;
        }

        // القفل أول استعلام بالمعاملة (بلا قراءة قبله) حتى لا تُقرأ الكميات بلقطة أقدم منه في MySQL.
        PriceQuote::whereIn('id', PriceQuoteLine::whereIn('id', $linked->pluck('price_quote_line_id'))->select('price_quote_id'))
            ->increment('lock_version');
        $quoteLines = PriceQuoteLine::whereIn('id', $linked->pluck('price_quote_line_id'))->get()->keyBy('id');
        $quoteIds = $quoteLines->pluck('price_quote_id')->unique()->values();

        $progress = [];
        foreach (PriceQuote::whereIn('id', $quoteIds)->get() as $quote) {
            $progress += $this->progress($quote, $excludeInvoiceId)['lines'];
        }

        foreach ($linked->groupBy('price_quote_line_id') as $lineId => $group) {
            $quoteLine = $quoteLines->get((int) $lineId);
            foreach ($group as $line) {
                if (($line['line_type'] ?? null) !== 'weight_pool' || (int) $line['product_category_id'] !== (int) $quoteLine?->product_category_id) {
                    throw ValidationException::withMessages(['lines' => 'لا يمكن تغيير تصنيف سطر محوَّل من عرض سعر — احذف السطر ليعود وزنه للعرض.']);
                }
            }
            $this->assertWithinRemaining(round((float) $group->sum('weight_g'), 3), $progress[(int) $lineId]['remaining']);
        }
    }

    /** @param  array<int|string, mixed>  $weights */
    public function createReturn(PriceQuote $quote, array $weights, string $date, ?string $notes): PriceQuoteReturn
    {
        return DB::transaction(function () use ($quote, $weights, $date, $notes) {
            $this->lock($quote->id);
            $selected = $this->selectWeights($quote, $weights, forReturn: true);

            $return = PriceQuoteReturn::create([
                'return_no' => PriceQuoteReturn::nextNumber(),
                'price_quote_id' => $quote->id,
                'return_date' => $date,
                'status' => 'active',
                'notes' => $notes,
                'created_by_employee_id' => current_employee()?->id,
            ]);
            foreach ($selected as $row) {
                $return->lines()->create(['price_quote_line_id' => $row['line']->id, 'weight_g' => $row['weight']]);
            }

            return $return;
        });
    }

    /**
     * تعديل مرتجع نشط (إضافة/حذف سطر أو تغيير وزن): تُستبدل أسطره بالأوزان الجديدة بعد التحقق من أنها لا تتجاوز ما بقي لدى العميل
     * دون احتساب هذا المرتجع نفسه. يُستدعى داخل معاملة المستدعي (الذي يستدعي المزامنة المحاسبية بعدها).
     *
     * @param  array<int|string, mixed>  $weights
     */
    public function updateReturn(PriceQuoteReturn $return, array $weights, string $date, ?string $notes): PriceQuoteReturn
    {
        $quote = $return->priceQuote;
        $this->lock($quote->id);
        $return->refresh();
        if ($return->status !== 'active') {
            throw ValidationException::withMessages(['weights' => 'لا يمكن تعديل مرتجع ملغى.']);
        }
        $selected = $this->selectWeights($quote, $weights, forReturn: true, excludeReturnId: $return->id);

        $return->update(['return_date' => $date, 'notes' => $notes]);
        $return->lines()->delete();
        foreach ($selected as $row) {
            $return->lines()->create(['price_quote_line_id' => $row['line']->id, 'weight_g' => $row['weight']]);
        }

        return $return;
    }

    private function assertWithinRemaining(float $weight, float $remaining): void
    {
        if ($weight > $remaining + PriceQuote::EPSILON) {
            throw ValidationException::withMessages([
                'weights' => 'الوزن المطلوب '.number_format($weight, 3).' جم أكبر من الباقي لدى العميل في العرض ('.number_format($remaining, 3).' جم).',
            ]);
        }
    }
}
