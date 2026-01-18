<?php

namespace App\Observers;

use App\Models\ActivityLog;
use App\Models\Payment;

class PaymentObserver
{
    public function created(Payment $payment): void
    {
        $invoice = $payment->invoice;

        ActivityLog::log($payment, 'created', [
            'amount' => $payment->amount,
            'payment_method' => $payment->payment_method,
            'invoice_number' => $invoice->invoice_number,
            'invoice_id' => $invoice->id,
        ]);
    }

    public function deleted(Payment $payment): void
    {
        $invoice = $payment->invoice;

        ActivityLog::log($payment, 'deleted', [
            'amount' => $payment->amount,
            'invoice_number' => $invoice->invoice_number,
        ]);
    }
}
