<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations to align missing columns across payments, bookings, and kyc_documents.
     */
    public function up(): void
    {
        // 1. Payments Table
        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (! Schema::hasColumn('payments', 'currency')) {
                    $table->string('currency', 10)->default('INR')->after('net_amount');
                }
                if (! Schema::hasColumn('payments', 'refunded_amount')) {
                    $table->decimal('refunded_amount', 10, 2)->default(0.00)->after('amount');
                }
            });
        }

        // 2. Bookings Table
        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (! Schema::hasColumn('bookings', 'cancelled_by')) {
                    $table->string('cancelled_by')->nullable()->after('cancellation_reason');
                }
            });
        }

        // 3. KYC Documents Table
        if (Schema::hasTable('kyc_documents')) {
            Schema::table('kyc_documents', function (Blueprint $table) {
                if (! Schema::hasColumn('kyc_documents', 'reviewed_by')) {
                    $table->unsignedBigInteger('reviewed_by')->nullable()->after('rejection_reason');
                }
                if (! Schema::hasColumn('kyc_documents', 'reviewed_at')) {
                    $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('payments', 'currency')) {
                    $cols[] = 'currency';
                }
                if (Schema::hasColumn('payments', 'refunded_amount')) {
                    $cols[] = 'refunded_amount';
                }
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('bookings')) {
            Schema::table('bookings', function (Blueprint $table) {
                if (Schema::hasColumn('bookings', 'cancelled_by')) {
                    $table->dropColumn('cancelled_by');
                }
            });
        }

        if (Schema::hasTable('kyc_documents')) {
            Schema::table('kyc_documents', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('kyc_documents', 'reviewed_by')) {
                    $cols[] = 'reviewed_by';
                }
                if (Schema::hasColumn('kyc_documents', 'reviewed_at')) {
                    $cols[] = 'reviewed_at';
                }
                if (! empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
