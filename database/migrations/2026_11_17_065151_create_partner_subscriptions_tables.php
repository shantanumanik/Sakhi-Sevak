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
        Schema::create('partner_subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('badge')->nullable(); // e.g. 'SILVER', 'GOLD PRO', 'PLATINUM ELITE'
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->integer('duration_days')->default(30);
            $table->decimal('commission_percentage', 5, 2)->default(15.00); // reduced from standard 15%
            $table->decimal('priority_multiplier', 3, 2)->default(1.00); // 1.25x, 1.50x, 2.00x lead priority
            $table->boolean('lead_priority')->default(false);
            $table->json('perks')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('partner_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('partner_subscription_plan_id')->constrained('partner_subscription_plans')->cascadeOnDelete();
            $table->string('subscription_number')->unique();
            $table->decimal('price_paid', 10, 2);
            $table->decimal('commission_percentage', 5, 2);
            $table->decimal('priority_multiplier', 3, 2)->default(1.00);
            $table->timestamp('starts_at');
            $table->timestamp('expires_at');
            $table->enum('status', ['active', 'expired', 'cancelled'])->default('active');
            $table->string('payment_method')->default('wallet'); // wallet, razorpay, admin_grant
            $table->foreignId('payment_id')->nullable()->constrained('payments')->nullOnDelete();
            $table->boolean('auto_renew')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['provider_id', 'status']);
            $table->index('expires_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('partner_subscription_plan_id')->nullable()->after('wallet_balance')->constrained('partner_subscription_plans')->nullOnDelete();
            $table->timestamp('partner_subscription_expires_at')->nullable()->after('partner_subscription_plan_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partner_subscription_plan_id');
            $table->dropColumn('partner_subscription_expires_at');
        });

        Schema::dropIfExists('partner_subscriptions');
        Schema::dropIfExists('partner_subscription_plans');
    }
};
