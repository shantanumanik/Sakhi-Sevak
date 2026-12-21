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
        if (! Schema::hasColumn('categories', 'supports_subscription')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->boolean('supports_subscription')->default(false)->after('is_active');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('categories', 'supports_subscription')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropColumn('supports_subscription');
            });
        }
    }
};
