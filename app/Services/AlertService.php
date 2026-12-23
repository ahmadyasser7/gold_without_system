<?php

namespace App\Services;

use App\Models\JewelryItem;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\StoreReservation;
use Illuminate\Support\Collection;

class AlertService
{
    /**
     * تنبيهات "يحتاج انتباه" — نفس المصدر لبطاقات الداشبورد وقائمة جرس الإشعارات بالتوب بار،
     * حتى ما يصير فرق بين العددين بمكانين مختلفين.
     */
    public function build(): Collection
    {
        $pricingIssues = JewelryItem::where('status', 'in_stock')
            ->where(function ($q) {
                $q->where('sell_price', '<=', 0)->orWhereColumn('sell_price', '<', 'cost');
            })->count();

        $expiringReservations = StoreReservation::where('status', 'active')
            ->whereBetween('expires_at', [now(), now()->addHour()])
            ->count();

        return collect([
            [
                'label' => 'فواتير بيع بحالة مسودة بانتظار الترحيل',
                'count' => SalesInvoice::where('status', 'draft')->count(),
                'icon' => 'receipt',
                'url' => route('sales-invoices.index', ['status' => 'draft']),
                'route' => 'sales-invoices.index',
            ],
            [
                'label' => 'فواتير شراء بحالة مسودة بانتظار الترحيل',
                'count' => PurchaseInvoice::where('status', 'draft')->count(),
                'icon' => 'shopping-cart',
                'url' => route('purchase-invoices.index', ['status' => 'draft']),
                'route' => 'purchase-invoices.index',
            ],
            [
                'label' => 'قطع بدون سعر بيع أو سعرها أقل من التكلفة',
                'count' => $pricingIssues,
                'icon' => 'tag',
                'url' => route('reports.inventory'),
                'route' => 'reports.inventory',
            ],
            [
                'label' => 'حجوزات متجر إلكتروني تنتهي خلال ساعة',
                'count' => $expiringReservations,
                'icon' => 'timer',
                'url' => route('ecommerce.index'),
                'route' => 'ecommerce.index',
            ],
        ])->filter(fn ($alert) => $alert['count'] > 0)->values();
    }

    /**
     * نفس build() لكن بعد إسقاط ما لا يملك الموظف الحالي الدخول إلى صفحته (وما تحجبه مساحة «وزن بدون مخزون»)،
     * حتى لا تكشف التنبيهات أعدادًا من صفحات ممنوعة عنه. تستخدمها واجهة V2؛ build() كما هي للواجهة القديمة.
     */
    public function buildForEmployee(?\App\Models\Employee $employee = null): Collection
    {
        $employee ??= current_employee();
        $permissions = app(\App\Services\PagePermissionService::class);

        return $this->build()
            ->filter(fn (array $alert) => $permissions->canAccessRoute($employee, $alert['route'])
                && ! \App\Support\NoStockWorkspace::blocks($alert['route']))
            ->values();
    }
}
