<?php

namespace App\Console\Commands;

use App\Actions\PurgeManuscriptAction;
use App\Models\ReviewSession;
use Illuminate\Console\Command;

class PurgeExpiredManuscripts extends Command
{
    protected $signature = 'bestari:purge-manuscripts';

    protected $description = 'Menghapus berkas naskah fisik dan teks mentah yang melewati batas Zero-Retention Mode sambil mempertahankan laporan reviu.';

    public function handle(PurgeManuscriptAction $purgeAction): int
    {
        $sessions = ReviewSession::query()
            ->whereNull('purged_at')
            ->whereNotNull('purge_at')
            ->where('purge_at', '<=', now())
            ->whereIn('status', ['completed', 'failed'])
            ->get();

        $purgedCount = 0;

        foreach ($sessions as $session) {
            $purgeAction->execute($session);
            $purgedCount++;
        }

        $this->info("Zero-Retention selesai: {$purgedCount} naskah telah dibersihkan.");

        return self::SUCCESS;
    }
}
