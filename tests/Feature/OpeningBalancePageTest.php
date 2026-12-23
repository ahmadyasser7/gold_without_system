<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\OpeningEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpeningBalancePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_balance_page_uses_the_new_design(): void
    {
        $this->actingAsEmployeeAccount()
            ->get(route('opening-balances.index'))
            ->assertOk()
            ->assertSee('التأسيس المالي')
            ->assertSee('البحث والفلترة')
            ->assertSee('مستند افتتاحي جديد')
            ->assertSee('openingBalanceCreateModal')
            ->assertSee(route('opening-balances.store'))
            ->assertSee('data-view-mode="table"', false);
    }

    public function test_opening_balance_documents_can_be_searched_and_filtered(): void
    {
        $employee = Employee::factory()->create();
        $this->createEntry('OBC-2026-000001', 'customers', 'draft');
        $this->createEntry('OBS-2026-000002', 'suppliers', 'posted');

        $this->actingAsEmployeeAccount($employee)
            ->get(route('opening-balances.index', [
                'search' => 'OBS-2026',
                'type' => 'suppliers',
                'status' => 'posted',
            ]))
            ->assertOk()
            ->assertSee('OBS-2026-000002')
            ->assertDontSee('OBC-2026-000001');
    }

    public function test_opening_balance_list_supports_cards_and_page_sizes(): void
    {
        $employee = Employee::factory()->create();

        foreach (range(1, 21) as $index) {
            $this->createEntry(sprintf('OBC-2026-%06d', $index));
        }

        $this->actingAsEmployeeAccount($employee)
            ->get(route('opening-balances.index', ['view' => 'cards', 'per_page' => 20]))
            ->assertOk()
            ->assertSee('data-view-mode="cards"', false)
            ->assertDontSee('OBC-2026-000001');

        $this->actingAsEmployeeAccount($employee)
            ->get(route('opening-balances.index', ['view' => 'table', 'per_page' => 50]))
            ->assertOk()
            ->assertSee('data-view-mode="table"', false)
            ->assertSee('OBC-2026-000001');
    }

    public function test_opening_balance_can_be_created_from_the_modal_and_create_page_is_removed(): void
    {
        $employee = Employee::factory()->create();
        $customer = Customer::create([
            'name' => 'عميل الرصيد',
            'address' => 'الرياض',
            'commercial_register' => '1010000000',
            'tax_number' => '310000000000003',
        ]);

        $this->actingAsEmployeeAccount($employee)
            ->from(route('opening-balances.index'))
            ->post(route('opening-balances.store'), [
                'entry_type' => 'customers',
                'notes' => 'رصيد تجريبي',
                'lines' => [
                    [
                        'party_id' => $customer->id,
                        'direction' => 'debit',
                        'amount' => 1250,
                    ],
                ],
            ])
            ->assertRedirect(route('opening-balances.index'));

        $this->assertDatabaseHas('opening_entries', [
            'entry_type' => 'customers',
            'status' => 'draft',
            'notes' => 'رصيد تجريبي',
        ]);
        $this->assertDatabaseHas('opening_entry_lines', [
            'customer_id' => $customer->id,
            'debit' => 1250,
        ]);

        $this->actingAsEmployeeAccount($employee)
            ->get('/opening-balances/create')
            ->assertNotFound();
    }

    private function createEntry(
        string $number,
        string $type = 'customers',
        string $status = 'draft',
    ): OpeningEntry {
        $entry = OpeningEntry::create([
            'entry_no' => $number,
            'entry_type' => $type,
            'status' => $status,
        ]);

        $entry->lines()->create([
            'party_type' => $type === 'customers' ? 'customer' : 'supplier',
            'debit' => 100,
            'credit' => 0,
        ]);

        return $entry;
    }
}
