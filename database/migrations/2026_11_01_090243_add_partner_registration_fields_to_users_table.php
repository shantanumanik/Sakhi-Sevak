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
            // Stage 1: Basic & KYC Identity Details
            $table->date('date_of_birth')->nullable()->after('phone');
            $table->string('pan_number')->nullable()->after('date_of_birth');
            $table->string('aadhaar_number')->nullable()->after('pan_number');
            $table->string('pan_card_path')->nullable()->after('aadhaar_number');
            $table->string('aadhaar_card_path')->nullable()->after('pan_card_path');

            // Stage 2: Business & Operations Details
            $table->string('business_name')->nullable()->after('aadhaar_card_path');
            $table->unsignedInteger('experience_years')->default(0)->after('business_name');
            $table->foreignId('primary_category_id')->nullable()->after('experience_years')->constrained('categories')->nullOnDelete();
            $table->string('business_registration_document')->nullable()->after('primary_category_id');
            $table->text('business_address')->nullable()->after('business_registration_document');
            $table->string('business_city')->nullable()->after('business_address');
            $table->string('business_timings')->nullable()->after('business_city');
            $table->string('business_working_days')->nullable()->after('business_timings');

            // Stage 3: Skill Verification & Training Course Enrollment
            $table->string('experience_certificate_path')->nullable()->after('business_working_days');
            $table->boolean('enrolled_in_training')->default(false)->after('experience_certificate_path');
            $table->string('training_course_name')->nullable()->after('enrolled_in_training');
            $table->unsignedTinyInteger('partner_onboarding_step')->default(1)->after('training_course_name');
            $table->boolean('is_approved')->default(false)->index()->after('partner_onboarding_step');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['primary_category_id']);
            $table->dropColumn([
                'date_of_birth',
                'pan_number',
                'aadhaar_number',
                'pan_card_path',
                'aadhaar_card_path',
                'business_name',
                'experience_years',
                'primary_category_id',
                'business_registration_document',
                'business_address',
                'business_city',
                'business_timings',
                'business_working_days',
                'experience_certificate_path',
                'enrolled_in_training',
                'training_course_name',
                'partner_onboarding_step',
                'is_approved',
            ]);
        });
    }
};
