<?php

namespace App\Jobs\Review;

use App\Actions\HandleReviewPipelineFailureAction;
use App\Models\ReviewSession;
use App\Notifications\ReviewCompletedNotification;
use App\Services\ReviewReportSynthesizerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class SynthesizeReviewReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public array $backoff = [10, 30];

    public int $timeout = 120;

    public function __construct(
        public string $sessionId
    ) {}

    public function handle(ReviewReportSynthesizerService $synthesizer): void
    {
        $session = ReviewSession::with('user')->find($this->sessionId);
        if (! $session) {
            return;
        }

        $session->update([
            'status' => 'auditing',
            'progress_percentage' => 95,
            'current_stage_label' => 'Menyusun laporan akhir dan skor rubrik OJS',
        ]);

        $synthesizer->synthesize($session, 'synthesize');

        $session->update([
            'status' => 'completed',
            'progress_percentage' => 100,
            'current_stage_index' => 5,
            'current_stage_label' => 'Laporan forensik siap ditelaah',
            'error_message' => null,
        ]);

        $user = $session->user;
        if ($user && $user->notify_on_review_completed) {
            try {
                $user->notify(new ReviewCompletedNotification($session->fresh()));
            } catch (Throwable $e) {
                Log::warning('Gagal mengirim email ReviewCompletedNotification: '.$e->getMessage());
            }
        }
    }

    public function failed(Throwable $exception): void
    {
        app(HandleReviewPipelineFailureAction::class)->execute($this->sessionId, $exception);
    }
}
