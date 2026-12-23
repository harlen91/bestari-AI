<?php

namespace App\Http\Controllers;

use App\Models\DeskEvaluationBatch;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportDeskEvalBatchController extends Controller
{
    public function __invoke(Request $request, DeskEvaluationBatch $batch): StreamedResponse
    {
        $user = $request->user();
        $isOrgMember = $batch->organization_id !== null
            && $batch->organization !== null
            && $batch->organization->hasMember($user);

        abort_unless($user->id === $batch->user_id || $isOrgMember || $user->isSuperAdmin(), 403);

        $batch->loadMissing('items');
        $filename = 'bestari-desk-eval-'.Str::slug($batch->title).'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($batch): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Kode',
                'Nama Berkas',
                'Jumlah Kata',
                'Skor IMRaD (%)',
                'Bagian Hilang',
                'Total Referensi',
                'Rasio Sitasi 2022-2026 (%)',
                'Sitasi Yatim',
                'Pustaka Tidak Disitir',
                'Rekomendasi Awal',
                'Catatan Temuan Kritis',
            ]);

            foreach ($batch->items as $item) {
                fputcsv($handle, [
                    $item->manuscript_code,
                    $item->original_filename,
                    $item->word_count,
                    $item->imrad_score,
                    implode('; ', $item->missing_sections ?? []),
                    $item->total_references,
                    $item->recent_ratio_percent,
                    $item->orphan_citations_count,
                    $item->uncited_references_count,
                    $item->recommendationLabel(),
                    implode(' | ', $item->critical_flags ?? []),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
