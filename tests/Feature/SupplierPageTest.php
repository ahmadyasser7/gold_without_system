<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SupplierPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        \App\Models\AccountingAccount::create([
            'code' => '2201', 'name_ar' => 'الموردون', 'account_type' => 'liability', 'normal_balance' => 'credit',
            'is_group' => true, 'is_system' => false, 'allow_manual_entries' => false, 'level' => 3, 'sort_order' => 1, 'is_active' => true,
        ]);
    }

    public function test_suppliers_page_uses_the_shared_professional_design_and_create_modal(): void
    {
        $this->actingAsEmployeeAccount()
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('البحث والفلترة')
            ->assertSee('إضافة مورد جديد')
            ->assertSee('customerCreateModal')
            ->assertSee(route('suppliers.store'));

        $this->actingAsEmployeeAccount()
            ->get(route('suppliers.index'))
            ->assertOk()
            ->assertSee('partyImportModal')
            ->assertSee(route('suppliers.import.upload'))
            ->assertSee(route('suppliers.import.template'));
    }

    public function test_supplier_live_search_accepts_id_number_and_name(): void
    {
        $employee = Employee::factory()->create();
        $supplier = Supplier::create($this->supplierData(['name' => 'مؤسسة الأفق للتوريد']));

        $this->actingAsEmployeeAccount($employee)
            ->getJson(route('suppliers.search', ['q' => (string) $supplier->id]))
            ->assertOk()
            ->assertJsonFragment(['id' => $supplier->id, 'name' => 'مؤسسة الأفق للتوريد']);

        $this->actingAsEmployeeAccount($employee)
            ->getJson(route('suppliers.search', ['q' => 'الأفق']))
            ->assertOk()
            ->assertJsonFragment(['id' => $supplier->id, 'name' => 'مؤسسة الأفق للتوريد']);
    }

    public function test_multiple_suppliers_can_be_selected_together(): void
    {
        $employee = Employee::factory()->create();
        $first = Supplier::create($this->supplierData(['name' => 'المورد الأول']));
        $second = Supplier::create($this->supplierData(['name' => 'المورد الثاني']));
        Supplier::create($this->supplierData(['name' => 'المورد غير المحدد']));

        $this->actingAsEmployeeAccount($employee)
            ->get(route('suppliers.index', ['suppliers' => [$first->id, $second->id]]))
            ->assertOk()
            ->assertSee('المورد الأول')
            ->assertSee('المورد الثاني')
            ->assertDontSee('المورد غير المحدد');
    }

    public function test_supplier_list_supports_both_views_and_page_sizes(): void
    {
        $employee = Employee::factory()->create();

        foreach (range(1, 21) as $index) {
            Supplier::create($this->supplierData(['name' => "مورد {$index}"]));
        }

        $this->actingAsEmployeeAccount($employee)
            ->get(route('suppliers.index', ['view' => 'cards', 'per_page' => 20]))
            ->assertOk()
            ->assertSee('data-view-mode="cards"', false)
            ->assertDontSee('مورد 21');

        $this->actingAsEmployeeAccount($employee)
            ->get(route('suppliers.index', ['view' => 'table', 'per_page' => 50]))
            ->assertOk()
            ->assertSee('data-view-mode="table"', false)
            ->assertSee('مورد 21');
    }

    public function test_supplier_can_be_created_from_the_modal_and_standalone_page_is_removed(): void
    {
        $employee = Employee::factory()->create();

        $this->actingAsEmployeeAccount($employee)
            ->from(route('suppliers.index'))
            ->post(route('suppliers.store'), $this->supplierData(['name' => 'مورد جديد']))
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', ['name' => 'مورد جديد']);

        $this->actingAsEmployeeAccount($employee)
            ->get('/suppliers/create')
            // GET /suppliers/create يقع الآن على suppliers.show (صفحة المورد الموحدة) ولا ينجح ربط النموذج
            ->assertNotFound();
    }

    public function test_supplier_excel_template_can_be_downloaded(): void
    {
        $this->actingAsEmployeeAccount()
            ->get(route('suppliers.import.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_suppliers_can_be_imported_from_excel(): void
    {
        $file = $this->partyWorkbook([
            '8101',
            'Imported Supplier',
            '0502222222',
            'imported-supplier@example.com',
            'Jeddah',
            '1029999999',
            '310888888888888',
            'Imported from old system',
        ]);

        $this->actingAsEmployeeAccount()
            ->from(route('suppliers.index'))
            ->post(route('suppliers.import.upload'), ['excel_file' => $file])
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', [
            'number' => 8101,
            'name' => 'Imported Supplier',
        ]);
    }

    private function supplierData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'مورد تجريبي',
            'phone' => '0500000000',
            'email' => 'supplier@example.com',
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

        $path = tempnam(sys_get_temp_dir(), 'suppliers_import_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile(
            $path,
            'suppliers.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }
}
