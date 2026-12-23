<?php

namespace Tests\Unit;

use App\Support\NavigationRegistry;
use Tests\TestCase;

class NavigationRegistryTest extends TestCase
{
    public function test_saved_group_and_item_order_and_visibility_are_resolved(): void
    {
        $resolved = NavigationRegistry::resolved([
            'groups' => [
                [
                    'key' => 'sales',
                    'visible' => true,
                    'items' => [
                        ['key' => 'customer_reservations', 'visible' => false],
                        ['key' => 'sales_returns', 'visible' => true],
                        ['key' => 'sales_invoices', 'visible' => true],
                    ],
                ],
                ['key' => 'dashboard', 'visible' => false, 'items' => []],
                ['key' => 'unknown', 'visible' => true, 'items' => []],
            ],
        ]);

        $this->assertSame('sales', $resolved[0]['key']);
        $this->assertSame('dashboard', $resolved[1]['key']);
        $this->assertFalse($resolved[1]['effective_visible']);
        $this->assertSame(
            ['customer_reservations', 'sales_returns', 'sales_invoices', 'price_quotes', 'price_quote_returns', 'quotations', 'quotation_returns'],
            array_column($resolved[0]['items'], 'key')
        );
        $this->assertFalse($resolved[0]['items'][0]['visible']);
    }

    public function test_new_catalog_entries_are_appended_without_losing_saved_preferences(): void
    {
        $normalized = NavigationRegistry::normalize([
            'groups' => [
                ['key' => 'employees', 'visible' => false, 'items' => []],
            ],
        ]);

        $this->assertSame('employees', $normalized['groups'][0]['key']);
        $this->assertFalse($normalized['groups'][0]['visible']);
        $this->assertCount(count(NavigationRegistry::catalog()), $normalized['groups']);
    }

    public function test_more_menu_comes_after_employees_and_holds_exhibitions_ecommerce_and_assets(): void
    {
        $resolved = NavigationRegistry::resolved(null);
        $keys = array_column($resolved, 'key');

        $this->assertSame('more', end($keys));
        $this->assertSame('employees', $keys[count($keys) - 2]);
        $this->assertNotContains('exhibitions', $keys);
        $this->assertNotContains('ecommerce', $keys);
        $this->assertNotContains('assets', $keys);

        $more = end($resolved);
        $this->assertSame('المزيد', $more['label']);
        $this->assertNull($more['route']);
        $this->assertSame(
            [
                'المعارض' => 'exhibitions.index',
                'المتجر الإلكتروني' => 'ecommerce.index',
                'الأصول' => 'assets.index',
            ],
            collect($more['items'])->pluck('route', 'label')->all()
        );
    }

    public function test_old_saved_standalone_groups_are_dropped_without_breaking_the_menu(): void
    {
        $resolved = NavigationRegistry::resolved([
            'groups' => [
                ['key' => 'exhibitions', 'visible' => false, 'items' => []],
                ['key' => 'sales', 'visible' => true, 'items' => []],
            ],
        ]);

        $keys = array_column($resolved, 'key');
        $this->assertSame('sales', $keys[0]);
        $this->assertNotContains('exhibitions', $keys);
        $this->assertContains('more', $keys);
    }

    public function test_navigation_partial_uses_saved_order_and_omits_hidden_entries(): void
    {
        $groups = NavigationRegistry::resolved([
            'groups' => [
                [
                    'key' => 'sales',
                    'visible' => true,
                    'items' => [
                        ['key' => 'sales_returns', 'visible' => true],
                        ['key' => 'sales_invoices', 'visible' => true],
                        ['key' => 'customer_reservations', 'visible' => false],
                        ['key' => 'quotations', 'visible' => true],
                        ['key' => 'quotation_returns', 'visible' => true],
                    ],
                ],
                ['key' => 'dashboard', 'visible' => false, 'items' => []],
            ],
        ]);

        $html = view('layouts.partials.custom-navigation', ['navigationGroups' => $groups])->render();

        $this->assertStringNotContainsString(route('customer-reservations.index'), $html);
        $this->assertLessThan(
            strpos($html, route('sales-invoices.index')),
            strpos($html, route('sales-returns.index'))
        );
    }
}
