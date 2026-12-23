<?php

namespace Tests\Unit;

use Database\Seeders\AccountingAccountSeeder;
use Database\Seeders\ProposedChartOfAccountsSeeder;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class AccountingAccountSeederTest extends TestCase
{
    public function test_default_seeder_uses_the_current_production_chart(): void
    {
        $seeder = new AccountingAccountSeeder;

        $this->assertInstanceOf(ProposedChartOfAccountsSeeder::class, $seeder);

        $method = new ReflectionMethod(ProposedChartOfAccountsSeeder::class, 'accounts');
        $accounts = collect($method->invoke($seeder))->keyBy('code');

        $this->assertCount(224, $accounts);
        $this->assertTrue($accounts->get('1203')['is_group']);
        $this->assertTrue($accounts->get('2201')['is_group']);
        $this->assertSame('سندات أمانات عملاء المجوهرات', $accounts->get('22080001')['name']);
        $this->assertSame('سندات أمانات عملاء الساعات', $accounts->get('22080003')['name']);
        $this->assertSame('سندات أمانات موردي الساعات', $accounts->get('22080004')['name']);

        foreach (['12110001', '22090001', '41010002'] as $requiredCode) {
            $this->assertTrue($accounts->has($requiredCode), "Missing required account {$requiredCode}.");
        }

        foreach (['1210', '12100001', '22010001', '2206', '2207', '56'] as $removedCode) {
            $this->assertFalse($accounts->has($removedCode), "Removed account {$removedCode} is still seeded.");
        }
    }
}
