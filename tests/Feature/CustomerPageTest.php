<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CustomerPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_customers_page_contains_search_filters_and_create_modal(): void
    {
        $response = $this->actingAsEmployeeAccount()->get(route('customers.index'));

        $response->assertOk()
            ->assertSee('البحث والفلترة')
            ->assertSee('إضافة عميل جديد')
            ->assertSee('customerCreateModal')
            ->assertSee(route('customers.store'));

        $response->assertSee('partyImportModal')
            ->assertSee(route('customers.import.upload'))
            ->assertSee(route('customers.import.template'));
    }

    public function test_customer_search_filters_the_results(): void
    {
        $employee = Employee::factory()->create();
        Customer::create($this->customerData(['name' => 'مؤسسة النور', 'phone' => '0500000001']));
        Customer::create($this->customerData(['name' => 'شركة الرؤية', 'phone' => '0500000002']));

        $response = $this->actingAsEmployeeAccount($employee)->get(route('customers.index', ['search' => 'النور']));

        $response->assertOk()
            ->assertSee('مؤسسة النور')
            ->assertDontSee('شركة الرؤية');
    }

    public function test_live_search_accepts_customer_id_number_and_name(): void
    {
        $employee = Employee::factory()->create();
        $customer = Customer::create($this->customerData([
            'name' => 'مؤسسة الأفق',
        ]));

        $this->actingAsEmployeeAccount($employee)
            ->getJson(route('customers.search', ['q' => (string) $customer->id]))
            ->assertOk()
            ->assertJsonFragment([
                'id' => $customer->id,
                'name' => 'مؤسسة الأفق',
            ]);

        $this->actingAsEmployeeAccount($employee)
            ->getJson(route('customers.search', ['q' => 'الأفق']))
            ->assertOk()
            ->assertJsonFragment([
                'id' => $customer->id,
                'name' => 'مؤسسة الأفق',
            ]);
    }

    public function test_multiple_selected_customers_filter_the_table(): void
    {
        $employee = Employee::factory()->create();
        $first = Customer::create($this->customerData(['name' => 'العميل الأول']));
        $second = Customer::create($this->customerData(['name' => 'العميل الثاني']));
        Customer::create($this->customerData(['name' => 'العميل غير المحدد']));

        $this->actingAsEmployeeAccount($employee)
            ->get(route('customers.index', ['customers' => [$first->id, $second->id]]))
            ->assertOk()
            ->assertSee('العميل الأول')
            ->assertSee('العميل الثاني')
            ->assertDontSee('العميل غير المحدد');
    }

    public function test_customer_list_supports_table_and_card_views(): void
    {
        $employee = Employee::factory()->create();
        Customer::create($this->customerData(['name' => 'عميل العرض']));

        $this->actingAsEmployeeAccount($employee)
            ->get(route('customers.index', ['view' => 'table']))
            ->assertOk()
            ->assertSee('data-view-mode="table"', false);

        $this->actingAsEmployeeAccount($employee)
            ->get(route('customers.index', ['view' => 'cards']))
            ->assertOk()
            ->assertSee('data-view-mode="cards"', false)
            ->assertSee('عميل العرض');
    }

    public function test_customer_list_respects_the_selected_page_size(): void
    {
        $employee = Employee::factory()->create();

        foreach (range(1, 21) as $index) {
            Customer::create($this->customerData(['name' => "عميل {$index}"]));
        }

        $this->actingAsEmployeeAccount($employee)
            ->get(route('customers.index', ['per_page' => 20]))
            ->assertOk()
            ->assertSee('عميل 20')
            ->assertDontSee('عميل 21');

        $this->actingAsEmployeeAccount($employee)
            ->get(route('customers.index', ['per_page' => 50]))
            ->assertOk()
            ->assertSee('عميل 21');
    }

    public function test_customer_can_be_created_from_the_index_modal_form(): void
    {
        $response = $this->actingAsEmployeeAccount()
            ->from(route('customers.index'))
            ->post(route('customers.store'), $this->customerData(['name' => 'عميل جديد']));

        $response->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('customers', ['name' => 'عميل جديد']);
    }

    public function test_customer_can_be_created_with_only_name_and_phone(): void
    {
        $response = $this->actingAsEmployeeAccount()
            ->postJson(route('customers.store'), [
                'name' => 'عميل مختصر',
                'phone' => '0500000001',
            ]);

        $response
            ->assertCreated()
            ->assertJsonPath('name', 'عميل مختصر');

        $this->assertDatabaseHas('customers', [
            'name' => 'عميل مختصر',
            'phone' => '0500000001',
            'email' => null,
            'address' => null,
            'commercial_register' => null,
            'tax_number' => null,
        ]);
    }

    public function test_standalone_customer_create_page_no_longer_exists(): void
    {
        // الراوت المستقل اختفى؛ GET /customers/create يقع الآن على customers.show (صفحة العميل الموحدة) ولا ينجح ربط النموذج
        $account = \App\Models\Account::create([
            'name' => 'مدير اختبار', 'email' => 'customer-create-'.str()->uuid().'@example.test', 'password' => 'password', 'is_admin' => true,
        ]);
        $account->workspaces()->attach(\App\Support\CurrentWorkspace::id(), ['is_owner' => true]);
        Employee::factory()->create(['account_id' => $account->id, 'is_admin' => true]);

        $this->actingAs($account)
            ->get('/customers/create')
            ->assertNotFound();
    }

    public function test_customer_excel_template_can_be_downloaded(): void
    {
        $this->actingAsEmployeeAccount()
            ->get(route('customers.import.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_customers_can_be_imported_from_excel(): void
    {
        $file = $this->partyWorkbook([
            '9001',
            'Imported Customer',
            '0501111111',
            'imported-customer@example.com',
            'Riyadh',
            '1019999999',
            '310999999999999',
            'Imported from old system',
        ]);

        $this->actingAsEmployeeAccount()
            ->from(route('customers.index'))
            ->post(route('customers.import.upload'), ['excel_file' => $file])
            ->assertRedirect(route('customers.index'));

        $this->assertDatabaseHas('customers', [
            'number' => 9001,
            'name' => 'Imported Customer',
            'source' => 'excel',
        ]);
    }

    private function customerData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'عميل تجريبي',
            'phone' => '0500000000',
            'email' => 'customer@example.com',
            'address' => 'الرياض',
            'commercial_register' => '1010000000',
            'tax_number' => '310000000000003',
            'notes' => null,
        ], $overrides);
    }

    private function partyWorkbook(array $row): UploadedFile
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['رقم', 'الاسم', 'الجوال', 'البريد الإلكتروني', 'العنوان', 'السجل التجاري', 'الرقم الضريبي', 'ملاحظات'],
            $row,
        ], null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'customers_import_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile(
            $path,
            'customers.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }
}
