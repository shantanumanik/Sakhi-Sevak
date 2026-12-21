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
        // 1. Add UPI & Bank Payout Details to Users
        Schema::table('users', function (Blueprint $table) {
            $table->string('upi_id')->nullable()->after('wallet_balance');
            $table->string('bank_account_number')->nullable()->after('upi_id');
            $table->string('bank_ifsc')->nullable()->after('bank_account_number');
            $table->string('bank_beneficiary_name')->nullable()->after('bank_ifsc');
        });

        // 2. Add GST Tax Invoicing & TDS 194-O Columns to Bookings
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('invoice_number')->nullable()->unique()->after('booking_number');
            $table->dateTime('invoice_date')->nullable()->after('invoice_number');
            $table->decimal('tax_rate', 5, 2)->default(18.00)->after('tax_amount'); // 18% standard GST
            $table->decimal('cgst_amount', 10, 2)->default(0.00)->after('tax_rate');
            $table->decimal('sgst_amount', 10, 2)->default(0.00)->after('cgst_amount');
            $table->decimal('igst_amount', 10, 2)->default(0.00)->after('sgst_amount');
            $table->string('sac_code', 20)->default('9987')->after('igst_amount');
            $table->decimal('tds_rate', 5, 2)->default(1.00)->after('sac_code'); // Section 194-O (1%)
            $table->decimal('tds_amount', 10, 2)->default(0.00)->after('tds_rate');
        });

        // 3. Create Automated Partner Payout Transactions Table
        Schema::create('payout_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->string('payout_number')->unique();
            $table->string('payout_method')->default('upi'); // upi, bank_transfer, wallet
            $table->decimal('gross_amount', 10, 2);
            $table->decimal('platform_fee', 10, 2)->default(0.00); // 15% platform commission
            $table->decimal('tds_amount', 10, 2)->default(0.00);   // 1% Section 194-O TDS
            $table->decimal('net_amount', 10, 2);                  // Disbursed to partner
            $table->string('currency', 10)->default('INR');
            $table->string('upi_id')->nullable();
            $table->string('bank_account')->nullable();
            $table->string('gateway_payout_id')->nullable()->index(); // e.g. RazorpayX payout ID
            $table->string('status')->default('pending')->index();    // pending, processing, processed, failed, reversed
            $table->string('failure_reason')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // 4. Create Communication Privacy & Masked Call Sessions Table
        Schema::create('call_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('caller_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->constrained('users')->cascadeOnDelete();
            $table->string('channel_name')->unique();
            $table->string('virtual_bridge_number')->default('+91 79 4000 7254');
            $table->text('call_token')->nullable();
            $table->string('status')->default('initiated'); // initiated, ringing, in_call, completed, missed, declined
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('call_sessions');
        Schema::dropIfExists('payout_transactions');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_number',
                'invoice_date',
                'tax_rate',
                'cgst_amount',
                'sgst_amount',
                'igst_amount',
                'sac_code',
                'tds_rate',
                'tds_amount',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'upi_id',
                'bank_account_number',
                'bank_ifsc',
                'bank_beneficiary_name',
            ]);
        });
    }
};
