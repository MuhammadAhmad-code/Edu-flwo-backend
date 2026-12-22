<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->foreignId('grade_id')->nullable()->constrained('grades')->nullOnDelete();
            $table->string('governorate', 80)->nullable();
            $table->string('guardian_phone', 20)->nullable();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_profiles', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('slug', 120)->unique();
            $table->string('headline', 180)->nullable();
            $table->text('bio')->nullable();
            $table->string('avatar_path', 500)->nullable();
            $table->unsignedSmallInteger('years_experience')->default(0);
            $table->unsignedSmallInteger('custom_commission_rate_bps')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->string('status', 30)->default('pending')->index(); // pending | approved | suspended
            $table->timestamps();
        });

        Schema::create('teacher_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('full_name', 160);
            $table->string('phone', 20);
            $table->string('email', 160);
            $table->text('bio');
            $table->string('cv_file_path', 500)->nullable();
            $table->string('sample_video_url', 500)->nullable();
            $table->string('status', 30)->default('pending')->index(); // pending | under_review | approved | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_application_grades', function (Blueprint $table) {
            $table->foreignId('teacher_application_id')->constrained('teacher_applications')->cascadeOnDelete();
            $table->foreignId('grade_id')->constrained('grades')->cascadeOnDelete();
            $table->primary(['teacher_application_id', 'grade_id'], 'pk_app_grades');
        });

        Schema::create('teacher_application_subjects', function (Blueprint $table) {
            $table->foreignId('teacher_application_id')->constrained('teacher_applications')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->primary(['teacher_application_id', 'subject_id'], 'pk_app_subjects');
        });

        Schema::create('teacher_grades', function (Blueprint $table) {
            $table->foreignId('teacher_id')->constrained('teacher_profiles', 'user_id')->cascadeOnDelete();
            $table->foreignId('grade_id')->constrained('grades')->cascadeOnDelete();
            $table->primary(['teacher_id', 'grade_id']);
        });

        Schema::create('teacher_subjects', function (Blueprint $table) {
            $table->foreignId('teacher_id')->constrained('teacher_profiles', 'user_id')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->primary(['teacher_id', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_subjects');
        Schema::dropIfExists('teacher_grades');
        Schema::dropIfExists('teacher_application_subjects');
        Schema::dropIfExists('teacher_application_grades');
        Schema::dropIfExists('teacher_applications');
        Schema::dropIfExists('teacher_profiles');
        Schema::dropIfExists('student_profiles');
    }
};
