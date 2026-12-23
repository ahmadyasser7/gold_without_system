<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offer_voucher_lines', function (Blueprint $table) {
            $table->decimal('profit_share_percent', 5, 2)->nullable()->after('card_price');
        });

        Schema::table('customer_payout_lines', function (Blueprint $table) {
            $table->decimal('cost_amount', 12, 2)->nullable()->after('amount');
            $table->decimal('sale_amount', 12, 2)->nullable()->after('cost_amount');
            $table->decimal('profit_amount', 12, 2)->nullable()->after('sale_amount');
            $table->decimal('profit_share_percent', 5, 2)->nullable()->after('profit_amount');
            $table->decimal('profit_share_amount', 12, 2)->default(0)->after('profit_share_percent');
        });
    }

    public function down(): void
    {
        Schema::table('customer_payout_lines', function (Blueprint $table) {
            $table->dropColumn([
                'cost_amount', 'sale_amount', 'profit_amount',
                'profit_share_percent', 'profit_share_amount',
            ]);
        });

        Schema::table('offer_voucher_lines', function (Blueprint $table) {
            $table->dropColumn('profit_share_percent');
        });
    }
};
