<?php

namespace App\Services;

use App\Models\DeskEvaluationBatch;
use App\Models\DeskEvaluationItem;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class BatchDeskEvaluationService
{
    public function __construct(
        protected ManuscriptParserService $parser,
        protected CitationCrossCheckService $crossChecker
    ) {}

    /**
     * @param  array<int, UploadedFile>  $uploadedFiles
     */
    public function evaluate(User $user, array $uploadedFiles, array $meta): DeskEvaluationBatch
    {
        $orgId = ! empty($meta['organization_id']) ? (int) $meta['organization_id'] : null;
        if ($orgId !== null) {
            $org = Organization::find($orgId);
            if (! $org || ! $org->hasMember($user)) {
                throw new InvalidArgumentException('Anda tidak terdaftar pada organisasi/tim editorial yang dipilih.');
            }
        }

        $targetTier = (string) ($meta['target_tier'] ?? 'sinta_1_2');
        $highTier = in_array($targetTier, ['sinta_1_2', 'scopus_q1_q2'], true);
        $recencyThreshold = $highTier ? 60.0 : 40.0;
        $minRefsThreshold = $highTier ? 10 : 5;

        $batch = DeskEvaluationBatch::create([
            'user_id' => $user->id,
            'organization_id' => $orgId,
            'title' => trim((string) ($meta['title'] ?? 'Skrining Massal '.now()->format('d M Y'))),
            'target_tier' => $targetTier,
            'discipline' => trim((string) ($meta['discipline'] ?? 'Umum')),
            'status' => 'completed',
            'total_manuscripts' => count($uploadedFiles),
        ]);

        $deskRejectCount = 0;
        $proceedCount = 0;

        foreach (array_values($uploadedFiles) as $idx => $file) {
            $originalName = $file->getClientOriginalName();
            $stem = pathinfo($originalName, PATHINFO_FILENAME);
            $code = sprintf('DE-%02d-%s', $idx + 1, Str::upper(Str::limit(Str::slug($stem) ?: 'NASKAH', 20, '')));
            $ext = strtolower($file->getClientOriginalExtension());

            try {
                $sections = $this->parser->parse((string) $file->getRealPath(), $ext);
            } catch (Throwable $e) {
                $deskRejectCount++;
                DeskEvaluationItem::create([
                    'desk_evaluation_batch_id' => $batch->id,
                    'manuscript_code' => $code,
                    'original_filename' => Str::limit($originalName, 180, ''),
                    'word_count' => 0,
                    'imrad_score' => 0,
                    'missing_sections' => ManuscriptParserService::SECTIONS,
                    'total_references' => 0,
                    'recent_ratio_percent' => 0,
                    'orphan_citations_count' => 0,
                    'uncited_references_count' => 0,
                    'critical_flags' => ['Berkas gagal diekstrak atau kemungkinan PDF scan tanpa lapisan teks.'],
                    'recommendation' => 'desk_reject',
                    'summary_notes' => 'Disarankan Desk Reject karena naskah tidak dapat dibaca secara tekstual.',
                    'error_message' => Str::limit($e->getMessage(), 500),
                ]);

                continue;
            }

            $totalWords = 0;
            $presentCount = 0;
            $missingSections = [];
            $rawSections = [];

            foreach (ManuscriptParserService::SECTIONS as $secName) {
                $rawText = (string) ($sections[$secName]['raw_text'] ?? '');
                $secWords = (int) ($sections[$secName]['extracted_metadata']['word_count'] ?? 0);
                $rawSections[$secName] = $rawText;
                $totalWords += $secWords;

                $minRequired = $secName === 'references' ? 5 : 10;
                if ($secWords >= $minRequired) {
                    $presentCount++;
                } else {
                    $missingSections[] = $this->sectionLabel($secName);
                }
            }

            $imradScore = (int) round(($presentCount / count(ManuscriptParserService::SECTIONS)) * 100);
            $refMeta = $sections['references']['extracted_metadata'] ?? [];
            $totalRefs = (int) ($refMeta['total_references'] ?? 0);
            $recentRatio = (float) ($refMeta['recent_ratio_percent'] ?? 0.0);

            $crossCheck = $this->crossChecker->analyze($rawSections);
            $orphanCount = count($crossCheck['orphan_citations'] ?? []);
            $uncitedCount = count($crossCheck['uncited_references'] ?? []);

            $flags = [];
            if ($missingSections !== []) {
                $flags[] = 'Bagian IMRaD belum lengkap: '.implode(', ', $missingSections).'.';
            }
            if ($totalWords < 1500) {
                $flags[] = "Jumlah kata rendah ({$totalWords} kata, ideal >= 1.500 kata).";
            }
            if ($totalRefs < $minRefsThreshold) {
                $flags[] = "Jumlah referensi kurang ({$totalRefs} entri, batas minimum {$minRefsThreshold}).";
            }
            if ($totalRefs > 0 && $recentRatio < $recencyThreshold) {
                $flags[] = "Rasio sitasi 2022-2026 rendah ({$recentRatio}%, target >= {$recencyThreshold}%).";
            }
            if ($orphanCount > 0) {
                $flags[] = "Terdapat {$orphanCount} sitasi yatim tanpa entri di Daftar Pustaka.";
            }

            if ($imradScore < 50 || count($flags) >= 3 || ($totalWords < 800 && $totalRefs < 3)) {
                $recommendation = 'desk_reject';
                $deskRejectCount++;
                $summary = 'Struktur atau kelengkapan rujukan jauh di bawah ambang batas tier target.';
            } elseif ($imradScore < 80 || count($flags) >= 1 || $orphanCount > 0) {
                $recommendation = 'major_fix_before_review';
                $summary = 'Perlu perbaikan teknis oleh penulis sebelum dikirim ke mitra bestari.';
            } else {
                $recommendation = 'proceed_peer_review';
                $proceedCount++;
                $summary = 'Naskah memenuhi kelengkapan IMRaD dan rujukan awal untuk lanjut peer-review.';
            }

            DeskEvaluationItem::create([
                'desk_evaluation_batch_id' => $batch->id,
                'manuscript_code' => $code,
                'original_filename' => Str::limit($originalName, 180, ''),
                'word_count' => $totalWords,
                'imrad_score' => $imradScore,
                'missing_sections' => $missingSections,
                'total_references' => $totalRefs,
                'recent_ratio_percent' => $recentRatio,
                'orphan_citations_count' => $orphanCount,
                'uncited_references_count' => $uncitedCount,
                'critical_flags' => $flags,
                'recommendation' => $recommendation,
                'summary_notes' => $summary,
            ]);
        }

        $batch->update([
            'desk_reject_count' => $deskRejectCount,
            'proceed_count' => $proceedCount,
        ]);

        return $batch->load('items');
    }

    protected function sectionLabel(string $section): string
    {
        return match ($section) {
            'abstract' => 'Abstrak',
            'introduction' => 'Pendahuluan',
            'methods' => 'Metodologi',
            'results_discussion' => 'Hasil & Pembahasan',
            'conclusion' => 'Kesimpulan',
            'references' => 'Daftar Pustaka',
            default => ucfirst($section),
        };
    }
}
