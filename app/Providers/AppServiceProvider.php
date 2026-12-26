<?php

namespace App\Providers;

use App\Models\AccountingAccount;
use App\Models\AccountingCostCenter;
use App\Models\AccountingJournalEntry;
use App\Models\CashAccount;
use App\Models\CashTransfer;
use App\Models\Customer;
use App\Models\CustomerPayout;
use App\Models\CustomerPayoutPayment;
use App\Models\Employee;
use App\Models\Exhibition;
use App\Models\ExhibitionClosingReport;
use App\Models\ExhibitionExpense;
use App\Models\ExhibitionExpensePayment;
use App\Models\ExhibitionProductReturnGroup;
use App\Models\ExhibitionReturn;
use App\Models\ExhibitionSale;
use App\Models\ExhibitionSupplier;
use App\Models\JewelryItem;
use App\Models\OfferReturn;
use App\Models\OfferVoucher;
use App\Models\OpeningEntry;
use App\Models\PaymentVoucher;
use App\Models\PrintTemplate;
use App\Models\ProductCategory;
use App\Models\ProductVariantDefinition;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\Quotation;
use App\Models\QuotationReturn;
use App\Models\ReceiptVoucher;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\Setting;
use App\Models\Stocktake;
use App\Models\Supplier;
use App\Models\VariantPrice;
use App\Models\Warehouse;
use App\Observers\ActivityLogObserver;
use App\Observers\JewelryItemObserver;
use App\Services\AlertService;
use App\Support\NavigationRegistry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Validator as ValidationValidator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // واجهة V2 الموازية: مُحدِّد عروض يفضّل resources/views/v2 لمن يحمل كوكي ui_version=v2 (انظر V2ViewFinder).
        $this->app->bind('view.finder', fn ($app) => new \App\Support\V2ViewFinder($app['files'], $app['config']['view.paths']));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // عمدًا لا نسجّل database/migrations/central عالميًا هنا — لو سُجّلت، كل استدعاء
        // "migrate --database=workspace" (لكل شركة جديدة) يحاول يعيد تشغيل migrations
        // المركزية ضد قاعدة الشركة الجديدة (جدول تتبّع migrations فاضٍ لها)، فيحاول
        // ينشئ جداول central اللي أصلًا موجودة → خطأ "already exists". تُشغَّل يدويًا
        // فقط: php artisan migrate --database=central --path=database/migrations/central

        // رسائل التحقق بالعربي (lang/ar/validation.php) بدون تغيير لغة التطبيق العامة: مترجم مستنسخ
        // بلغة ar يخدم الـValidator وحده، فتبقى تواريخ Carbon (translatedFormat) وأسماء السنوات المالية
        // وأي نص يعتمد على app()->getLocale() كما هو. المفتاح الناقص يرجع للإنجليزية (fallback_locale).
        $validationTranslator = clone $this->app['translator'];
        $validationTranslator->setLocale('ar');
        Validator::resolver(fn ($translator, $data, $rules, $messages, $attributes) => new ValidationValidator($validationTranslator, $data, $rules, $messages, $attributes));

        JewelryItem::observe(JewelryItemObserver::class);

        foreach ($this->loggedModels() as $model) {
            $model::observe(ActivityLogObserver::class);
        }

        // نفس مصدر تنبيهات الداشبورد، تُشارَك تلقائيًا مع layouts.app عشان جرس
        // الإشعارات بالتوب بار يظهرها بكل صفحة — بدون ما يحتاج كل كنترولر يمررها يدويًا.
        $appLayoutComposer = function ($view) {
            // صفحة V2 داخل iframe نافذة (المضيف يحمل الشريط): لا تنبيهات ولا قائمة تنقّل ولا حساب شركات — توفير استعلامات كل تحميل
            if (\App\Support\V2Frame::skipsShell($view)) {
                return;
            }

            $view->with('headerAlerts', Auth::check() ? app(AlertService::class)->build() : collect());

            $account = Auth::user();
            // method_exists: اختبارات Feature تدخل بموظف (Employee) مباشرة بدل حساب (Account) — لا workspaces() عليه
            $view->with('workspaceList', $account && method_exists($account, 'workspaces') ? $account->usableWorkspaces()->sortBy('name')->values() : collect());
            $view->with('currentWorkspaceId', session('current_workspace_id'));
            $navigationGroups = NavigationRegistry::resolved(Auth::check() ? Setting::current()->navigation_config : null);
            $view->with('navigationGroups', Auth::check() ? NavigationRegistry::filterForEmployee($navigationGroups, current_employee()) : $navigationGroups);
        };
        View::composer(['layouts.app', 'v2.layouts.app'], $appLayoutComposer);

        // غلاف V2 فقط: تنبيهات مفلترة بالصلاحيات + إشعارات + لوحة البحث الشامل + قائمة الإعدادات (App\Support\V2ShellData).
        // الصفحات القديمة تكتب @extends('layouts.app') فيبقى اسم العرض layouts.app حتى لو حُلّ ملفه إلى v2 — لذلك يُسجَّل للاسمين ويعمل لمستخدم V2 فقط.
        View::composer(['layouts.app', 'v2.layouts.app'], function ($view) {
            if (! Auth::check() || ! ui_v2() || \App\Support\V2Frame::skipsShell($view)) {
                return;
            }
            $view->with(\App\Support\V2ShellData::build($view->getData()['navigationGroups'] ?? [], (bool) current_workspace()?->isMain()));
        });
    }

    /**
     * النماذج (المستندات/الكيانات الرئيسية فقط، بدون أسطر تفصيلية تابعة) التي تُسجَّل عليها كل عملية إنشاء/تعديل/حذف تلقائيًا في سجل العمليات.
     */
    private function loggedModels(): array
    {
        return [
            Customer::class, Supplier::class, JewelryItem::class, ProductCategory::class, Warehouse::class, Employee::class,
            PurchaseInvoice::class, PurchaseReturn::class, OfferVoucher::class, OfferReturn::class,
            Quotation::class, QuotationReturn::class, \App\Models\PriceQuote::class, \App\Models\PriceQuoteReturn::class, SalesInvoice::class, SalesReturn::class,
            Exhibition::class, ExhibitionSupplier::class, ExhibitionSale::class, ExhibitionReturn::class,
            ExhibitionExpense::class, ExhibitionExpensePayment::class, ExhibitionProductReturnGroup::class, ExhibitionClosingReport::class,
            AccountingJournalEntry::class, AccountingAccount::class, AccountingCostCenter::class, CashAccount::class, CashTransfer::class,
            ReceiptVoucher::class, PaymentVoucher::class, CustomerPayout::class, CustomerPayoutPayment::class, OpeningEntry::class, Stocktake::class,
            ProductVariantDefinition::class, VariantPrice::class, PrintTemplate::class, Setting::class,
        ];
    }
}
