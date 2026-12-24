<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('allow_marketing_emails')
                ->default(true)
                ->after('notify_on_review_completed');
        });

        Schema::create('subscription_offer_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by_admin_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->nullable()->constrained('subscription_plans')->nullOnDelete();
            $table->foreignId('promo_code_id')->nullable()->constrained('promo_codes')->nullOnDelete();
            $table->foreignId('target_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 180);
            $table->string('headline', 180);
            $table->text('intro_message');
            $table->string('audience_segment', 32);
            $table->string('status', 24)->default('draft');
            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subscription_offer_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained('subscription_offer_campaigns')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('email', 190);
            $table->string('status', 20)->default('pending');
            $table->string('error_message', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_offer_deliveries');
        Schema::dropIfExists('subscription_offer_campaigns');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('allow_marketing_emails');
        });
    }
};
