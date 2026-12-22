<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 64)->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->unsignedInteger('amount_piasters');
            $table->string('currency', 3)->default('EGP');
            $table->string('status', 30)->default('pending')->index(); // pending | paid | failed | cancelled | refunded
            $table->string('gateway_driver', 64)->default('unconfigured');
            $table->string('idempotency_key', 100)->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('gateway_driver', 64);
            $table->string('gateway_transaction_id', 191)->nullable();
            $table->string('status', 30)->default('initiated')->index();
            $table->unsignedInteger('amount_piasters');
            $table->json('raw_verified_payload')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway_driver', 'gateway_transaction_id'], 'uq_gateway_driver_tx');
        });

        Schema::create('activation_codes', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('pepper_version')->default(1);
            $table->char('code_hash', 64);
            $table->string('code_prefix', 8);
            $table->string('code_last4', 4);
            $table->string('batch_name', 120)->nullable();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->unsignedInteger('max_uses')->default(1);
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['pepper_version', 'code_hash'], 'uq_activation_code_version_hash');
        });

        Schema::create('activation_code_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activation_code_id')->constrained('activation_codes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->timestamp('redeemed_at')->useCurrent();
            $table->string('ip_address', 45)->nullable();

            $table->unique(['activation_code_id', 'user_id'], 'uq_code_redemption_user');
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('source', 30); // payment | activation_code | admin_grant
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('activation_code_redemption_id')->nullable()->constrained('activation_code_redemptions')->nullOnDelete();
            $table->string('status', 30)->default('active')->index(); // active | expired | revoked | refunded
            $table->timestamp('granted_at')->useCurrent();
            $table->timestamp('expires_at')->nullable();
            $table->string('active_enrollment_key', 64)
                ->storedAs("IF(`status` = 'active', CONCAT(`user_id`, ':', `course_id`), NULL)")
                ->unique('uq_active_enrollment');
            $table->timestamps();

            $table->index(['user_id', 'course_id', 'status']);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->primary(['user_id', 'course_id']);
        });

        Schema::create('course_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'course_id']);
        });

        Schema::create('teacher_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teacher_profiles', 'user_id')->cascadeOnDelete();
            $table->unsignedInteger('amount_piasters');
            $table->string('method', 60);
            $table->string('reference_number', 120)->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('teacher_profiles', 'user_id')->cascadeOnDelete();
            $table->foreignId('enrollment_id')->unique()->constrained('enrollments')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->unsignedInteger('gross_amount_piasters');
            $table->unsignedSmallInteger('commission_rate_bps');
            $table->unsignedInteger('platform_commission_piasters');
            $table->unsignedInteger('teacher_net_piasters');
            $table->string('status', 30)->default('pending_settlement')->index();
            $table->foreignId('payout_id')->nullable()->constrained('teacher_payouts')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('reason');
            $table->string('status', 30)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_requests');
        Schema::dropIfExists('teacher_earnings');
        Schema::dropIfExists('teacher_payouts');
        Schema::dropIfExists('course_reviews');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('activation_code_redemptions');
        Schema::dropIfExists('activation_codes');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('orders');
    }
};
