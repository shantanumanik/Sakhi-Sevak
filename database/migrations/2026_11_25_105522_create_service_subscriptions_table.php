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
        Schema::table('services', function (Blueprint $table) {
            $table->boolean('supports_subscription')->default(false)->after('is_active')->index();
            $table->json('subscription_frequencies')->nullable()->after('supports_subscription');
            $table->decimal('weekly_discount_percentage', 5, 2)->default(10.00)->after('subscription_frequencies');
            $table->decimal('biweekly_discount_percentage', 5, 2)->default(5.00)->after('weekly_discount_percentage');
            $table->decimal('monthly_discount_percentage', 5, 2)->default(15.00)->after('biweekly_discount_percentage');
        });

        Schema::create('service_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('subscription_number')->unique()->index();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('provider_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('frequency')->default('weekly')->index(); // weekly, biweekly, monthly, custom
            $table->json('custom_days')->nullable(); // e.g. ["monday", "wednesday", "friday"]
            $table->string('time_slot')->default('10:00 - 12:00');
            $table->string('address');
            $table->string('house_flat_no')->nullable();
            $table->string('landmark')->nullable();
            $table->string('address_label')->default('home');
            $table->string('city')->default('Ahmedabad');
            $table->string('state')->default('Gujarat');
            $table->string('pincode')->default('380015');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->dateTime('next_visit_date')->nullable()->index();
            $table->decimal('price_per_visit', 10, 2);
            $table->decimal('discount_percentage', 5, 2)->default(0.00);
            $table->unsignedInteger('total_visits_planned')->default(4);
            $table->unsignedInteger('total_visits_completed')->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->string('status')->default('active')->index(); // active, paused, completed, cancelled
            $table->string('payment_mode')->default('online'); // online, wallet, cash
            $table->string('payment_status')->default('pending'); // pending, paid
            $table->text('notes')->nullable();
            $table->dateTime('paused_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'status']);
            $table->index(['provider_id', 'status']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('service_subscription_id')->nullable()->after('service_id')->constrained('service_subscriptions')->nullOnDelete();
            $table->unsignedInteger('visit_sequence')->nullable()->after('service_subscription_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['service_subscription_id']);
            $table->dropColumn(['service_subscription_id', 'visit_sequence']);
        });

        Schema::dropIfExists('service_subscriptions');

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn([
                'supports_subscription',
                'subscription_frequencies',
                'weekly_discount_percentage',
                'biweekly_discount_percentage',
                'monthly_discount_percentage',
            ]);
        });
    }
};
