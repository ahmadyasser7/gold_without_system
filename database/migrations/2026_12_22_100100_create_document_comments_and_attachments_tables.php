<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * «التعليقات والمرفقات» على المستندات (تبدأ بفاتورة البيع). متعددة الأشكال: document_type = اسم الموديل
 * وdocument_id = معرّفه. الملفات بالقرص الخاص (local) وتُقدَّم عبر كنترولر يتحقق من الصلاحية.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_comments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('document_type', 120);
            $table->unsignedBigInteger('document_id');
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['document_type', 'document_id']);
            $table->index('workspace_id');
        });

        Schema::create('document_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('document_type', 120);
            $table->unsignedBigInteger('document_id');
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('original_name', 255);
            $table->string('path', 500);
            $table->string('mime', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();

            $table->index(['document_type', 'document_id']);
            $table->index('workspace_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_attachments');
        Schema::dropIfExists('document_comments');
    }
};
