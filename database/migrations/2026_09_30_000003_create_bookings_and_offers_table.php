<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_number')->unique();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('status')->default('pending')->index(); // pending, offer_sent, accepted, on_the_way, in_progress, completed, cancelled, refunded
            $table->dateTime('scheduled_at')->index();
            $table->text('address');
            $table->string('city')->nullable()->index();
            $table->string('state')->nullable();
            $table->string('pincode', 10)->nullable()->index();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->text('notes')->nullable();
            $table->decimal('service_amount', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('tax_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->string('payment_mode')->default('cash')->index(); // cash, wallet, online
            $table->string('payment_status')->default('pending')->index(); // pending, paid, refunded, failed
            $table->string('start_otp', 6)->nullable();
            $table->timestamp('otp_verified_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('offer_sent_at')->nullable();
            $table->timestamp('offer_expires_at')->nullable()->index();
            $table->boolean('reminder_24h_sent')->default(false)->index();
            $table->boolean('reminder_1h_sent')->default(false)->index();
            $table->timestamps();

            $table->index(['status', 'scheduled_at']);
            $table->index(['customer_id', 'status']);
            $table->index(['provider_id', 'status']);
        });

        Schema::create('booking_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->string('status')->default('pending')->index(); // pending, accepted, rejected, expired
            $table->timestamp('sent_at');
            $table->timestamp('expires_at')->index();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
            $table->index(['provider_id', 'status']);
        });

        Schema::create('booking_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_status_logs');
        Schema::dropIfExists('booking_offers');
        Schema::dropIfExists('bookings');
    }
};
