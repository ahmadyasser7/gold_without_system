<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ToastNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_success_session_message_is_rendered_as_a_toast(): void
    {
        $response = $this->actingAsEmployeeAccount()
            ->withSession(['status' => 'تم الحفظ بنجاح.'])
            ->get(route('customers.index'));

        $response->assertOk()
            ->assertSee('data-toast', false)
            ->assertSee('تمت العملية بنجاح')
            ->assertSee('تم الحفظ بنجاح.');
    }

    public function test_error_session_message_is_rendered_as_a_toast(): void
    {
        $response = $this->actingAsEmployeeAccount()
            ->withSession(['error' => 'تعذر تنفيذ الطلب.'])
            ->get(route('customers.index'));

        $response->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('تعذر إكمال العملية')
            ->assertSee('تعذر تنفيذ الطلب.');
    }

    public function test_validation_errors_use_the_shared_toast_on_guest_pages(): void
    {
        $response = $this->from('/login')->followingRedirects()->post('/login', []);

        $response->assertOk()
            ->assertSee('data-toast', false)
            ->assertSee('يرجى مراجعة البيانات');
    }
}
