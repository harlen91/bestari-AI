<?php

namespace App\Actions;

use App\Models\Organization;
use App\Models\ReviewSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class HandleReviewPipelineFailureAction
{
    public function execute(string $sessionId, Throwable $exception): void
    {
        DB::transaction(function () use ($sessionId, $exception): void {
            $session = ReviewSession::whereKey($sessionId)->lockForUpdate()->first();

            if (! $session) {
                return;
            }

            $session->status = 'failed';
            $session->current_stage_label = 'Proses audit dihentikan karena kendala teknis';
            $session->error_message = Str::limit($exception->getMessage(), 500);

            if (! $session->credit_refunded) {
                $session->credit_refunded = true;

                if ($session->organization_id !== null) {
                    $org = Organization::whereKey($session->organization_id)->lockForUpdate()->first();
                    if ($org) {
                        $org->increment('shared_credits');
                    }
                } else {
                    $user = User::whereKey($session->user_id)->lockForUpdate()->first();
                    if ($user) {
                        $user->increment('review_credits');
                    }
                }
            }

            $session->save();
        });
    }
}
