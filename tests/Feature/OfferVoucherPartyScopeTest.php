<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfferVoucherPartyScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_party_id_must_exist_in_the_current_workspace(): void
    {
        foreach (['customer', 'supplier'] as $type) {
            $this->withoutMiddleware()
                ->actingAs(Employee::factory()->create())
                ->from(route('offer-vouchers.create'))
                ->post(route('offer-vouchers.store'), [
                    'party_type' => $type, 'party_id' => 999999, 'voucher_date' => now()->toDateString(), 'lines' => [],
                ])
                ->assertSessionHasErrors('party_id');
        }

        $this->assertDatabaseCount('offer_vouchers', 0);
    }
}
