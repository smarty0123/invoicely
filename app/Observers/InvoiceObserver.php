<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Invoice;

class InvoiceObserver
{
    public function created(Invoice $invoice): void
    {
        ActivityLog::log($invoice, 'created', [
            'invoice_number' => $invoice->invoice_number,
            'client_id' => $invoice->client_id,
            'total' => $invoice->total,
        ]);
    }

    public function updated(Invoice $invoice): void
    {
        $changes = $invoice->getChanges();
        unset($changes['updated_at']);

        if (empty($changes)) {
            return;
        }

        // Log status changes as specific actions
        if (isset($changes['status'])) {
            $action = match ($changes['status']) {
                'sent' => 'sent',
                'viewed' => 'viewed',
                'paid' => 'paid',
                'overdue' => 'marked_overdue',
                'cancelled' => 'cancelled',
                default => 'updated',
            };

            ActivityLog::log($invoice, $action, [
                'invoice_number' => $invoice->invoice_number,
                'previous_status' => $invoice->getOriginal('status'),
                'new_status' => $changes['status'],
            ]);
        } else {
            ActivityLog::log($invoice, 'updated', [
                'invoice_number' => $invoice->invoice_number,
                'changes' => $changes,
            ]);
        }
    }

    public function deleted(Invoice $invoice): void
    {
        ActivityLog::log($invoice, 'deleted', [
            'invoice_number' => $invoice->invoice_number,
            'total' => $invoice->total,
        ]);
    }
}
