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
        Schema::table('reviews', function (Blueprint $table) {
            $table->decimal('tip_amount', 10, 2)->default(0.00)->after('comment');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('tip_amount', 10, 2)->default(0.00)->after('total_amount');
            $table->string('tip_payment_status', 20)->default('none')->after('tip_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('tip_amount');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['tip_amount', 'tip_payment_status']);
        });
    }
};
