<?php

namespace App\Services;

use App\Actions\HandleReviewPipelineFailureAction;
use App\Exceptions\InsufficientCreditsException;
use App\Jobs\Review\AuditCitationSotaJob;
use App\Jobs\Review\AuditClaimEvidenceJob;
use App\Jobs\Review\AuditMethodologyJob;
use App\Jobs\Review\AuditRevisionDiffJob;
use App\Jobs\Review\ParseManuscriptJob;
use App\Jobs\Review\SynthesizeReviewReportJob;
use App\Models\Organization;
use App\Models\ReviewSession;
use App\Models\ReviewStageLog;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ReviewPipelineRunner
{
    public const STAGES = [
        1 => ['name' => 'parse', 'job' => ParseManuscriptJob::class],
        2 => ['name' => 'claim_evidence', 'job' => AuditClaimEvidenceJob::class],
        3 => ['name' => 'methodology', 'job' => AuditMethodologyJob::class],
        4 => ['name' => 'citation_sota', 'job' => AuditCitationSotaJob::class],
        5 => ['name' => 'synthesize', 'job' => SynthesizeReviewReportJob::class],
    ];

    public function stagesFor(ReviewSession $session): array
    {
        $stages = self::STAGES;

        if ($session->isRevisionRound()) {
            $stages[2] = ['name' => 'revision_diff', 'job' => AuditRevisionDiffJob::class];
        }

        return $stages;
    }

    public function dispatchRemainingChain(ReviewSession $session): void
    {
        $jobs = [];
        foreach ($this->stagesFor($session) as $index => $stage) {
            if ($index > $session->current_stage_index) {
                $jobClass = $stage['job'];
                $jobs[] = new $jobClass($session->id);
            }
        }

        if ($jobs === []) {
            return;
        }

        $sessionId = $session->id;

        Bus::chain($jobs)
            ->catch(function (Throwable $e) use ($sessionId): void {
                app(HandleReviewPipelineFailureAction::class)->execute($sessionId, $e);
            })
            ->dispatch();
    }

    public function runNextStage(ReviewSession $session): ReviewSession
    {
        $stageTimeLimit = max(30, (int) config('bestari.stage_time_limit', 120));
        if (function_exists('set_time_limit')) {
            @set_time_limit($stageTimeLimit);
        }

        $lock = Cache::lock("bestari:session-step:{$session->id}", max(60, $stageTimeLimit));

        $executed = $lock->get(function () use ($session): void {
            $fresh = ReviewSession::find($session->id);
            if (! $fresh || ! $fresh->isProcessing() || $fresh->current_stage_index >= 5) {
                return;
            }

            $nextIndex = $fresh->current_stage_index + 1;
            $stage = $this->stagesFor($fresh)[$nextIndex] ?? null;
            if (! $stage) {
                return;
            }

            $jobClass = $stage['job'];
            $job = new $jobClass($fresh->id);

            try {
                app()->call([$job, 'handle']);
            } catch (Throwable $e) {
                ReviewStageLog::create([
                    'review_session_id' => $fresh->id,
                    'stage_name' => $stage['name'],
                    'model_name' => null,
                    'prompt_tokens' => 0,
                    'completion_tokens' => 0,
                    'total_tokens' => 0,
                    'duration_ms' => 0,
                    'estimated_cost_usd' => 0,
                    'status' => 'failed',
                    'error_message' => Str::limit($e->getMessage(), 500),
                ]);

                app(HandleReviewPipelineFailureAction::class)->execute($fresh->id, $e);
            }
        });

        if ($executed === false) {
            return $session->fresh();
        }

        return $session->fresh();
    }

    public function retryFailedSession(ReviewSession $session): ReviewSession
    {
        $updated = DB::transaction(function () use ($session): ReviewSession {
            $lockedSession = ReviewSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($lockedSession->status !== 'failed' || $lockedSession->isPurged()) {
                return $lockedSession;
            }

            $lockedUser = User::whereKey($lockedSession->user_id)->lockForUpdate()->firstOrFail();

            if ($lockedSession->credit_refunded) {
                if ($lockedSession->organization_id !== null) {
                    $lockedOrg = Organization::whereKey($lockedSession->organization_id)->lockForUpdate()->firstOrFail();
                    if ($lockedOrg->shared_credits < 1) {
                        throw new InsufficientCreditsException('Pool kredit bersama organisasi tidak mencukupi untuk mengulang sesi ini.');
                    }

                    $lockedOrg->decrement('shared_credits');
                } else {
                    if ($lockedUser->review_credits < 1) {
                        throw new InsufficientCreditsException('Kredit telaah tidak mencukupi untuk mengulang sesi ini. Silakan isi ulang kuota di halaman Billing.');
                    }

                    $lockedUser->decrement('review_credits');
                }

                $lockedSession->credit_refunded = false;
            }

            $mode = config('bestari.pipeline_mode', 'queue');
            $lockedSession->execution_mode = in_array($mode, ['queue', 'step_by_step'], true) ? $mode : 'queue';
            $lockedSession->status = $lockedSession->current_stage_index === 0 ? 'queued' : 'auditing';
            $lockedSession->error_message = null;
            $lockedSession->current_stage_label = 'Melanjutkan audit dari tahap terakhir';
            $lockedSession->save();

            return $lockedSession;
        });

        if ($updated->isProcessing() && $updated->execution_mode === 'queue') {
            $this->dispatchRemainingChain($updated);
        }

        return $updated;
    }
}
