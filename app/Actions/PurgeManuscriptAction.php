<?php

namespace App\Actions;

use App\Models\ManuscriptChunk;
use App\Models\ReviewSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PurgeManuscriptAction
{
    public function execute(ReviewSession $session): ReviewSession
    {
        return DB::transaction(function () use ($session): ReviewSession {
            $locked = ReviewSession::whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($locked->file_path && Storage::disk('private')->exists($locked->file_path)) {
                Storage::disk('private')->delete($locked->file_path);
            }

            ManuscriptChunk::where('review_session_id', $locked->id)->update([
                'raw_text' => '',
                'extracted_metadata' => json_encode(['purged' => true, 'purged_at' => now()->toIso8601String()]),
            ]);

            $locked->update([
                'file_path' => null,
                'purged_at' => $locked->purged_at ?? now(),
            ]);

            return $locked->fresh();
        });
    }
}
