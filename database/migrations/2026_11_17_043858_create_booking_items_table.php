<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
            $table->string('service_name');
            $table->string('variant_name')->nullable();
            $table->decimal('unit_price', 10, 2);
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('total_price', 10, 2);
            $table->timestamps();

            $table->index('booking_id');
            $table->index('service_id');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('house_flat_no')->nullable()->after('address');
            $table->string('landmark')->nullable()->after('house_flat_no');
            $table->string('address_label', 50)->nullable()->after('landmark'); // home, work, other
            $table->string('time_slot', 50)->nullable()->after('scheduled_at'); // e.g. "10:00 - 12:00"
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_items');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['house_flat_no', 'landmark', 'address_label', 'time_slot']);
        });
    }
};
