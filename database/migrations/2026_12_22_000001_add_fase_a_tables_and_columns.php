<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('institution', 150)->nullable()->after('preferred_language');
            $table->unsignedSmallInteger('default_retention_hours')->default(168)->after('institution');
            $table->boolean('notify_on_review_completed')->default(true)->after('default_retention_hours');
            $table->timestamp('low_credit_notified_at')->nullable()->after('notify_on_review_completed');
        });

        Schema::table('review_sessions', function (Blueprint $table) {
            $table->string('execution_mode', 20)->default('queue')->after('output_language');
            $table->unsignedTinyInteger('current_stage_index')->default(0)->after('progress_percentage');
        });

        Schema::create('review_stage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('review_session_id')->constrained()->cascadeOnDelete();
            $table->string('stage_name', 40);
            $table->string('model_name', 100)->nullable();
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->decimal('estimated_cost_usd', 10, 6)->default(0);
            $table->string('status', 20)->default('completed');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['review_session_id', 'stage_name']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('review_stage_logs');

        Schema::table('review_sessions', function (Blueprint $table) {
            $table->dropColumn(['execution_mode', 'current_stage_index']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'institution',
                'default_retention_hours',
                'notify_on_review_completed',
                'low_credit_notified_at',
            ]);
        });
    }
};
