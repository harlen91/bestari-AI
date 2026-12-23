<?php

namespace App\Http\Controllers;

use App\Models\ReviewSession;
use App\Services\PdfReportExporter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportReviewPdfController extends Controller
{
    public function __invoke(ReviewSession $session, PdfReportExporter $exporter): BinaryFileResponse
    {
        Gate::authorize('export', $session);

        $filePath = $exporter->export($session);
        $downloadName = 'Bestari-Review-'.Str::slug($session->manuscript_code).'.pdf';

        return response()->download($filePath, $downloadName)->deleteFileAfterSend(true);
    }
}
