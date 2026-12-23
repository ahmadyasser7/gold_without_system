<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NAMES = [
        '22080001' => 'سندات أمانات عملاء المجوهرات',
        '22080003' => 'سندات أمانات عملاء الساعات',
    ];

    private const PREVIOUS_NAMES = [
        '22080001' => 'موردي سندات أمانات المجوهرات',
        '22080003' => 'موردي سندات أمانات الساعات',
    ];

    public function up(): void
    {
        $this->rename(self::NAMES);
    }

    public function down(): void
    {
        $this->rename(self::PREVIOUS_NAMES);
    }

    private function rename(array $names): void
    {
        $linkedAccountIds = DB::table('warehouses')
            ->where('type', 'offer')
            ->whereNotNull('offer_liability_customer_account_id')
            ->pluck('offer_liability_customer_account_id')
            ->unique();

        foreach ($names as $code => $name) {
            DB::table('accounting_accounts')
                ->whereIn('id', $linkedAccountIds)
                ->where('code', $code)
                ->update([
                    'name_ar' => $name,
                    'updated_at' => now(),
                ]);
        }
    }
};
