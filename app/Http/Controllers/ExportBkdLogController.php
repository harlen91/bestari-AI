<?php

namespace App\Http\Controllers;

use App\Models\ReviewSession;
use App\Services\PdfReportExporter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportBkdLogController extends Controller
{
    public function __invoke(Request $request, PdfReportExporter $pdfExporter): Response|StreamedResponse
    {
        $user = $request->user();
        $format = strtolower((string) $request->query('format', 'pdf'));
        $format = in_array($format, ['csv', 'pdf'], true) ? $format : 'pdf';

        $fromInput = trim((string) $request->query('from', ''));
        $toInput = trim((string) $request->query('to', ''));

        $query = ReviewSession::query()
            ->with('journalRubric')
            ->withCount(['findings as included_findings_count' => fn ($q) => $q->where('is_included_in_report', true)])
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->orderByDesc('created_at');

        $fromDate = null;
        $toDate = null;

        if ($fromInput !== '') {
            try {
                $fromDate = Carbon::parse($fromInput)->startOfDay();
                $query->where('created_at', '>=', $fromDate);
            } catch (\Throwable) {
                $fromDate = null;
            }
        }

        if ($toInput !== '') {
            try {
                $toDate = Carbon::parse($toInput)->endOfDay();
                $query->where('created_at', '<=', $toDate);
            } catch (\Throwable) {
                $toDate = null;
            }
        }

        $sessions = $query->get();

        $periodLabel = match (true) {
            $fromDate && $toDate => $fromDate->format('d/m/Y').' s.d. '.$toDate->format('d/m/Y'),
            $fromDate !== null => 'Mulai '.$fromDate->format('d/m/Y'),
            $toDate !== null => 'Hingga '.$toDate->format('d/m/Y'),
            default => 'Seluruh Periode',
        };

        if ($format === 'csv') {
            $filename = 'bestari-bkd-log-'.now()->format('Ymd').'.csv';

            return response()->streamDownload(function () use ($sessions, $user): void {
                $handle = fopen('php://output', 'w');
                fwrite($handle, "\xEF\xBB\xBF");

                fputcsv($handle, [
                    'Tanggal',
                    'Kode Naskah',
                    'Putaran',
                    'Target Tier',
                    'Disiplin Ilmu',
                    'Rubrik Evaluasi',
                    'Bahasa',
                    'Rekomendasi Final',
                    'Temuan Terpilih',
                    'Institusi Reviewer',
                    'Status Zero-Retention',
                ]);

                foreach ($sessions as $session) {
                    fputcsv($handle, [
                        $session->created_at->format('Y-m-d'),
                        $session->manuscript_code,
                        'R'.$session->round_number,
                        $session->tierLabel(),
                        $session->discipline,
                        $session->journalRubric?->name ?? 'Rubrik Standar',
                        $session->output_language === 'en' ? 'English' : 'Bahasa Indonesia',
                        $session->recommendationLabel(),
                        $session->included_findings_count,
                        $user->institution ?? '',
                        $session->isPurged() ? 'Di-purge' : 'Tersimpan sementara',
                    ]);
                }

                fclose($handle);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $bytes = $pdfExporter->renderViewToPdfBytes('exports.bkd-log-pdf', [
            'user' => $user,
            'sessions' => $sessions,
            'periodLabel' => $periodLabel,
            'revisionCount' => $sessions->where('round_number', '>', 1)->count(),
            'totalFindings' => $sessions->sum('included_findings_count'),
            'scopusCount' => $sessions->whereIn('target_tier', ['scopus_q1_q2', 'scopus_q3_q4'])->count(),
        ], 'landscape');

        $filename = 'bestari-bkd-log-'.now()->format('Ymd').'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
