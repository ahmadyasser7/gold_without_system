<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\ItemMovement;
use App\Models\JewelryItem;
use App\Models\Quotation;
use App\Models\SalesInvoice;
use App\Support\SalesLineTaxCalculator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * تعديل سند الأمانة (قرار المالك: التعديل مسموح دائمًا حتى لو ارتبط السند بفاتورة/مرتجع).
 * نقارن الأسطر القديمة بالجديدة: إضافة ⇒ حجز، حذف ⇒ تحرير الحجز، تغيّر السعر ⇒ تحديث. لا نمنع إلا حيث يستحيل ماديًا
 * (قطعة بيعت/تخص فاتورة/مرتبطة بمرتجع...) ونشرح السبب. كل تعديل يُسجَّل بسجل الأنشطة (من/متى/ماذا).
 */
class QuotationEditService
{
    /** full: السند ساري فتُعدَّل الأسطر والعميل والضريبة؛ header: محوَّل/ملغى فتُعدَّل الصلاحية والملاحظات وسعر الذهب فقط. */
    public function mode(Quotation $quotation): string
    {
        return in_array($quotation->status, ['draft', 'sent', 'approved'], true) ? 'full' : 'header';
    }

    public function invoiceOf(Quotation $quotation): ?SalesInvoice
    {
        return SalesInvoice::where('source_type', 'quotation')->where('source_id', $quotation->id)->latest('id')->first();
    }

    /** المستندات المرتبطة (فاتورة محوَّلة + مرتجعات أمانة) لتنبيه صفحة التعديل. */
    public function linked(Quotation $quotation): array
    {
        $quotation->loadMissing('returns');

        return ['invoice' => $this->invoiceOf($quotation), 'returns' => $quotation->returns];
    }

    /**
     * حالة كل سطر نشط: هل يُحذف/يتغيّر سعره، وإن لم يجز فالسبب. الأسطر المحرَّرة (مرتجعة) تاريخ فقط ولا تظهر هنا.
     *
     * @return Collection<int,array{line:\App\Models\QuotationLine,can_remove:bool,can_price:bool,reason:?string}>
     */
    public function lineStates(Quotation $quotation): Collection
    {
        $quotation->loadMissing('lines.jewelryItem', 'lines.returnLines.quotationReturn');
        $mode = $this->mode($quotation);
        $statusLabels = ['sold' => 'مباعة', 'in_stock' => 'في المخزون', 'store_reserved' => 'محجوزة بالمتجر', 'reserved' => 'محجوزة'];

        return $quotation->lines->whereNull('released_at')->values()->map(function ($line) use ($mode, $quotation, $statusLabels) {
            $code = $line->jewelryItem?->item_code ?? '#'.$line->id;
            $state = ['line' => $line, 'can_remove' => true, 'can_price' => true, 'reason' => null];

            if ($mode === 'header') {
                $why = $quotation->status === 'converted'
                    ? 'السند محوَّل لفاتورة بيع والقطعة "'.$code.'" على الفاتورة؛ لتغييرها عدّل الفاتورة نفسها.'
                    : 'السند ملغى وقطعه محرَّرة.';

                return [...$state, 'can_remove' => false, 'can_price' => false, 'reason' => $why];
            }
            if ($line->jewelryItem?->status !== 'reserved') {
                $st = $statusLabels[$line->jewelryItem?->status] ?? (string) $line->jewelryItem?->status;

                return [...$state, 'can_remove' => false, 'can_price' => false,
                    'reason' => 'القطعة "'.$code.'" لم تعد محجوزة لهذا السند (حالتها الآن «'.$st.'») فلا يمكن حذفها أو تغيير سعرها.'];
            }
            if ($line->returnLines->isNotEmpty()) {
                $rl = $line->returnLines->first();
                $no = $rl->quotationReturn?->return_no ?? '';

                return [...$state, 'can_remove' => false,
                    'reason' => 'القطعة "'.$code.'" مرتبطة بمرتجع أمانة '.$no.' فلا يمكن حذفها قبل معالجته (يمكن تغيير سعرها).'];
            }

            return $state;
        });
    }

    /**
     * @param  array{party_id:int,valid_until:?string,gold_rate_sar:mixed,tax_mode:string,notes:?string,lines?:array}  $v
     * @return array{changed:bool,added:array,removed:array,price_changed:array,header:array,total_before:float,total_after:float}
     */
    public function update(Quotation $quotation, array $v): array
    {
        return DB::transaction(function () use ($quotation, $v) {
            $quotation = Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();
            $quotation->load('customer', 'lines.jewelryItem', 'lines.returnLines.quotationReturn');
            $mode = $this->mode($quotation);
            $totalBefore = (float) $quotation->total;
            $summary = ['changed' => false, 'added' => [], 'removed' => [], 'price_changed' => [], 'header' => [], 'total_before' => $totalBefore, 'total_after' => $totalBefore];
            $header = [];

            // ===== الرأس =====
            $newUntil = ! empty($v['valid_until']) ? date('Y-m-d', strtotime((string) $v['valid_until'])) : null;
            if (($quotation->valid_until?->toDateString()) !== $newUntil) {
                $header['valid_until'] = [$quotation->valid_until?->toDateString(), $newUntil];
            }
            $newGold = ($v['gold_rate_sar'] ?? null) === null || $v['gold_rate_sar'] === '' ? null : round((float) $v['gold_rate_sar'], 2);
            $oldGold = $quotation->gold_rate_sar === null ? null : round((float) $quotation->gold_rate_sar, 2);
            if ($newGold !== $oldGold) {
                $header['gold_rate_sar'] = [$oldGold, $newGold];
            }
            $newNotes = ($v['notes'] ?? null) === '' ? null : ($v['notes'] ?? null);
            if (($quotation->notes ?: null) !== $newNotes) {
                $header['notes'] = [$quotation->notes, $newNotes];
            }

            $updates = ['valid_until' => $newUntil, 'gold_rate_sar' => $newGold, 'notes' => $newNotes, 'pricing_data' => [...($quotation->pricing_data ?? []), 'gold_rate_sar' => $newGold]];

            if ($mode === 'full') {
                if ((int) $v['party_id'] !== (int) $quotation->customer_id) {
                    $linked = $this->linked($quotation);
                    if ($linked['invoice'] || $linked['returns']->isNotEmpty()) {
                        throw ValidationException::withMessages(['party_id' => 'لا يمكن تغيير العميل لأن السند مرتبط بمستندات (مرتجع أمانة/فاتورة) باسم العميل الحالي.']);
                    }
                    $header['customer'] = [$quotation->customer?->name, Customer::find($v['party_id'])?->name];
                    $updates['customer_id'] = (int) $v['party_id'];
                }
                if ($v['tax_mode'] !== $quotation->tax_mode) {
                    $header['tax_mode'] = [$quotation->tax_mode, $v['tax_mode']];
                    $updates['tax_mode'] = $v['tax_mode'];
                }
                $this->applyLines($quotation, $v['lines'] ?? [], $summary);
            }

            $summary['header'] = $header;
            $summary['changed'] = $header || $summary['added'] || $summary['removed'] || $summary['price_changed'];
            if (! $summary['changed']) {
                return $summary;
            }

            $quotation->update($updates);

            if ($mode === 'full') {
                $quotation->load('lines.jewelryItem');
                $taxMode = $quotation->tax_mode;
                $calc = $quotation->lines->map(fn ($l) => SalesLineTaxCalculator::calculate((float) $l->unit_price, (float) ($l->jewelryItem?->cost ?? 0), (string) ($l->jewelryItem?->condition ?: 'new'), $taxMode));
                $quotation->update([
                    'subtotal' => round($calc->sum('subtotal'), 2), 'tax' => round($calc->sum('tax'), 2), 'total' => round($calc->sum('total'), 2),
                ]);
            }
            $summary['total_after'] = (float) $quotation->fresh()->total;

            $this->log($quotation, $summary);

            return $summary;
        });
    }

    private function applyLines(Quotation $quotation, array $submitted, array &$summary): void
    {
        $states = $this->lineStates($quotation)->keyBy(fn ($s) => $s['line']->jewelry_item_id);
        $subByItem = [];
        foreach (array_values($submitted) as $i => $l) {
            $iid = (int) $l['jewelry_item_id'];
            if (isset($subByItem[$iid])) {
                throw ValidationException::withMessages(['lines.'.$i.'.jewelry_item_id' => 'القطعة مكررة في السند.']);
            }
            $subByItem[$iid] = ['i' => $i, 'price' => round((float) $l['unit_price'], 2)];
        }
        if (! $subByItem) {
            throw ValidationException::withMessages(['lines' => 'يجب أن يبقى بالسند قطعة واحدة على الأقل (لإنهاء السند كاملًا استخدم «إلغاء السند»).']);
        }

        // 1) الحذف: الأسطر النشطة غير الموجودة بالمُرسَل — لا يُسمح إلا إن أمكن مادّيًا.
        foreach ($states as $iid => $st) {
            if (isset($subByItem[$iid])) {
                continue;
            }
            if (! $st['can_remove']) {
                throw ValidationException::withMessages(['lines' => $st['reason']]);
            }
            $item = JewelryItem::whereKey($iid)->lockForUpdate()->first();
            $st['line']->delete();
            $item->update(['status' => 'in_stock']);
            $this->movement($item, $quotation, 'released');
            $summary['removed'][] = $item->item_code;
        }

        // 2) التعديل (تغيّر السعر) والإضافة.
        foreach ($subByItem as $iid => $s) {
            if ($st = $states->get($iid)) {
                $old = round((float) $st['line']->unit_price, 2);
                if ($old !== $s['price']) {
                    if (! $st['can_price']) {
                        throw ValidationException::withMessages(['lines.'.$s['i'].'.unit_price' => $st['reason']]);
                    }
                    $st['line']->update(['unit_price' => $s['price'], 'line_total' => $s['price']]);
                    $summary['price_changed'][] = ['code' => $st['line']->jewelryItem->item_code, 'from' => $old, 'to' => $s['price']];
                }

                continue;
            }
            $item = JewelryItem::whereKey($iid)->lockForUpdate()->first();
            if (! $item) {
                throw ValidationException::withMessages(['lines.'.$s['i'].'.jewelry_item_id' => 'إحدى القطع المختارة غير متوفرة للحجز حاليًا.']);
            }
            if ($item->status === 'store_reserved') {
                throw ValidationException::withMessages(['lines.'.$s['i'].'.jewelry_item_id' => 'القطعة "'.$item->item_code.'" محجوزة حاليًا لعميل عبر المتجر الإلكتروني، ولا يمكن حجزها يدويًا الآن.']);
            }
            if ($item->status !== 'in_stock') {
                throw ValidationException::withMessages(['lines.'.$s['i'].'.jewelry_item_id' => 'القطعة "'.$item->item_code.'" غير متوفرة للحجز حاليًا (ليست في المخزون).']);
            }
            $quotation->lines()->create(['jewelry_item_id' => $item->id, 'qty' => 1, 'unit_price' => $s['price'], 'line_total' => $s['price']]);
            $item->update(['status' => 'reserved']);
            $this->movement($item, $quotation, 'reserved');
            $summary['added'][] = $item->item_code;
        }
    }

    private function movement(JewelryItem $item, Quotation $quotation, string $type): void
    {
        ItemMovement::create([
            'jewelry_item_id' => $item->id, 'movement_type' => $type, 'ref_type' => 'quotation', 'ref_id' => $quotation->id,
            'ref_no' => $quotation->quotation_no, 'party_name' => $quotation->customer?->name, 'amount' => null, 'moved_at' => now(),
        ]);
    }

    private function log(Quotation $quotation, array $s): void
    {
        $parts = [];
        if ($s['added']) {
            $parts[] = 'إضافة وحجز: '.implode('، ', $s['added']);
        }
        if ($s['removed']) {
            $parts[] = 'حذف وتحرير: '.implode('، ', $s['removed']);
        }
        if ($s['price_changed']) {
            $parts[] = 'تغيير سعر: '.implode('، ', array_map(fn ($p) => $p['code'].' ('.$p['from'].'→'.$p['to'].')', $s['price_changed']));
        }
        $labels = ['valid_until' => 'صالح حتى', 'gold_rate_sar' => 'سعر الذهب', 'notes' => 'الملاحظات', 'customer' => 'العميل', 'tax_mode' => 'نوع الضريبة'];
        foreach ($s['header'] as $k => $_) {
            $parts[] = 'تعديل '.$labels[$k];
        }
        if (round($s['total_before'], 2) !== round($s['total_after'], 2)) {
            $parts[] = 'الإجمالي: '.number_format($s['total_before'], 2).'→'.number_format($s['total_after'], 2);
        }
        $linked = $this->linked($quotation);
        $links = $linked['returns']->count() + ($linked['invoice'] ? 1 : 0);

        ActivityLogger::log('document_edit', $quotation, 'تعديل سند الأمانة '.$quotation->quotation_no.($parts ? ' — '.implode(' | ', $parts) : '').($links ? ' (السند مرتبط بـ'.$links.' مستند)' : ''), [
            'added' => $s['added'], 'removed' => $s['removed'], 'price_changed' => $s['price_changed'], 'header' => $s['header'],
            'total_before' => $s['total_before'], 'total_after' => $s['total_after'], 'linked_documents' => $links,
        ]);
    }
}
