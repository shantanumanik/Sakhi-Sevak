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
        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('distance_travelled_km', 8, 2)->default(0.00)->after('distance_km');
        });

        Schema::create('booking_telematics_breadcrumbs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('provider_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed', 6, 2)->nullable();
            $table->decimal('heading', 6, 2)->nullable();
            $table->decimal('distance_from_prev_km', 6, 3)->default(0.000);
            $table->decimal('cumulative_distance_km', 8, 2)->default(0.00);
            $table->timestamp('recorded_at')->useCurrent();
            $table->timestamps();

            $table->index(['booking_id', 'recorded_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_telematics_breadcrumbs');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('distance_travelled_km');
        });
    }
};
