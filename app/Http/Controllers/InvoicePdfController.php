<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvoicePdfController extends Controller
{
    public function download(Invoice $invoice): Response
    {
        if ($invoice->organization_id !== auth()->user()->current_organization_id) {
            abort(403);
        }

        $invoice->load(['organization', 'client', 'items']);

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
        ]);

        return $pdf->download($invoice->invoice_number . '.pdf');
    }

    public function publicView(Request $request, Invoice $invoice): Response
    {
        $invoice->load(['organization', 'client', 'items']);

        if (in_array($invoice->status, ['sent'])) {
            $invoice->markAsViewed();
        }

        $pdf = Pdf::loadView('pdf.invoice', [
            'invoice' => $invoice,
        ]);

        return $pdf->stream($invoice->invoice_number . '.pdf');
    }
}
