<?php

namespace App\Services;

use App\Models\ReviewSession;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class PdfReportExporter
{
    public function export(ReviewSession $session): string
    {
        $session->loadMissing(['journalRubric', 'output', 'findings', 'user', 'parentSession']);

        $scores = is_array($session->output?->rubric_scores)
            ? array_values($session->output->rubric_scores)
            : [];

        $includedFindings = $session->findings
            ->where('is_included_in_report', true)
            ->values();

        $markdownOptions = [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ];

        $commentsRaw = trim((string) ($session->output?->comments_to_author ?? ''));
        $confidentialRaw = trim((string) ($session->output?->confidential_to_editor ?? ''));

        $html = view('exports.review-report-pdf', [
            'session' => $session,
            'scores' => $scores,
            'includedFindings' => $includedFindings,
            'commentsHtml' => $commentsRaw !== '' ? Str::markdown($commentsRaw, $markdownOptions) : '',
            'confidentialHtml' => $confidentialRaw !== '' ? Str::markdown($confidentialRaw, $markdownOptions) : '',
        ])->render();

        $dompdf = $this->makeDompdf();
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $exportDir = storage_path('app/private/exports');
        File::ensureDirectoryExists($exportDir);

        $filename = 'bestari-review-'.Str::slug($session->manuscript_code).'-'.now()->format('Ymd-His').'.pdf';
        $fullPath = $exportDir.DIRECTORY_SEPARATOR.$filename;

        File::put($fullPath, $dompdf->output());

        return $fullPath;
    }

    public function renderViewToPdfBytes(string $view, array $data, string $orientation = 'portrait'): string
    {
        $html = view($view, $data)->render();

        $dompdf = $this->makeDompdf();
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();

        return $dompdf->output();
    }

    protected function makeDompdf(): Dompdf
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        return new Dompdf($options);
    }
}
