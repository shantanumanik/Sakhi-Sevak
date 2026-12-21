<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rate_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('item_name');
            $table->string('item_code', 50)->nullable();
            $table->string('type', 50)->default('spare_part'); // spare_part, extra_labour, consumable
            $table->decimal('price', 10, 2);
            $table->string('unit', 50)->nullable(); // per piece, per meter, per visit
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category_id', 'is_active']);
            $table->index(['service_id', 'is_active']);
        });

        Schema::create('booking_addons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('rate_card_id')->nullable()->constrained('rate_cards')->nullOnDelete();
            $table->string('title');
            $table->string('type', 50)->default('spare_part'); // spare_part, extra_labour, inspection_fee
            $table->decimal('amount', 10, 2);
            $table->string('status', 50)->default('pending_approval'); // pending_approval, approved, rejected
            $table->string('payment_status', 50)->default('unpaid'); // unpaid, paid_online, cash_on_completion
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('actioned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('actioned_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->json('before_photos')->nullable()->after('notes');
            $table->json('after_photos')->nullable()->after('before_photos');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_addons');
        Schema::dropIfExists('rate_cards');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['before_photos', 'after_photos']);
        });
    }
};
