<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class CashValidationMessageTest extends TestCase
{
    public function test_payment_method_value_is_arabic_in_the_required_if_message(): void
    {
        app()->setLocale('ar');
        $v = Validator::make(['payment_method' => 'cash'], ['cash_account_id' => ['nullable', 'required_if:payment_method,cash,transfer,card']]);
        $msg = $v->errors()->first('cash_account_id');

        $this->assertStringContainsString('نقدًا', $msg);
        $this->assertStringNotContainsString('cash', $msg);
    }
}
