<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class InvoiceController extends Controller
{
    public function __invoke(Request $request, PaymentTransaction $transaction, InvoiceService $invoiceService): Response
    {
        abort_unless(
            $request->user()->id === $transaction->user_id || $request->user()->isSuperAdmin(),
            403
        );

        abort_unless($transaction->status === 'paid', 404);

        $bytes = $invoiceService->renderPdfBytes($transaction);
        $filename = 'Bestari-Invoice-'.Str::slug((string) $transaction->invoice_number).'.pdf';
        $disposition = $request->boolean('view') ? 'inline' : 'attachment';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
        ]);
    }
}
