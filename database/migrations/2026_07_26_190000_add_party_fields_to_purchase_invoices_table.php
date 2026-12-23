<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            if (! Schema::hasColumn('purchase_invoices', 'party_type')) {
                $table->enum('party_type', ['customer', 'supplier'])->default('supplier')->after('invoice_no');
            }

            if (! Schema::hasColumn('purchase_invoices', 'customer_id')) {
                $table->foreignId('customer_id')->nullable()->after('party_type')->constrained('customers')->restrictOnDelete();
            }

            if (! Schema::hasColumn('purchase_invoices', 'payment_timing')) {
                $table->enum('payment_timing', ['immediate', 'deferred'])->default('deferred')->after('invoice_date');
            }
        });

        if (Schema::hasColumn('purchase_invoices', 'payment_method')) {
            DB::table('purchase_invoices')
                ->where('payment_method', 'cash')
                ->update(['payment_timing' => 'immediate']);

            Schema::table('purchase_invoices', function (Blueprint $table) {
                $table->dropColumn('payment_method');
            });
        }
    }

    public function down(): void
    {
        Schema::table('purchase_invoices', function (Blueprint $table) {
            if (Schema::hasColumn('purchase_invoices', 'customer_id')) {
                $table->dropConstrainedForeignId('customer_id');
            }

            if (Schema::hasColumn('purchase_invoices', 'party_type')) {
                $table->dropColumn('party_type');
            }

            if (Schema::hasColumn('purchase_invoices', 'payment_timing')) {
                $table->dropColumn('payment_timing');
            }
        });
    }
};
