<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kyc_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('document_type')->index(); // aadhaar, pan, driving_license, trade_certificate
            $table->string('document_number')->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->string('mime_type')->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->string('status')->default('pending')->index(); // pending, approved, rejected
            $table->text('rejection_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('cron_logs', function (Blueprint $table) {
            $table->id();
            $table->string('task_name')->index();
            $table->integer('items_processed')->default(0);
            $table->string('status')->default('success')->index(); // success, failed
            $table->text('error_message')->nullable();
            $table->json('details')->nullable();
            $table->timestamp('executed_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cron_logs');
        Schema::dropIfExists('kyc_documents');
    }
};
