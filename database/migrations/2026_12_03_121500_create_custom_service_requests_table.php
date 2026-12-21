<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('custom_service_requests')) {
            Schema::create('custom_service_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
                $table->string('service_name');
                $table->text('description')->nullable();
                $table->decimal('suggested_price', 10, 2);
                $table->unsignedInteger('duration_minutes')->default(60);
                $table->string('status')->default('pending')->index(); // pending, approved, rejected
                $table->text('admin_notes')->nullable();
                $table->foreignId('approved_service_id')->nullable()->constrained('services')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();

                $table->index(['provider_id', 'status']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_service_requests');
    }
};
