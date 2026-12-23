<?php

namespace App\Http\Controllers;

use App\Models\ReviewSession;
use App\Services\DocxReportExporter;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportReviewController extends Controller
{
    public function __invoke(ReviewSession $session, DocxReportExporter $exporter): BinaryFileResponse
    {
        Gate::authorize('export', $session);

        $filePath = $exporter->export($session);
        $downloadName = 'Bestari-Review-'.Str::slug($session->manuscript_code).'.docx';

        return response()->download($filePath, $downloadName)->deleteFileAfterSend(true);
    }
}
