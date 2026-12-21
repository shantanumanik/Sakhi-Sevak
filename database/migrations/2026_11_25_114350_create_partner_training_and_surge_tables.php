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
        Schema::create('partner_training_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->string('video_url');
            $table->integer('duration_minutes')->default(5);
            $table->json('quiz_questions')->nullable();
            $table->integer('passing_score')->default(80);
            $table->integer('order')->default(0);
            $table->boolean('is_mandatory')->default(true);
            $table->timestamps();
        });

        Schema::create('partner_module_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('partner_training_modules')->cascadeOnDelete();
            $table->boolean('is_watched')->default(false);
            $table->integer('quiz_score')->nullable();
            $table->boolean('quiz_passed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'module_id']);
        });

        Schema::create('surge_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_active')->default(false);
            $table->decimal('multiplier', 4, 2)->default(1.20);
            $table->string('reason')->default('high_demand');
            $table->string('surge_label')->default('⚡ High Demand Surge');
            $table->string('start_time')->nullable();
            $table->string('end_time')->nullable();
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->decimal('surge_amount', 10, 2)->default(0.00)->after('discount_amount');
            $table->decimal('surge_multiplier', 4, 2)->default(1.00)->after('surge_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['surge_amount', 'surge_multiplier']);
        });

        Schema::dropIfExists('surge_settings');
        Schema::dropIfExists('partner_module_progress');
        Schema::dropIfExists('partner_training_modules');
    }
};
