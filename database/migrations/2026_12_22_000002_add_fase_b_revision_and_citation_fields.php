<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('review_sessions', function (Blueprint $table): void {
            $table->foreignUuid('parent_session_id')
                ->nullable()
                ->after('journal_rubric_id')
                ->constrained('review_sessions')
                ->nullOnDelete();
            $table->unsignedTinyInteger('round_number')
                ->default(1)
                ->after('output_language');
            $table->longText('author_rebuttal_text')
                ->nullable()
                ->after('round_number');
        });

        Schema::table('forensic_findings', function (Blueprint $table): void {
            $table->foreignId('parent_finding_id')
                ->nullable()
                ->after('review_session_id')
                ->constrained('forensic_findings')
                ->nullOnDelete();
            $table->boolean('is_deterministic')
                ->default(false)
                ->after('is_included_in_report');
            $table->string('resolution_status', 20)
                ->nullable()
                ->after('is_deterministic');
        });
    }

    public function down(): void
    {
        Schema::table('forensic_findings', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_finding_id');
            $table->dropColumn(['is_deterministic', 'resolution_status']);
        });

        Schema::table('review_sessions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_session_id');
            $table->dropColumn(['round_number', 'author_rebuttal_text']);
        });
    }
};
