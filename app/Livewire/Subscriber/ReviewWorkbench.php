<?php

namespace App\Livewire\Subscriber;

use App\Actions\PurgeManuscriptAction;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\SumoPodException;
use App\Models\ForensicFinding;
use App\Models\ReviewOutput;
use App\Models\ReviewSession;
use App\Services\ReviewPipelineRunner;
use App\Services\ReviewReportSynthesizerService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Forensic Workbench | Bestari.ai')]
class ReviewWorkbench extends Component
{
    public ReviewSession $session;

    public string $activeTab = 'findings';

    public string $activeSection = 'abstract';

    public string $severityFilter = 'all';

    public string $pillarFilter = 'all';

    public string $mobilePane = 'review';

    public array $findingComments = [];

    public array $findingIncluded = [];

    public bool $showManualForm = false;

    public string $manualPillar = 'claim_evidence';

    public string $manualSeverity = 'major';

    public string $manualSection = 'results_discussion';

    public string $manualQuote = '';

    public string $manualAnalysis = '';

    public string $manualComment = '';

    public array $rubricScores = [];

    public string $finalRecommendation = 'major';

    public string $commentsToAuthor = '';

    public string $confidentialToEditor = '';

    public bool $previewMarkdown = false;

    public bool $confirmPurgeModal = false;

    public string $statusMessage = '';

    public string $errorMessage = '';

    public function mount(ReviewSession $session): void
    {
        Gate::authorize('view', $session);

        $this->session = $session;
        $this->syncStateFromDatabase();
    }

    public function refreshSession(): void
    {
        $wasProcessing = $this->session->isProcessing();
        $this->session->refresh();

        if ($wasProcessing && ! $this->session->isProcessing()) {
            $this->syncStateFromDatabase();
        }
    }

    public function advanceStep(ReviewPipelineRunner $runner): void
    {
        Gate::authorize('update', $this->session);

        if (function_exists('set_time_limit')) {
            @set_time_limit(max(30, (int) config('bestari.stage_time_limit', 120)));
        }

        $this->session->refresh();

        if (! $this->session->isProcessing() || ! $this->session->usesStepByStep()) {
            if ($this->session->status === 'completed') {
                $this->syncStateFromDatabase();
            }

            return;
        }

        $this->session = $runner->runNextStage($this->session);

        if ($this->session->status === 'completed') {
            $this->syncStateFromDatabase();
            $this->statusMessage = 'Seluruh 5 tahap audit forensik selesai. Laporan siap ditelaah.';

            return;
        }

        if ($this->session->isProcessing() && $this->session->usesStepByStep()) {
            $this->dispatch('bestari-next-step');
        }
    }

    public function retrySession(ReviewPipelineRunner $runner): void
    {
        Gate::authorize('update', $this->session);

        $this->errorMessage = '';
        $this->statusMessage = '';

        try {
            $this->session = $runner->retryFailedSession($this->session);
        } catch (InsufficientCreditsException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        if ($this->session->isProcessing() && $this->session->usesStepByStep()) {
            $this->dispatch('bestari-next-step');
        }
    }

    protected function syncStateFromDatabase(): void
    {
        $this->session->load(['chunks', 'findings', 'output', 'journalRubric']);

        $firstNonEmpty = $this->session->chunks->first(fn ($chunk): bool => trim($chunk->raw_text) !== '');
        if ($firstNonEmpty) {
            $this->activeSection = $firstNonEmpty->section_name;
        }

        $this->findingComments = [];
        $this->findingIncluded = [];

        foreach ($this->session->findings as $finding) {
            $this->findingComments[$finding->id] = (string) $finding->suggested_comment;
            $this->findingIncluded[$finding->id] = (bool) $finding->is_included_in_report;
        }

        $this->rubricScores = is_array($this->session->output?->rubric_scores)
            ? array_values($this->session->output->rubric_scores)
            : [];

        $this->finalRecommendation = $this->session->final_recommendation ?? 'major';
        $this->commentsToAuthor = (string) ($this->session->output?->comments_to_author ?? '');
        $this->confidentialToEditor = (string) ($this->session->output?->confidential_to_editor ?? '');
    }

    public function saveFindingComment(int $findingId): void
    {
        Gate::authorize('update', $this->session);

        $finding = ForensicFinding::query()
            ->where('review_session_id', $this->session->id)
            ->findOrFail($findingId);

        $finding->update([
            'suggested_comment' => trim((string) ($this->findingComments[$findingId] ?? '')),
        ]);

        $this->statusMessage = 'Perubahan komentar temuan tersimpan.';
    }

    public function toggleFindingIncluded(int $findingId): void
    {
        Gate::authorize('update', $this->session);

        $finding = ForensicFinding::query()
            ->where('review_session_id', $this->session->id)
            ->findOrFail($findingId);

        $newState = ! $finding->is_included_in_report;
        $finding->update(['is_included_in_report' => $newState]);
        $this->findingIncluded[$findingId] = $newState;
    }

    public function updateFindingResolution(int $findingId, string $status): void
    {
        Gate::authorize('update', $this->session);

        if (! in_array($status, ['resolved', 'partial', 'unresolved'], true)) {
            return;
        }

        $finding = ForensicFinding::query()
            ->where('review_session_id', $this->session->id)
            ->findOrFail($findingId);

        $finding->update(['resolution_status' => $status]);
        $this->statusMessage = 'Status tindak lanjut revisi diperbarui ke '.$finding->resolutionLabel().'.';
    }

    public function addManualFinding(): void
    {
        Gate::authorize('update', $this->session);

        $this->validate([
            'manualPillar' => ['required', 'in:claim_evidence,novelty,methodology,citation,editorial'],
            'manualSeverity' => ['required', 'in:critical,major,minor,praise'],
            'manualSection' => ['required', 'in:abstract,introduction,methods,results_discussion,conclusion,references'],
            'manualQuote' => ['nullable', 'string', 'max:1000'],
            'manualAnalysis' => ['required', 'string', 'min:10', 'max:2000'],
            'manualComment' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'manualAnalysis.required' => 'Analisis temuan wajib diisi.',
            'manualComment.required' => 'Komentar untuk penulis wajib diisi.',
        ]);

        $finding = ForensicFinding::create([
            'review_session_id' => $this->session->id,
            'pillar' => $this->manualPillar,
            'severity' => $this->manualSeverity,
            'section_reference' => $this->manualSection,
            'verbatim_quote' => trim($this->manualQuote) !== '' ? trim($this->manualQuote) : null,
            'forensic_analysis' => trim($this->manualAnalysis),
            'suggested_comment' => trim($this->manualComment),
            'is_included_in_report' => true,
        ]);

        $this->findingComments[$finding->id] = $finding->suggested_comment;
        $this->findingIncluded[$finding->id] = true;

        $this->manualQuote = '';
        $this->manualAnalysis = '';
        $this->manualComment = '';
        $this->showManualForm = false;
        $this->statusMessage = 'Catatan manual berhasil ditambahkan ke daftar temuan.';
    }

    public function deleteFinding(int $findingId): void
    {
        Gate::authorize('update', $this->session);

        ForensicFinding::query()
            ->where('review_session_id', $this->session->id)
            ->findOrFail($findingId)
            ->delete();

        unset($this->findingComments[$findingId], $this->findingIncluded[$findingId]);
        $this->statusMessage = 'Temuan telah dihapus dari sesi ini.';
    }

    public function jumpToQuote(string $section, string $quote): void
    {
        $this->activeSection = $section;
        $this->mobilePane = 'manuscript';
        $this->dispatch('highlight-quote', section: $section, quote: $quote);
    }

    public function saveRubricScores(): void
    {
        Gate::authorize('update', $this->session);

        $sanitized = [];
        foreach ($this->rubricScores as $row) {
            $maxScore = max(1, (int) ($row['max_score'] ?? 5));
            $score = max(1, min($maxScore, (int) ($row['score'] ?? 3)));
            $sanitized[] = [
                'key' => (string) ($row['key'] ?? ''),
                'label' => (string) ($row['label'] ?? ''),
                'score' => $score,
                'max_score' => $maxScore,
                'weight' => (int) ($row['weight'] ?? 0),
                'justification' => trim((string) ($row['justification'] ?? '')),
            ];
        }

        $this->rubricScores = $sanitized;

        ReviewOutput::updateOrCreate(
            ['review_session_id' => $this->session->id],
            ['rubric_scores' => $sanitized]
        );

        $this->statusMessage = 'Skor dan justifikasi rubrik OJS tersimpan.';
    }

    public function saveFinalReport(): void
    {
        Gate::authorize('update', $this->session);

        $this->validate([
            'finalRecommendation' => ['required', 'in:accept,minor,major,reject'],
        ]);

        ReviewOutput::updateOrCreate(
            ['review_session_id' => $this->session->id],
            [
                'comments_to_author' => trim($this->commentsToAuthor),
                'confidential_to_editor' => trim($this->confidentialToEditor),
            ]
        );

        $this->session->update([
            'final_recommendation' => $this->finalRecommendation,
        ]);

        $this->statusMessage = 'Laporan final dan rekomendasi keputusan telah disimpan.';
    }

    public function recompileReport(ReviewReportSynthesizerService $synthesizer): void
    {
        Gate::authorize('update', $this->session);

        if (function_exists('set_time_limit')) {
            @set_time_limit(max(30, (int) config('bestari.stage_time_limit', 120)));
        }

        $this->errorMessage = '';
        $this->statusMessage = '';

        try {
            $synthesizer->synthesize($this->session->fresh(['findings', 'journalRubric', 'output']), 'recompile');
            $this->session = $this->session->fresh(['chunks', 'findings', 'output', 'journalRubric']);
            $this->syncStateFromDatabase();
            $this->activeTab = 'report';
            $this->statusMessage = 'Laporan akhir berhasil dikompilasi ulang dari temuan terpilih.';
        } catch (SumoPodException $e) {
            $this->errorMessage = 'Gagal mengompilasi ulang laporan: '.$e->getMessage();
        }
    }

    public function executePurge(PurgeManuscriptAction $purgeAction): void
    {
        Gate::authorize('purge', $this->session);

        $this->session = $purgeAction->execute($this->session);
        $this->confirmPurgeModal = false;
        $this->session->load(['chunks', 'findings', 'output', 'journalRubric']);
        $this->statusMessage = 'Naskah asli telah dihapus permanen (Zero-Retention Mode). Laporan reviu tetap tersimpan utuh.';
    }

    public function render()
    {
        $this->session->load(['chunks', 'findings', 'output', 'journalRubric', 'parentSession']);

        $allFindings = $this->session->findings;

        $filteredFindings = $allFindings
            ->when($this->severityFilter !== 'all', fn ($c) => $c->where('severity', $this->severityFilter))
            ->when($this->pillarFilter !== 'all', fn ($c) => $c->where('pillar', $this->pillarFilter))
            ->values();

        $severityCounts = [
            'all' => $allFindings->count(),
            'critical' => $allFindings->where('severity', 'critical')->count(),
            'major' => $allFindings->where('severity', 'major')->count(),
            'minor' => $allFindings->where('severity', 'minor')->count(),
            'praise' => $allFindings->where('severity', 'praise')->count(),
        ];

        $chunksMap = [];
        foreach ($this->session->chunks as $chunk) {
            $chunksMap[$chunk->section_name] = [
                'label' => $chunk->sectionLabel(),
                'text' => (string) $chunk->raw_text,
                'metadata' => $chunk->extracted_metadata ?? [],
            ];
        }

        $totalWeight = collect($this->rubricScores)->sum(fn ($r) => (int) ($r['weight'] ?? 0));
        $weightedScore = 0.0;
        if ($totalWeight > 0) {
            foreach ($this->rubricScores as $row) {
                $max = max(1, (int) ($row['max_score'] ?? 5));
                $weightedScore += ((int) ($row['score'] ?? 0) / $max) * (int) ($row['weight'] ?? 0);
            }
        }

        $ojsLines = [
            'Rekomendasi Keputusan: '.$this->session->recommendationLabel(),
            'Putaran Reviu: R'.$this->session->round_number,
        ];

        if (! empty($this->rubricScores)) {
            $ojsLines[] = '';
            $ojsLines[] = '=== PENILAIAN RUBRIK ===';
            foreach ($this->rubricScores as $row) {
                $ojsLines[] = sprintf(
                    '- %s: %s/%s (%s)',
                    $row['label'] ?? '-',
                    $row['score'] ?? '-',
                    $row['max_score'] ?? 5,
                    trim((string) ($row['justification'] ?? '-'))
                );
            }
        }

        if (trim($this->commentsToAuthor) !== '') {
            $ojsLines[] = '';
            $ojsLines[] = '=== COMMENTS TO AUTHOR ===';
            $ojsLines[] = trim($this->commentsToAuthor);
        }

        return view('livewire.subscriber.review-workbench', [
            'findings' => $filteredFindings,
            'severityCounts' => $severityCounts,
            'chunksMap' => $chunksMap,
            'weightedScore' => round($weightedScore, 1),
            'totalWeight' => $totalWeight,
            'includedCount' => $allFindings->where('is_included_in_report', true)->count(),
            'ojsQuickCopyText' => implode("\n", $ojsLines),
        ]);
    }
}
