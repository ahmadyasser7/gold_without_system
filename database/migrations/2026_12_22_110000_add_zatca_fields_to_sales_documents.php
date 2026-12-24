<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * حقول زاتكا الإضافية على فواتير البيع ومرتجعاتها. كلها nullable فلا تتأثر الصفوف القائمة.
 * sales_invoices فيها أصلًا zatca_uuid/zatca_icv/zatca_status/zatca_qr؛ المرتجعات تحتاج الأربعة أيضًا.
 */
return new class extends Migration
{
    private const SHARED = [
        'zatca_invoice_hash' => ['string', 100],
        'zatca_submitted_at' => ['timestamp', null],
        'zatca_response' => ['text', null],
        'zatca_cleared_xml' => ['longText', null],
    ];

    public function up(): void
    {
        foreach (['sales_invoices', 'sales_returns'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                if (! Schema::hasColumn($tableName, 'zatca_uuid')) {
                    $table->string('zatca_uuid', 36)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'zatca_icv')) {
                    $table->unsignedBigInteger('zatca_icv')->nullable();
                }
                if (! Schema::hasColumn($tableName, 'zatca_status')) {
                    $table->string('zatca_status', 20)->nullable();
                }
                if (! Schema::hasColumn($tableName, 'zatca_qr')) {
                    $table->text('zatca_qr')->nullable();
                }
                foreach (self::SHARED as $column => [$type, $length]) {
                    if (! Schema::hasColumn($tableName, $column)) {
                        $length ? $table->{$type}($column, $length)->nullable() : $table->{$type}($column)->nullable();
                    }
                }
            });

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->index(['workspace_id', 'zatca_status'], $tableName.'_ws_zatca_status_index');
            });
        }
    }

    public function down(): void
    {
        foreach (['sales_invoices', 'sales_returns'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $table->dropIndex($tableName.'_ws_zatca_status_index');
            });

            // أعمدة الأساس في sales_invoices (uuid/icv/status/qr) أصلية من الإنشاء فلا تُحذف هنا.
            $drop = array_keys(self::SHARED);
            if ($tableName === 'sales_returns') {
                $drop = array_merge($drop, ['zatca_uuid', 'zatca_icv', 'zatca_status', 'zatca_qr']);
            }
            Schema::table($tableName, function (Blueprint $table) use ($drop, $tableName) {
                $table->dropColumn(array_values(array_filter($drop, fn ($c) => Schema::hasColumn($tableName, $c))));
            });
        }
    }
};
