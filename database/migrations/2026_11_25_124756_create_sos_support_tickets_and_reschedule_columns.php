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
            $table->timestamp('rescheduled_at')->nullable()->after('scheduled_at');
            $table->unsignedInteger('reschedule_count')->default(0)->after('rescheduled_at');
            $table->string('reschedule_reason', 255)->nullable()->after('reschedule_count');
        });

        Schema::create('booking_sos_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('user_role', 20); // customer, provider
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('alert_type', 50)->default('emergency');
            $table->string('status', 30)->default('triggered'); // triggered, responding, resolved
            $table->text('admin_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'status']);
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->string('category', 50); // technician_delay, overcharged, damage_claim, poor_service, general
            $table->string('subject');
            $table->text('description');
            $table->string('status', 30)->default('open'); // open, in_progress, resolved, closed
            $table->string('priority', 20)->default('normal'); // normal, high, urgent
            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['booking_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('booking_sos_alerts');

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['rescheduled_at', 'reschedule_count', 'reschedule_reason']);
        });
    }
};
