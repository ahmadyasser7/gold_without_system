<?php

namespace App\Services;

use App\Models\SalesInvoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * كشف "تجزئة المعاملات" — المرحلة 4 من ميزة "سجل مخاطر العميل" (راجع
 * customer_risk_record_design_approved.md). طبقة حذر داخلية إضافية فقط، وليست التزامًا رسميًا.
 *
 * يبحث بجدول sales_invoices مباشرة (بدون سجل عميل مستقل) عن فواتير نقدية (walk-in) متكررة
 * بنفس رقم الهاتف أو رقم الهوية (أيهما توفر) خلال نافذة 30 يوم — نمط قد يشير لتفادي تسجيل
 * عميل رسمي أو تفادي تجاوز حد المعاملة النقدية دفعة واحدة. تنبيه فقط، لا يمنع أي حفظ.
 */
class WalkInStructuringDetector
{
    public const WINDOW_DAYS = 30;

    public const THRESHOLD = 3;

    /**
     * @return array{count:int, window_days:int, invoices:array<int,array{id:int,invoice_no:string,date:\Illuminate\Support\Carbon}>}|null
     */
    public function detect(?string $phone, ?string $identityNumber, ?int $excludeInvoiceId = null): ?array
    {
        $phone = $this->normalize($phone);
        $identityNumber = $this->normalize($identityNumber);

        if ($phone === null && $identityNumber === null) {
            return null;
        }

        $matches = $this->matchingInvoices($phone, $identityNumber, $excludeInvoiceId);

        if ($matches->count() < self::THRESHOLD) {
            return null;
        }

        return [
            'count' => $matches->count(),
            'window_days' => self::WINDOW_DAYS,
            'invoices' => $matches->map(fn (SalesInvoice $invoice) => [
                'id' => $invoice->id,
                'invoice_no' => $invoice->invoice_no,
                'date' => $invoice->created_at,
            ])->all(),
        ];
    }

    /**
     * كل أنماط التكرار الحالية بمساحة العمل — تُستخدم بشاشة المراجعة
     * (sales-invoices/walk-in-patterns.blade.php). تجمع الفواتير النقدية غير الملغاة بآخر 30
     * يوم حسب الهاتف ثم حسب رقم الهوية (منفصلين — كل قيمة تُعامل كمفتاح تكرار مستقل، تمامًا
     * كمعيار المطابقة بـdetect())، وتُرجع فقط المجموعات اللي وصلت العتبة.
     *
     * @return Collection<int, array{type:string, value:string, count:int, invoices:array, last_date:\Illuminate\Support\Carbon}>
     */
    public function currentPatterns(): Collection
    {
        $since = Carbon::now()->subDays(self::WINDOW_DAYS);

        $invoices = $this->baseQuery($since)->get(['id', 'invoice_no', 'created_at', 'walk_in_phone', 'walk_in_identity_number']);

        $byPhone = $invoices->filter(fn (SalesInvoice $i) => $i->walk_in_phone !== null && trim($i->walk_in_phone) !== '')
            ->groupBy(fn (SalesInvoice $i) => trim($i->walk_in_phone));

        $byIdentity = $invoices->filter(fn (SalesInvoice $i) => $i->walk_in_identity_number !== null && trim($i->walk_in_identity_number) !== '')
            ->groupBy(fn (SalesInvoice $i) => trim($i->walk_in_identity_number));

        $patterns = collect();

        foreach ($byPhone as $phone => $group) {
            if ($group->count() >= self::THRESHOLD) {
                $patterns->push($this->patternRow('phone', $phone, $group));
            }
        }

        foreach ($byIdentity as $identity => $group) {
            if ($group->count() >= self::THRESHOLD) {
                $patterns->push($this->patternRow('identity', $identity, $group));
            }
        }

        return $patterns->sortByDesc('last_date')->values();
    }

    private function patternRow(string $type, string $value, Collection $group): array
    {
        return [
            'type' => $type,
            'value' => $value,
            'count' => $group->count(),
            'invoices' => $group->sortByDesc('created_at')->map(fn (SalesInvoice $i) => [
                'id' => $i->id,
                'invoice_no' => $i->invoice_no,
                'date' => $i->created_at,
            ])->values()->all(),
            'last_date' => $group->max('created_at'),
        ];
    }

    /**
     * @return Collection<int, SalesInvoice>
     */
    private function matchingInvoices(?string $phone, ?string $identityNumber, ?int $excludeInvoiceId): Collection
    {
        $since = Carbon::now()->subDays(self::WINDOW_DAYS);

        return $this->baseQuery($since)
            ->when($excludeInvoiceId, fn ($q) => $q->where('id', '!=', $excludeInvoiceId))
            ->where(function ($q) use ($phone, $identityNumber) {
                $q->when($phone !== null, fn ($qq) => $qq->orWhere('walk_in_phone', $phone))
                    ->when($identityNumber !== null, fn ($qq) => $qq->orWhere('walk_in_identity_number', $identityNumber));
            })
            ->orderByDesc('created_at')
            ->get(['id', 'invoice_no', 'created_at']);
    }

    private function baseQuery(Carbon $since)
    {
        // نطاق العمل الحالي مُطبَّق تلقائيًا عبر BelongsToWorkspace بموديل SalesInvoice.
        // "نقدي" = customer_id فارغ (نفس التعريف المستخدم بـSalesInvoiceController::convertToCustomer()).
        return SalesInvoice::query()
            ->whereNull('customer_id')
            ->where('status', '!=', 'canceled')
            ->where('created_at', '>=', $since);
    }

    private function normalize(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
