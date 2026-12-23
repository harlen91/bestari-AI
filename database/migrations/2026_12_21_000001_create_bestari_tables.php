<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('billing_type')->default('recurring_days');
            $table->unsignedInteger('price_idr');
            $table->unsignedInteger('credits_included');
            $table->unsignedInteger('duration_days')->default(30);
            $table->json('features_list');
            $table->string('allowed_tiers')->default('all');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('order_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('gross_amount');
            $table->string('status')->default('pending');
            $table->string('payment_type')->nullable();
            $table->string('snap_token')->nullable();
            $table->string('snap_redirect_url')->nullable();
            $table->json('midtrans_payload')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('created_at');
        });

        Schema::create('journal_rubrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('tier_category');
            $table->string('discipline')->default('general');
            $table->json('criteria_schema');
            $table->boolean('is_system_preset')->default(false);
            $table->timestamps();
        });

        Schema::create('review_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('journal_rubric_id')->nullable()->constrained()->nullOnDelete();
            $table->string('manuscript_code');
            $table->string('file_path')->nullable();
            $table->string('target_tier');
            $table->string('discipline');
            $table->string('output_language', 5)->default('id');
            $table->string('status')->default('queued');
            $table->unsignedTinyInteger('progress_percentage')->default(0);
            $table->string('current_stage_label')->nullable();
            $table->text('error_message')->nullable();
            $table->string('final_recommendation')->nullable();
            $table->boolean('credit_refunded')->default(false);
            $table->timestamp('purge_at')->nullable();
            $table->timestamp('purged_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['purge_at', 'purged_at']);
        });

        Schema::create('manuscript_chunks', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('review_session_id')->constrained()->cascadeOnDelete();
            $table->string('section_name');
            $table->longText('raw_text');
            $table->json('extracted_metadata')->nullable();
            $table->timestamps();

            $table->index(['review_session_id', 'section_name']);
        });

        Schema::create('forensic_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('review_session_id')->constrained()->cascadeOnDelete();
            $table->string('pillar');
            $table->string('severity');
            $table->string('section_reference');
            $table->text('verbatim_quote')->nullable();
            $table->text('forensic_analysis');
            $table->text('suggested_comment');
            $table->boolean('is_included_in_report')->default(true);
            $table->timestamps();

            $table->index(['review_session_id', 'pillar']);
            $table->index(['review_session_id', 'severity']);
        });

        Schema::create('review_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('review_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('rubric_scores')->nullable();
            $table->longText('comments_to_author')->nullable();
            $table->longText('confidential_to_editor')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_outputs');
        Schema::dropIfExists('forensic_findings');
        Schema::dropIfExists('manuscript_chunks');
        Schema::dropIfExists('review_sessions');
        Schema::dropIfExists('journal_rubrics');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('subscription_plans');
    }
};
