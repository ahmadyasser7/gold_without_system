<?php

namespace App\Http\Controllers;

use App\Support\IdentityTypes;
use App\Models\Customer;
use App\Models\CountryRiskRating;
use App\Models\SalesInvoice;
use App\Models\SanctionsScreeningResult;
use App\Services\CustomerRiskService;
use App\Services\PartyExcelImportService;
use App\Services\PartyLedgerService;
use App\Services\PartyPermanentDeletionService;
use App\Services\SanctionsScreeningService;
use App\Support\TenantRule;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class CustomerController extends Controller
{
    public function index(Request $request, PartyLedgerService $ledger)
    {
        // واجهة V2: قائمة بتجميع SQL (انظر PartyDirectoryService) — الواجهة القديمة تبقى كما هي.
        if (ui_v2()) {
            return view('customers.index', app(\App\Services\PartyDirectoryService::class)->listing('customer', $request) + ['partyType' => 'customer']);
        }

        $search = trim((string) $request->query('search', ''));
        $requestedCustomerIds = $request->query('customers', []);
        $selectedCustomerIds = collect(is_array($requestedCustomerIds) ? $requestedCustomerIds : [])
            ->filter(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $balanceFilter = in_array($request->query('balance'), ['debit', 'credit', 'zero'], true)
            ? $request->query('balance')
            : 'all';
        $sort = in_array($request->query('sort'), ['newest', 'name', 'number'], true)
            ? $request->query('sort')
            : 'number';
        $viewMode = in_array($request->query('view'), ['table', 'cards'], true)
            ? $request->query('view')
            : 'table';
        $perPage = in_array((int) $request->query('per_page'), [20, 50, 100, 150], true)
            ? (int) $request->query('per_page')
            : 20;
        $archiveMode = $request->query('status') === 'archived';

        $query = $archiveMode ? Customer::onlyTrashed() : Customer::query();

        if ($selectedCustomerIds->isNotEmpty()) {
            $query->whereKey($selectedCustomerIds);
        }

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('id', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('number', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('commercial_register', 'like', "%{$search}%")
                    ->orWhere('tax_number', 'like', "%{$search}%");
            });
        }

        match ($sort) {
            'newest' => $query->latest(),
            'name' => $query->orderBy('name'),
            default => $query->orderBy('number'),
        };

        $filteredCustomers = $query->get()
            ->map(function (Customer $customer) use ($ledger) {
                $customer->balance = $ledger->customerBalance($customer->id);

                return $customer;
            });

        if ($balanceFilter !== 'all') {
            $filteredCustomers = $filteredCustomers->filter(fn (Customer $customer) => match ($balanceFilter) {
                'debit' => $customer->balance > 0,
                'credit' => $customer->balance < 0,
                'zero' => $customer->balance === 0.0,
            })->values();
        }

        $summary = [
            'count' => $filteredCustomers->count(),
            'debit' => $filteredCustomers->where('balance', '>', 0)->sum('balance'),
            'credit' => abs($filteredCustomers->where('balance', '<', 0)->sum('balance')),
        ];
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        $customers = new LengthAwarePaginator(
            $filteredCustomers->forPage($currentPage, $perPage)->values(),
            $filteredCustomers->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ],
        );
        $selectedCustomers = ($archiveMode ? Customer::onlyTrashed() : Customer::query())->whereKey($selectedCustomerIds)
            ->orderBy('name')
            ->get(['id', 'number', 'name']);

        return view('customers.index', compact(
            'customers',
            'search',
            'selectedCustomerIds',
            'selectedCustomers',
            'balanceFilter',
            'sort',
            'viewMode',
            'perPage',
            'summary',
            'archiveMode',
        ));
    }

    /** صفحة الإنشاء المستقلة: واجهة V2 فقط (الواجهة القديمة تستعمل مودال القائمة). */
    public function create()
    {
        abort_unless(ui_v2(), 404);

        return view('customers.create', $this->formData(new Customer));
    }

    public function addComment(Request $request, Customer $customer)
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $customer->comments()->create(['employee_id' => current_employee()?->id, 'body' => trim($data['body'])]);

        return redirect(route('customers.show', [$customer, 'tab' => 'nt']))->with('status', 'أُضيفت الملاحظة.');
    }

    private function formData(Customer $customer): array
    {
        return [
            'customer' => $customer,
            'countries' => CountryRiskRating::query()->orderBy('country_name_ar')->get(['id', 'country_name_ar']),
            'parents' => Customer::query()->when($customer->exists, fn ($q) => $q->whereKeyNot($customer->id))->orderBy('name')->limit(500)->get(['id', 'number', 'name']),
        ];
    }

    public function searchOptions(Request $request)
    {
        $term = trim((string) $request->query('q', ''));

        if ($term === '') {
            return response()->json([]);
        }

        $customers = ($request->query('status') === 'archived' ? Customer::onlyTrashed() : Customer::query())
            ->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('number', 'like', "%{$term}%");

                if (ctype_digit($term)) {
                    $query->orWhere('id', (int) $term);
                }
            })
            ->orderByRaw('CASE WHEN id = ? OR number = ? THEN 0 ELSE 1 END', [
                ctype_digit($term) ? (int) $term : 0,
                ctype_digit($term) ? (int) $term : 0,
            ])
            ->orderBy('name')
            ->limit(12)
            ->get(['id', 'number', 'name']);

        return response()->json($customers);
    }

    /** ملخّص العميل المختار في فاتورة البيع (سطر معلومات تحت الحقل): الرصيد والعنوان والرقم الضريبي والسجل. */
    public function summary(Customer $customer, PartyLedgerService $ledger)
    {
        $parts = array_filter([
            $customer->building_no ? 'مبنى '.$customer->building_no : null,
            $customer->street,
            $customer->district ? 'حي '.$customer->district : null,
            $customer->city,
            $customer->postal_code ? 'الرمز البريدي '.$customer->postal_code : null,
            $customer->additional_no ? 'الرقم الإضافي '.$customer->additional_no : null,
            $customer->short_address ? 'العنوان المختصر '.$customer->short_address : null,
        ]);

        return response()->json([
            'name' => $customer->name,
            'phone' => $customer->phone,
            'address' => $parts ? implode('، ', $parts) : ($customer->address ?: null),
            'tax_number' => $customer->tax_number,
            'commercial_register' => $customer->commercial_register,
            // الرصيد حساس: يُرسل فقط لمن يملك صلاحية عرض العميل
            'balance' => current_employee_can_route('customers.show') ? $ledger->customerBalance($customer->id) : null,
        ]);
    }

    public function store(Request $request, SanctionsScreeningService $screening)
    {
        $validated = $this->validated($request);

        $customer = Customer::create($validated);

        // المرحلة 5 من ميزة "سجل مخاطر العميل": فحص تقريبي لاسم العميل الجديد ضد قوائم
        // العقوبات المجانية المستوردة محليًا (raise فقط، لا يمنع الحفظ أبدًا).
        if (! empty($validated['name'])) {
            $screening->screenAndStore($customer, $validated['name'], $customer->workspace_id);
        }

        // رصيد افتتاحي من نموذج V2: مسودة بصفحة الأرصدة الافتتاحية (لا قيد مباشر) — نفس آلية الاستيراد.
        $opening = (float) $request->input('opening_balance', 0);
        if ($request->boolean('_v2_form') && abs($opening) > 0) {
            app(PartyExcelImportService::class)->createOpeningEntryFromImport([['party_id' => $customer->id, 'amount' => $opening]], 'customer');
        }

        if ($request->boolean('_v2_form') && $request->expectsJson()) {
            $to = $request->input('after') === 'new' ? route('customers.create') : route('customers.show', $customer);
            session()->flash('status', 'تمت إضافة العميل بنجاح.');

            return response()->json(['redirect' => $to]);
        }

        if ($request->expectsJson()) {
            return response()->json(['id' => $customer->id, 'name' => $customer->name, 'number' => $customer->number], 201);
        }

        return redirect()->route('customers.index')->with('status', 'تمت إضافة العميل بنجاح.');
    }

    public function show(Request $request, Customer $customer, PartyLedgerService $ledger, CustomerRiskService $riskService)
    {
        if (ui_v2()) {
            return view('customers.show', app(\App\Services\PartyProfileService::class)->customer($customer, $request));
        }

        $customer->load(['nationalityCountry', 'residenceCountry']);

        $from = $request->query('from');
        $to = $request->query('to');

        $entries = $ledger->customerEntries($customer->id, $from, $to);
        $openingBalance = $from
            ? $ledger->customerBalance($customer->id, null, Carbon::parse($from)->subDay()->toDateString())
            : 0.0;
        $balance = $ledger->customerBalance($customer->id);

        $postedInvoices = SalesInvoice::query()
            ->where('customer_id', $customer->id)
            ->where('status', 'posted');
        $invoiceCount = (clone $postedInvoices)->count();
        $totalSales = (float) (clone $postedInvoices)->sum('total');

        $lastActivityDate = $entries->max('date');

        $indicators = $riskService->indicators($customer);
        $overallRiskLevel = $riskService->overallLevel($indicators);

        $countries = CountryRiskRating::query()
            ->orderBy('country_name_ar')
            ->get(['id', 'country_name_ar', 'risk_level']);

        // المرحلة 5 من ميزة "سجل مخاطر العميل": كل نتائج فحص قوائم العقوبات المرتبطة بهذا
        // العميل (أحدثها/أقواها أولًا)، لعرضها بقسم مخصّص بصفحة العميل مع إمكانية المراجعة.
        $sanctionsResults = SanctionsScreeningResult::query()
            ->where('screenable_type', Customer::class)
            ->where('screenable_id', $customer->id)
            ->with('sanctionsListEntry', 'reviewedBy')
            ->orderByDesc('similarity_score')
            ->get();

        return view('customers.show', compact(
            'customer',
            'entries',
            'from',
            'to',
            'openingBalance',
            'balance',
            'invoiceCount',
            'totalSales',
            'lastActivityDate',
            'indicators',
            'overallRiskLevel',
            'countries',
            'sanctionsResults',
        ));
    }

    public function edit(Customer $customer)
    {
        return view('customers.edit', $this->formData($customer));
    }

    public function importTemplate(PartyExcelImportService $importer)
    {
        $writer = new Xlsx($importer->buildTemplate('customer'));

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, 'customers-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function importUpload(Request $request, PartyExcelImportService $importer)
    {
        $validator = Validator::make($request->all(), [
            'excel_file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:5120'],
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first());
        }

        try {
            $result = $importer->import($request->file('excel_file'), 'customer');
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('error', 'تعذر استيراد ملف العملاء. تأكد من صيغة الملف وتشغيل تحديثات قاعدة البيانات ثم حاول مرة أخرى.');
        }

        if ($result['errors'] !== []) {
            $preview = implode(' | ', array_slice($result['errors'], 0, 4));
            $remaining = count($result['errors']) > 4 ? ' ...' : '';

            return back()->with('error', 'تعذر استيراد العملاء: '.$preview.$remaining);
        }

        $status = 'تم استيراد '.$result['created'].' عميل بنجاح.';
        if (($result['opening_balances_created'] ?? 0) > 0) {
            $status .= ' تم إنشاء مستند رصيد افتتاحي (مسودة) بـ'.$result['opening_balances_created'].' عميل — راجعه وتحتاج ترحيله يدويًا من صفحة الرصيد الافتتاحي.';
        }

        return redirect()
            ->route('customers.index')
            ->with('status', $status);
    }

    public function update(Request $request, Customer $customer, SanctionsScreeningService $screening)
    {
        $validated = $this->validated($request);

        $customer->update($validated);

        // المرحلة 5: إعادة فحص الاسم فقط لو تغيّر فعليًا بهذا التحديث (تفاديًا لفحص متكرر
        // بلا داعٍ عند حفظ فورم جزئي لا يمس الاسم، مثل فورم سجل المخاطر الصغير).
        if (array_key_exists('name', $validated) && $customer->wasChanged('name')) {
            $screening->screenAndStore($customer, $customer->name, $customer->workspace_id);
        }

        // back() بدل route ثابت لـcustomers.index: يبقي سلوك مودال التعديل السريع بصفحة
        // القائمة كما هو (كان يرجع لنفس الصفحة أصلًا)، ويدعم أيضًا فورمات صفحة تفاصيل
        // العميل الجديدة (customers.show) اللي يجب ترجع المستخدم لنفس الصفحة بعد الحفظ.
        if ($request->boolean('_v2_form') && $request->expectsJson()) {
            session()->flash('status', 'تم تحديث بيانات العميل.');

            return response()->json(['redirect' => route('customers.show', $customer)]);
        }

        return redirect()->back()->with('status', 'تم تحديث بيانات العميل.');
    }

    /**
     * تحديث حالة مراجعة نتيجة فحص عقوبات (needs_review → confirmed/dismissed) — المرحلة 5
     * من ميزة "سجل مخاطر العميل". "تأكيد" لا يعني حظرًا تلقائيًا لأي شيء بالنظام — مجرد
     * تصنيف داخلي يُسجَّل للمراجعة اللاحقة (راجع customer_risk_record_design_approved.md).
     */
    public function reviewSanctionsResult(Request $request, Customer $customer, SanctionsScreeningResult $sanctionsResult)
    {
        abort_if(
            $sanctionsResult->screenable_type !== Customer::class || (int) $sanctionsResult->screenable_id !== $customer->id,
            404
        );

        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,dismissed'],
        ]);

        $sanctionsResult->update([
            'status' => $validated['status'],
            'reviewed_by' => current_employee()?->id,
            'reviewed_at' => now(),
        ]);

        return redirect()->route('customers.show', $customer)->with(
            'status',
            $validated['status'] === 'confirmed'
                ? 'تم وضع علامة "تطابق مؤكَّد" على نتيجة الفحص — يبقى قرار الإجراء اللاحق يدويًا بالكامل.'
                : 'تم تحديد نتيجة الفحص كـ"ليس تطابقًا".'
        );
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();

        return redirect()->route('customers.index')->with('status', 'تمت أرشفة العميل.');
    }

    public function restore(int $customer)
    {
        Customer::onlyTrashed()->findOrFail($customer)->restore();

        return redirect()->route('customers.index', ['status' => 'archived'])->with('status', 'تمت استعادة العميل.');
    }

    public function forceDestroy(int $customer, PartyPermanentDeletionService $deletion)
    {
        $deletion->delete(Customer::onlyTrashed()->findOrFail($customer));

        return redirect()->route('customers.index', ['status' => 'archived'])->with('status', 'تم حذف العميل وحسابه من شجرة الحسابات نهائيًا.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            // "sometimes" قبل "required": نفس الإلزامية القديمة بالضبط لأي فورم يُرسل هذين
            // الحقلين فعليًا (فورم الإضافة والتعديل السريع الحاليين يرسلانهما دائمًا)، لكن
            // تسمح أيضًا لفورمات صفحة تفاصيل العميل الجديدة (KYC/سجل المخاطر) بإرسال تحديث
            // جزئي بدونهما دون رفضه — بدل تمرير قيمتيهما الحاليتين كحقلين مخفيين، لأن بعض
            // العملاء القدامى قد يكون هاتفهم فارغًا فعليًا بقاعدة البيانات رغم قاعدة "required"
            // (بيانات أُدخلت قبل تفعيل القاعدة)، فيفشل التحقق فورًا لو مُرِّر كحقل مخفي فارغ.
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'phone' => [$request->boolean('_v2_form') && $request->isMethod('post') ? 'required' : 'sometimes', 'required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'address_country' => ['nullable', 'string', 'max:100'],
            'address_city' => ['nullable', 'string', 'max:100'],
            'address_district' => ['nullable', 'string', 'max:100'],
            'address_street' => ['nullable', 'string', 'max:150'],
            'address_building_no' => ['nullable', 'string', 'max:20'],
            'address_additional_no' => ['nullable', 'string', 'max:20'],
            'address_postal_code' => ['nullable', 'string', 'max:20'],
            'commercial_register' => ['nullable', 'string', 'max:50'],
            'tax_number' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:1000'],
            // بيانات KYC ومؤشرات المخاطر — طبقة حذر داخلية (راجع customer_risk_record_design_approved.md)
            'identity_type' => ['nullable', IdentityTypes::rule()],
            'identity_number' => ['nullable', 'string', 'max:50'],
            'identity_expiry_date' => ['nullable', 'date'],
            'nationality_country_id' => ['nullable', Rule::exists('country_risk_ratings', 'id')],
            'residence_country_id' => ['nullable', Rule::exists('country_risk_ratings', 'id')],
            'profession' => ['nullable', 'string', 'max:100'],
            'is_pep' => ['nullable', 'boolean'],
            'risk_note' => ['nullable', 'string', 'max:1000'],
            // حقول نموذج V2 (اختيارية): ائتمان بتنبيه فقط، عميل رئيسي، عنوان وطني، رصيد افتتاحي (يُعالَج بـstore)
            'credit_limit' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'credit_days' => ['nullable', 'integer', 'min:0', 'max:3650'],
            'parent_customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at'), Rule::notIn([(int) $request->route('customer')?->id])],
            'building_no' => ['nullable', 'string', 'max:20'], 'street' => ['nullable', 'string', 'max:120'], 'district' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:100'], 'postal_code' => ['nullable', 'string', 'max:20'], 'additional_no' => ['nullable', 'string', 'max:20'],
            'short_address' => ['nullable', 'string', 'max:20'], 'country' => ['nullable', 'string', 'max:100'],
            'opening_balance' => ['nullable', 'numeric'], 'opening_date' => ['nullable', 'string', 'max:20'],
        ]);
        unset($validated['opening_balance'], $validated['opening_date']);

        // نموذج V2: الرقم الضريبي 15 رقمًا يبدأ وينتهي بـ3 (يُتجاوز للقيمة المحفوظة سابقًا دون تغيير حتى لا تُحجب تعديلات العملاء القدامى)
        $tax = $validated['tax_number'] ?? null;
        if ($request->boolean('_v2_form') && filled($tax) && ! preg_match('/^3\d{13}3$/', $tax) && $tax !== $request->route('customer')?->tax_number) {
            throw \Illuminate\Validation\ValidationException::withMessages(['tax_number' => 'الرقم الضريبي 15 رقمًا يبدأ وينتهي بالرقم 3.']);
        }

        // القواعد أعلاه "nullable" (وليست "sometimes")، فلو الحقل غائبًا كليًا عن الطلب
        // (مثل فورم سجل المخاطر الصغير بصفحة العميل، اللي ما يحوي إلا is_pep وrisk_note)
        // يُدرجه Laravel بالنتيجة كـnull افتراضيًا — لو مررناه كما هو لـCustomer::update()
        // سيُصفّر باقي حقول العميل. نقتصر هنا على الحقول المُرسَلة فعليًا بالطلب فقط.
        $sent = collect($validated)->only($request->keys())->all();

        // العنوان المفصّل: يُركَّب منه حقل address القديم (يقرأه الطباعة وزاتكا). إن أُرسلت الأجزاء فارغة كلها
        // يبقى العنوان القديم كما هو ولا يُمسح.
        if (array_intersect(Customer::ADDRESS_PART_FIELDS, array_keys($sent)) !== []) {
            $composed = Customer::composeAddress($sent);
            if ($composed !== '') {
                $sent['address'] = $composed;
            } else {
                unset($sent['address']);
            }
        }

        return $sent;
    }
}
