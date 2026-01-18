<?php

namespace App\Notifications;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class InvoiceSent extends Notification implements ShouldQueue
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

        return (new MailMessage)
            ->subject('Invoice ' . $this->invoice->invoice_number . ' from ' . $this->invoice->organization->name)
            ->greeting('Hello ' . $this->invoice->client->name . ',')
            ->line('You have received a new invoice from ' . $this->invoice->organization->name . '.')
            ->line('**Invoice Number:** ' . $this->invoice->invoice_number)
            ->line('**Amount Due:** ' . number_format($this->invoice->total, 2) . ' ' . $this->invoice->currency)
            ->line('**Due Date:** ' . $this->invoice->due_date->format('M d, Y'))
            ->action('View Invoice', $viewUrl)
            ->line('Thank you for your business!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'amount' => $this->invoice->total,
        ];
    }
}
