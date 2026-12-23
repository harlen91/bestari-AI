<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('journal_issn', 30)->nullable();
            $table->unsignedInteger('shared_credits')->default(0);
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('organization_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 24)->default('reviewer');
            $table->timestamps();

            $table->unique(['organization_id', 'user_id']);
        });

        Schema::table('review_sessions', function (Blueprint $table): void {
            $table->foreignId('organization_id')
                ->nullable()
                ->after('user_id')
                ->constrained('organizations')
                ->nullOnDelete();
        });

        Schema::table('journal_rubrics', function (Blueprint $table): void {
            $table->foreignId('organization_id')
                ->nullable()
                ->after('user_id')
                ->constrained('organizations')
                ->nullOnDelete();
        });

        Schema::create('desk_evaluation_batches', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->string('title', 140);
            $table->string('target_tier', 24);
            $table->string('discipline', 120);
            $table->string('status', 24)->default('completed');
            $table->unsignedSmallInteger('total_manuscripts')->default(0);
            $table->unsignedSmallInteger('desk_reject_count')->default(0);
            $table->unsignedSmallInteger('proceed_count')->default(0);
            $table->timestamps();
        });

        Schema::create('desk_evaluation_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('desk_evaluation_batch_id')->constrained('desk_evaluation_batches')->cascadeOnDelete();
            $table->string('manuscript_code', 80);
            $table->string('original_filename', 180);
            $table->unsignedInteger('word_count')->default(0);
            $table->unsignedTinyInteger('imrad_score')->default(0);
            $table->json('missing_sections')->nullable();
            $table->unsignedSmallInteger('total_references')->default(0);
            $table->decimal('recent_ratio_percent', 5, 1)->default(0);
            $table->unsignedSmallInteger('orphan_citations_count')->default(0);
            $table->unsignedSmallInteger('uncited_references_count')->default(0);
            $table->json('critical_flags')->nullable();
            $table->string('recommendation', 24);
            $table->text('summary_notes')->nullable();
            $table->string('error_message', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desk_evaluation_items');
        Schema::dropIfExists('desk_evaluation_batches');

        Schema::table('journal_rubrics', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::table('review_sessions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('organization_id');
        });

        Schema::dropIfExists('organization_members');
        Schema::dropIfExists('organizations');
    }
};
