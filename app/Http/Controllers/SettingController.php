<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Employee;
use App\Models\PrintTemplate;
use App\Models\ProductCategory;
use App\Models\Setting;
use App\Models\Warehouse;
use App\Support\DocumentEditFeatures;
use App\Support\DocumentNumberingKeys;
use App\Support\NavigationRegistry;
use App\Support\PrintDocumentTypes;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    public function general()
    {
        $setting = Setting::current();

        return view('settings.general', compact('setting'));
    }

    public function navigation()
    {
        $setting = Setting::current();
        $navigation = NavigationRegistry::resolved($setting->navigation_config);

        return view('settings.navigation', compact('setting', 'navigation'));
    }

    public function updateNavigation(Request $request)
    {
        $setting = Setting::current();
        $catalog = NavigationRegistry::catalog();
        $groupKeys = array_keys($catalog);
        $itemKeys = collect($catalog)->flatMap(fn (array $group) => collect($group['items'])->pluck('key'))->all();

        $validated = $request->validate([
            'navigation' => ['required', 'array'],
            'navigation.groups' => ['required', 'array'],
            'navigation.groups.*.key' => ['required', 'string', Rule::in($groupKeys), 'distinct'],
            'navigation.groups.*.visible' => ['nullable', 'boolean'],
            'navigation.groups.*.items' => ['nullable', 'array'],
            'navigation.groups.*.items.*.key' => ['required', 'string', Rule::in($itemKeys), 'distinct'],
            'navigation.groups.*.items.*.visible' => ['nullable', 'boolean'],
        ]);

        $setting->update([
            'navigation_config' => NavigationRegistry::normalize($validated['navigation']),
        ]);

        return back()->with('status', 'تم حفظ ترتيب شريط التنقل والقوائم بنجاح.');
    }

    public function instructions()
    {
        return view('settings.instructions');
    }

    public function updateGeneral(Request $request)
    {
        $setting = Setting::current();

        $validated = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'company_name_en' => ['nullable', 'string', 'max:255'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'company_address_en' => ['nullable', 'string', 'max:255'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'commercial_register' => ['nullable', 'string', 'max:50'],
            'gold_price_per_gram' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            // حد المعاملة النقدية — المرحلة 3 من ميزة "سجل مخاطر العميل" (راجع
            // customer_risk_record_design_approved.md). يبقى فارغًا حتى يعبّئه المستخدم يدويًا.
            'cash_transaction_threshold' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:20'],
            'company_logo' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('company_logo')) {
            if ($setting->company_logo) {
                Storage::disk('public')->delete($setting->company_logo);
            }
            $validated['company_logo'] = $request->file('company_logo')->store('settings', 'public');
        }

        $setting->update($validated);

        return back()->with('status', 'تم حفظ الإعدادات العامة.');
    }

    public function aiImageGeneration()
    {
        $setting = Setting::current();
        $categories = ProductCategory::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        $usage = [
            'total_generations' => \App\Models\AiImageGeneration::count(),
            'completed' => \App\Models\AiImageGeneration::where('status', 'completed')->count(),
            'total_cost' => (float) \App\Models\AiImageGeneration::sum('estimated_cost_usd'),
            'month_cost' => (float) \App\Models\AiImageGeneration::where('created_at', '>=', now()->startOfMonth())->sum('estimated_cost_usd'),
            'claude_input_tokens' => (int) \App\Models\AiImageGeneration::sum('claude_input_tokens'),
            'claude_output_tokens' => (int) \App\Models\AiImageGeneration::sum('claude_output_tokens'),
            'openai_input_tokens' => (int) \App\Models\AiImageGeneration::sum('openai_input_tokens'),
            'openai_output_tokens' => (int) \App\Models\AiImageGeneration::sum('openai_output_tokens'),
        ];
        $recentGenerations = \App\Models\AiImageGeneration::with('item')->latest()->limit(10)->get();

        return view('settings.ai-image-generation', compact('setting', 'categories', 'usage', 'recentGenerations'));
    }

    public function updateAiImageKeys(Request $request)
    {
        $setting = Setting::current();

        $validated = $request->validate([
            'anthropic_api_key' => ['nullable', 'string', 'max:500'],
            'openai_api_key' => ['nullable', 'string', 'max:500'],
        ]);

        // حقل فاضي يعني "خليه كما هو" (المفتاح الحالي لا يُعرض كامل بالواجهة لأسباب أمنية) — تحديث فعلي فقط لو المستخدم كتب قيمة جديدة.
        if ($validated['anthropic_api_key'] === '' || $validated['anthropic_api_key'] === null) {
            unset($validated['anthropic_api_key']);
        }
        if ($validated['openai_api_key'] === '' || $validated['openai_api_key'] === null) {
            unset($validated['openai_api_key']);
        }

        $setting->update($validated);

        return back()->with('status', 'تم حفظ مفاتيح الربط.');
    }

    public function updateCategoryModelImage(Request $request, ProductCategory $category)
    {
        $request->validate([
            'model_image' => ['required', 'image', 'max:8192'],
        ]);

        if ($category->model_image) {
            Storage::disk('public')->delete($category->model_image);
        }

        $category->update(['model_image' => $request->file('model_image')->store('category-models', 'public')]);

        return back()->with('status', 'تم حفظ صورة موديل صنف "'.$category->name.'".');
    }

    public function numbering()
    {
        $setting = Setting::current();

        return view('settings.numbering', compact('setting'));
    }

    public function updateNumbering(Request $request)
    {
        $setting = Setting::current();

        $validated = $request->validate(
            collect(array_keys(\App\Support\DocumentNumberingKeys::all()))
                ->mapWithKeys(fn ($key) => [$key => ['nullable', 'string', 'max:20']])
                ->all()
        );

        $setting->update(['document_number_prefixes' => $validated]);

        return back()->with('status', 'تم حفظ إعدادات ترقيم المستندات.');
    }

    /** «مميزات» المستندات: مفاتيح تعديل مستندات الشراء والعرض وإظهار/إخفاء الحقول — للمالك/الأدمن فقط. */
    public function features()
    {
        abort_unless(current_employee()?->is_admin, 403, 'ليس لديك صلاحية للوصول لهذه الصفحة.');

        $features = DocumentEditFeatures::all();
        $featureDefs = DocumentEditFeatures::FEATURES;
        // «إخفاء المصنعية» خاص بفاتورة البيع الجديدة: يُخفى في التصميم القديم، ويُعرض افتراضيه حسب نوع المساحة.
        if (! ui_v2()) {
            unset($featureDefs['hide_manufacturing_fee']);
        } else {
            $featureDefs['hide_manufacturing_fee'][2] = current_workspace_is_no_stock();
        }
        $variantDefinitions = \App\Models\ProductVariantDefinition::where('is_active', true)->orderBy('sort_order')->get();
        $pinnedVariantIds = DocumentEditFeatures::pinnedVariantIds();
        $inventoryWarehouses = \App\Models\Warehouse::where('type', 'inventory')->orderBy('name')->get(['id', 'name']);
        $defaultWeightWarehouseId = DocumentEditFeatures::defaultWeightWarehouseId();

        return view('settings.features', compact('features', 'featureDefs', 'variantDefinitions', 'pinnedVariantIds', 'inventoryWarehouses', 'defaultWeightWarehouseId'));
    }

    public function updateFeatures(Request $request)
    {
        abort_unless(current_employee()?->is_admin, 403, 'ليس لديك صلاحية للوصول لهذه الصفحة.');

        $rules = [];
        foreach (array_keys(DocumentEditFeatures::FEATURES) as $key) {
            $rules[$key] = ['nullable', 'boolean'];
        }
        $rules['pinned_variant_ids'] = ['nullable', 'array', 'max:60'];
        $rules['pinned_variant_ids.*'] = ['integer', TenantRule::exists('product_variant_definitions')];
        $rules['default_weight_warehouse_id'] = ['nullable', 'integer', TenantRule::exists('warehouses')->where('type', 'inventory')];
        $validated = $request->validate($rules);

        $pinned = $validated['pinned_variant_ids'] ?? [];
        unset($validated['pinned_variant_ids']);
        $defaultWarehouse = $validated['default_weight_warehouse_id'] ?? null;
        unset($validated['default_weight_warehouse_id']);
        $values = array_map(fn ($v) => (bool) $v, $validated);
        if ($request->boolean('pinned_variants_present')) { // الحقل الغائب لا يمسح التثبيت (صفحة قديمة)؛ الحاضر بلا اختيار يمسحه
            $values['pinned_variant_ids'] = $pinned;
        }
        if ($request->boolean('default_weight_warehouse_present')) { // الحاضر بلا اختيار يمسح الافتراضي، والغائب (صفحة قديمة) يُبقيه
            $values['default_weight_warehouse_id'] = $defaultWarehouse;
        }

        if (! DocumentEditFeatures::save($values)) { // المفتاح الغائب يحتفظ بقيمته
            return redirect()->route('settings.features')->with('error', 'تعذر حفظ المميزات: تحديث قاعدة البيانات لم يكتمل بعد.');
        }

        return redirect()->route('settings.features')->with('status', 'تم حفظ مميزات المستندات.');
    }

    public function payrollAccounts()
    {
        $setting = Setting::current();
        $accounts = \App\Models\AccountingAccount::where('is_group', false)->orderBy('code')->get();

        return view('settings.payroll-accounts', compact('setting', 'accounts'));
    }

    public function updatePayrollAccounts(Request $request)
    {
        $setting = Setting::current();

        $validated = $request->validate([
            'payroll_expense_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'payroll_payable_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'gosi_payable_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'gosi_company_expense_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'employee_advances_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'late_penalties_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
            'other_deductions_account_id' => ['nullable', TenantRule::exists('accounting_accounts')],
        ]);

        $setting->update($validated);

        return back()->with('status', 'تم حفظ حسابات الرواتب.');
    }

    public function printing()
    {
        $allowedTypes = match (true) {
            (bool) current_workspace()?->isMain() => PrintDocumentTypes::mainWorkspaceTypes(),
            current_workspace_is_no_stock() => null,
            default => array_values(array_diff(array_keys(PrintDocumentTypes::ALL), PrintDocumentTypes::NO_STOCK_TYPES)),
        };
        $documentTypes = collect(PrintDocumentTypes::ALL)
            ->when($allowedTypes !== null, fn ($types) => $types->only($allowedTypes))
            ->all();
        $templatesByType = PrintTemplate::query()
            ->when($allowedTypes !== null, fn ($query) => $query->whereIn('document_type', $allowedTypes))
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get()
            ->groupBy('document_type');

        return view('settings.printing', compact('documentTypes', 'templatesByType'));
    }

    public function activityLog(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [20, 50, 75, 100, 150, 200], true)
            ? (int) $request->query('per_page')
            : 50;

        $filters = [
            'employee_id' => $request->query('employee_id') ?: null,
            'action' => $request->query('action') ?: null,
            'subject_type' => $request->query('subject_type') ?: null,
            'date_from' => $request->query('date_from'),
            'date_to' => $request->query('date_to'),
            'search' => $request->query('search', ''),
        ];

        $logs = ActivityLog::with('employee')
            ->when($filters['employee_id'], fn ($q) => $q->where('employee_id', $filters['employee_id']))
            ->when($filters['action'], fn ($q) => $q->where('action', $filters['action']))
            ->when($filters['subject_type'], fn ($q) => $q->where('subject_type', $filters['subject_type']))
            ->when($filters['date_from'], fn ($q) => $q->whereDate('created_at', '>=', $filters['date_from']))
            ->when($filters['date_to'], fn ($q) => $q->whereDate('created_at', '<=', $filters['date_to']))
            ->when($filters['search'] !== '', fn ($q) => $q->where('description', 'like', '%'.$filters['search'].'%'))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $summary = [
            'total' => ActivityLog::count(),
            'today' => ActivityLog::whereDate('created_at', now()->toDateString())->count(),
            'excel_imports' => ActivityLog::where('action', 'excel_import')->count(),
        ];

        $employees = Employee::orderBy('name')->get();

        return view('settings.activity-log', compact('logs', 'filters', 'summary', 'employees'));
    }
}
