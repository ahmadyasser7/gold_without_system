<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * وثيقة العميل: نوع الهوية يصير نصًا (أُضيفت «هوية خليجية»، والقيم المسموحة في App\Support\IdentityTypes)،
 * وتُضاف الوثيقة لعرض السعر.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('identity_type', 20)->nullable()->change();
        });
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->string('walk_in_identity_type', 20)->nullable()->change();
        });
        Schema::table('price_quotes', function (Blueprint $table) {
            $table->string('walk_in_identity_type', 20)->nullable()->after('walk_in_phone');
            $table->string('walk_in_identity_number', 50)->nullable()->after('walk_in_identity_type');
        });
    }

    public function down(): void
    {
        Schema::table('price_quotes', function (Blueprint $table) {
            $table->dropColumn(['walk_in_identity_type', 'walk_in_identity_number']);
        });
    }
};
