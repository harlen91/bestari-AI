<?php

namespace App\Services;

use App\Models\PaymentTransaction;

class InvoiceService
{
    public function __construct(
        protected PdfReportExporter $pdfExporter
    ) {}

    public function assignInvoiceNumber(PaymentTransaction $transaction): string
    {
        if (filled($transaction->invoice_number)) {
            return (string) $transaction->invoice_number;
        }

        $prefix = 'INV/BST/'.($transaction->paid_at ?? now())->format('Ym').'/';
        $seq = PaymentTransaction::where('invoice_number', 'like', $prefix.'%')->count() + 1;

        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $exists = PaymentTransaction::where('invoice_number', $candidate)->exists();
            $seq++;
        } while ($exists);

        $transaction->invoice_number = $candidate;
        $transaction->save();

        return $candidate;
    }

    public function renderPdfBytes(PaymentTransaction $transaction): string
    {
        $this->assignInvoiceNumber($transaction);
        $transaction->loadMissing(['user', 'subscriptionPlan', 'promoCode']);

        return $this->pdfExporter->renderViewToPdfBytes('exports.invoice-pdf', [
            'transaction' => $transaction,
            'user' => $transaction->user,
            'plan' => $transaction->subscriptionPlan,
            'promo' => $transaction->promoCode,
        ], 'portrait');
    }
}
