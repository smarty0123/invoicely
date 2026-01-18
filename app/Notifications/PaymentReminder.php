<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class PaymentReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected Invoice $invoice
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $viewUrl = URL::signedRoute('invoices.public', ['invoice' => $this->invoice]);

        $daysOverdue = $this->invoice->due_date->diffInDays(now());
        $isOverdue = $this->invoice->due_date->isPast();

        $subject = $isOverdue
            ? 'Payment Overdue: Invoice ' . $this->invoice->invoice_number
            : 'Payment Reminder: Invoice ' . $this->invoice->invoice_number;

        $message = (new MailMessage)
            ->subject($subject)
            ->greeting('Hello ' . $this->invoice->client->name . ',');

        if ($isOverdue) {
            $message->line('This is a friendly reminder that payment for the following invoice is now **' . $daysOverdue . ' days overdue**.');
        } else {
            $message->line('This is a friendly reminder that payment for the following invoice is due soon.');
        }

        return $message
            ->line('**Invoice Number:** ' . $this->invoice->invoice_number)
            ->line('**Amount Due:** ' . number_format($this->invoice->getAmountDue(), 2) . ' ' . $this->invoice->currency)
            ->line('**Due Date:** ' . $this->invoice->due_date->format('M d, Y'))
            ->action('View Invoice', $viewUrl)
            ->line('Please arrange payment at your earliest convenience.')
            ->line('If you have already made this payment, please disregard this reminder.');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'amount_due' => $this->invoice->getAmountDue(),
        ];
    }
}
