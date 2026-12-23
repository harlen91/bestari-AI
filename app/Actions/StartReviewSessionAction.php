<?php

namespace App\Actions;

use App\Exceptions\InsufficientCreditsException;
use App\Models\Organization;
use App\Models\ReviewSession;
use App\Models\User;
use App\Notifications\LowCreditsNotification;
use App\Services\ReviewPipelineRunner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class StartReviewSessionAction
{
    public function execute(User $user, UploadedFile $file, array $data): ReviewSession
    {
        $notifyLowCredit = null;

        $session = DB::transaction(function () use ($user, $file, $data, &$notifyLowCredit): ReviewSession {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (! $lockedUser->canAccessTier((string) $data['target_tier'])) {
                throw new InsufficientCreditsException('Paket aktif Anda saat ini hanya mendukung telaah jurnal SINTA.');
            }

            $lockedOrg = null;
            if (! empty($data['organization_id'])) {
                $lockedOrg = Organization::whereKey((int) $data['organization_id'])->lockForUpdate()->first();
                if (! $lockedOrg || ! $lockedOrg->hasMember($lockedUser)) {
                    throw new InsufficientCreditsException('Anda tidak terdaftar pada organisasi/tim editorial yang dipilih.');
                }

                if ($lockedOrg->shared_credits < 1) {
                    throw new InsufficientCreditsException('Pool kredit bersama organisasi habis. Pindahkan kredit ke pool tim di halaman Tim Editorial.');
                }

                $lockedOrg->decrement('shared_credits');
            } else {
                if ($lockedUser->review_credits < 1) {
                    throw new InsufficientCreditsException('Kredit telaah Anda habis. Silakan beli kuota atau perpanjang paket di halaman Billing.');
                }

                $lockedUser->decrement('review_credits');
                $remaining = $lockedUser->fresh()->review_credits;

                if ($remaining <= 1 && $lockedUser->low_credit_notified_at === null) {
                    $lockedUser->update(['low_credit_notified_at' => now()]);
                    $notifyLowCredit = [$lockedUser, $remaining];
                }
            }

            $extension = strtolower($file->getClientOriginalExtension());
            $filename = Str::uuid()->toString().'.'.$extension;
            $storedPath = Storage::disk('private')->putFileAs(
                'manuscripts/'.$lockedUser->id,
                $file,
                $filename
            );

            $parentSession = null;
            $roundNumber = 1;
            if (! empty($data['parent_session_id'])) {
                $parentQuery = ReviewSession::query()->whereKey((string) $data['parent_session_id']);
                $parentQuery->where(function ($q) use ($lockedUser, $lockedOrg): void {
                    $q->where('user_id', $lockedUser->id);
                    if ($lockedOrg !== null) {
                        $q->orWhere('organization_id', $lockedOrg->id);
                    }
                });
                $parentSession = $parentQuery->firstOrFail();
                $roundNumber = $parentSession->round_number + 1;
            }

            $rebuttalText = trim((string) ($data['author_rebuttal_text'] ?? ''));

            $retentionHours = max(1, (int) ($data['retention_hours'] ?? $lockedUser->default_retention_hours ?? 168));
            $configuredMode = (string) config('bestari.pipeline_mode', 'queue');
            $executionMode = in_array($configuredMode, ['queue', 'step_by_step'], true) ? $configuredMode : 'queue';

            return ReviewSession::create([
                'user_id' => $lockedUser->id,
                'organization_id' => $lockedOrg?->id,
                'journal_rubric_id' => $data['journal_rubric_id'] ?? null,
                'parent_session_id' => $parentSession?->id,
                'manuscript_code' => trim((string) $data['manuscript_code']),
                'file_path' => $storedPath,
                'target_tier' => (string) $data['target_tier'],
                'discipline' => trim((string) $data['discipline']),
                'output_language' => in_array(($data['output_language'] ?? 'id'), ['id', 'en'], true)
                    ? (string) $data['output_language']
                    : 'id',
                'round_number' => $roundNumber,
                'author_rebuttal_text' => $rebuttalText !== '' ? $rebuttalText : null,
                'execution_mode' => $executionMode,
                'status' => 'queued',
                'progress_percentage' => 5,
                'current_stage_index' => 0,
                'current_stage_label' => $executionMode === 'step_by_step'
                    ? 'Menyiapkan pemrosesan bertahap'
                    : 'Menunggu antrean audit forensik',
                'purge_at' => now()->addHours($retentionHours),
            ]);
        });

        if ($notifyLowCredit !== null) {
            [$notifiedUser, $remainingCredits] = $notifyLowCredit;
            try {
                $notifiedUser->notify(new LowCreditsNotification($remainingCredits));
            } catch (Throwable $e) {
                Log::warning('Gagal mengirim email LowCreditsNotification: '.$e->getMessage());
            }
        }

        if ($session->execution_mode === 'queue') {
            app(ReviewPipelineRunner::class)->dispatchRemainingChain($session);
        }

        return $session;
    }
}
