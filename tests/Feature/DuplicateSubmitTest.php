<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DuplicateSubmitTest extends TestCase
{
    private int $handled = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // الـphpunit يعطّل الحماية افتراضيًا (DUPLICATE_SUBMIT_WINDOW=0) حتى لا تتأثر بقية الاختبارات.
        config(['submission.duplicate_window' => 8]);
        $this->handled = 0;

        // نفس الجلسة بين الطلبات (كما بالمتصفح الحقيقي: كوكي الجلسة نفسه)؛ وإلا يأخذ كل طلب باختبارات HTTP معرّف جلسة جديد
        $this->withCookie(config('session.cookie'), str_repeat('a', 40));

        Route::middleware('web')->post('/__dup-test', function (Request $request) {
            $this->handled++;
            $request->validate(['name' => ['required']]);

            return redirect('/__dup-ok')->with('status', 'saved');
        });

        Route::middleware('web')->get('/__dup-ok', fn () => 'ok');
    }

    public function test_identical_form_submit_twice_runs_only_once_and_second_gets_204(): void
    {
        $first = $this->post('/__dup-test', ['name' => 'A']);
        $second = $this->post('/__dup-test', ['name' => 'A']);

        $first->assertRedirect('/__dup-ok');
        $second->assertNoContent();
        $this->assertSame(1, $this->handled);
    }

    public function test_five_rapid_identical_submits_create_a_single_record(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/__dup-test', ['name' => 'import-design-7']);
        }

        $this->assertSame(1, $this->handled);
    }

    public function test_different_payloads_are_both_processed(): void
    {
        $this->post('/__dup-test', ['name' => 'A']);
        $this->post('/__dup-test', ['name' => 'B']);

        $this->assertSame(2, $this->handled);
    }

    public function test_failed_first_attempt_releases_the_lock_so_a_retry_is_allowed(): void
    {
        $this->post('/__dup-test', ['name' => ''])->assertSessionHasErrors('name');
        $this->post('/__dup-test', ['name' => ''])->assertSessionHasErrors('name');

        $this->assertSame(2, $this->handled);
    }

    public function test_ajax_and_json_requests_are_not_deduplicated(): void
    {
        $this->postJson('/__dup-test', ['name' => 'A']);
        $this->postJson('/__dup-test', ['name' => 'A']);

        $this->assertSame(2, $this->handled);
    }

    public function test_get_requests_are_never_blocked(): void
    {
        $this->get('/__dup-ok')->assertOk();
        $this->get('/__dup-ok')->assertOk();
    }

    public function test_window_zero_disables_the_protection(): void
    {
        config(['submission.duplicate_window' => 0]);

        $this->post('/__dup-test', ['name' => 'A']);
        $this->post('/__dup-test', ['name' => 'A']);

        $this->assertSame(2, $this->handled);
    }
}
