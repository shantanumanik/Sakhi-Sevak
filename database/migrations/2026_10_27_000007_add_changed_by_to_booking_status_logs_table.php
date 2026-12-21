<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('booking_status_logs')) {
            Schema::table('booking_status_logs', function (Blueprint $table) {
                if (! Schema::hasColumn('booking_status_logs', 'changed_by')) {
                    $table->unsignedBigInteger('changed_by')->nullable()->after('to_status');
                    if (Schema::hasTable('users')) {
                        $table->foreign('changed_by')->references('id')->on('users')->nullOnDelete();
                    }
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('booking_status_logs')) {
            Schema::table('booking_status_logs', function (Blueprint $table) {
                if (Schema::hasColumn('booking_status_logs', 'changed_by')) {
                    try {
                        $table->dropForeign(['changed_by']);
                    } catch (Throwable $e) {
                        // ignore if foreign key doesn't exist
                    }
                    $table->dropColumn('changed_by');
                }
            });
        }
    }
};
