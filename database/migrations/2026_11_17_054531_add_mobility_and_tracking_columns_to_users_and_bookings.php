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
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'is_online')) {
                $table->boolean('is_online')->default(false)->after('is_active');
                $table->index(['role', 'is_online', 'is_active']);
            }
            if (! Schema::hasColumn('users', 'current_lat')) {
                $table->decimal('current_lat', 10, 7)->nullable()->after('longitude');
            }
            if (! Schema::hasColumn('users', 'current_lng')) {
                $table->decimal('current_lng', 10, 7)->nullable()->after('current_lat');
            }
            if (! Schema::hasColumn('users', 'last_active_at')) {
                $table->timestamp('last_active_at')->nullable()->after('current_lng');
            }
        });

        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'technician_lat')) {
                $table->decimal('technician_lat', 10, 7)->nullable()->after('longitude');
            }
            if (! Schema::hasColumn('bookings', 'technician_lng')) {
                $table->decimal('technician_lng', 10, 7)->nullable()->after('technician_lat');
            }
            if (! Schema::hasColumn('bookings', 'eta_minutes')) {
                $table->integer('eta_minutes')->nullable()->after('technician_lng');
            }
            if (! Schema::hasColumn('bookings', 'distance_km')) {
                $table->decimal('distance_km', 6, 2)->nullable()->after('eta_minutes');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'is_online', 'is_active']);
            $table->dropColumn(['is_online', 'current_lat', 'current_lng', 'last_active_at']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['technician_lat', 'technician_lng', 'eta_minutes', 'distance_km']);
        });
    }
};
