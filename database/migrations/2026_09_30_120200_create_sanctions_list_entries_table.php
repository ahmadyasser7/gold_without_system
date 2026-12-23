<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * بيانات قوائم العقوبات الخام (UN/OFAC) — بيانات مرجعية مشتركة بين كل
     * الشركات (بدون workspace_id عمدًا)، مطابقة لمنطق country_risk_ratings.
     * بنية فقط بهذي المرحلة — لا منطق استيراد/فحص فعلي (يُضاف بالمرحلة 5).
     */
    public function up(): void
    {
        Schema::create('sanctions_list_entries', function (Blueprint $table) {
            $table->id();
            $table->enum('source', ['un', 'ofac']);
            $table->string('source_ref');
            $table->string('name');
            $table->string('name_normalized');
            $table->json('aliases')->nullable();
            $table->string('list_type')->nullable();
            $table->json('raw_data')->nullable();
            $table->timestamp('imported_at')->nullable();
            $table->timestamps();

            $table->unique(['source', 'source_ref']);
            $table->index('name_normalized');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanctions_list_entries');
    }
};
