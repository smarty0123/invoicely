<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'amount',
        'payment_date',
        'payment_method',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Payment $payment) {
            $payment->updateInvoiceStatus();
        });

        static::deleted(function (Payment $payment) {
            $payment->updateInvoiceStatus();
        });
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    protected function updateInvoiceStatus(): void
    {
        $invoice = $this->invoice;

        if ($invoice->isPaid()) {
            $invoice->markAsPaid();
        } elseif ($invoice->status === 'paid') {
            $invoice->update(['status' => 'sent', 'paid_at' => null]);
        }
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'cash' => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'card' => 'Card',
            'other' => 'Other',
            default => ucfirst($this->payment_method),
        };
    }
}
