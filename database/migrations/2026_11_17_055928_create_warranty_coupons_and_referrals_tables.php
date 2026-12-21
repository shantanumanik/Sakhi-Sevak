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
        // 1. Coupons Table
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('discount_type', 20)->default('fixed'); // fixed, percentage
            $table->decimal('discount_value', 10, 2);
            $table->decimal('min_order_value', 10, 2)->default(0);
            $table->decimal('max_discount', 10, 2)->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['code', 'is_active']);
        });

        // 2. Add Referral Columns to Users
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 30)->nullable()->unique()->after('wallet_balance');
            $table->foreignId('referred_by')->nullable()->after('referral_code')->constrained('users')->nullOnDelete();
        });

        // 3. Referral Rewards Table
        Schema::create('referral_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referee_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->decimal('referrer_amount', 10, 2)->default(100.00);
            $table->decimal('referee_amount', 10, 2)->default(100.00);
            $table->string('status', 30)->default('pending'); // pending, credited, cancelled
            $table->timestamp('credited_at')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['referrer_id', 'status']);
            $table->index(['referee_id', 'status']);
        });

        // 4. Add Warranty & Coupon Columns to Bookings
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('warranty_expires_at')->nullable()->after('completed_at');
            $table->string('warranty_status', 30)->nullable()->after('warranty_expires_at'); // active, claimed, expired
            $table->foreignId('parent_booking_id')->nullable()->after('warranty_status')->constrained('bookings')->nullOnDelete();
            $table->boolean('is_revisit')->default(false)->after('parent_booking_id');
            $table->text('revisit_reason')->nullable()->after('is_revisit');
            $table->foreignId('coupon_id')->nullable()->after('revisit_reason')->constrained('coupons')->nullOnDelete();
            $table->string('coupon_code', 50)->nullable()->after('coupon_id');

            $table->index(['warranty_status', 'warranty_expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['warranty_status', 'warranty_expires_at']);
            $table->dropForeign(['parent_booking_id']);
            $table->dropForeign(['coupon_id']);
            $table->dropColumn([
                'warranty_expires_at',
                'warranty_status',
                'parent_booking_id',
                'is_revisit',
                'revisit_reason',
                'coupon_id',
                'coupon_code',
            ]);
        });

        Schema::dropIfExists('referral_rewards');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['referred_by']);
            $table->dropColumn(['referral_code', 'referred_by']);
        });

        Schema::dropIfExists('coupons');
    }
};
