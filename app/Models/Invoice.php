<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'organization_id',
        'client_id',
        'invoice_number',
        'status',
        'issue_date',
        'due_date',
        'paid_at',
        'subtotal',
        'tax_amount',
        'discount_amount',
        'total',
        'currency',
        'notes',
        'terms',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function calculateTotals(): void
    {
        $subtotal = $this->items->sum('amount');
        $taxAmount = $this->items->sum(function ($item) {
            return $item->amount * ($item->tax_rate / 100);
        });

        $this->subtotal = $subtotal;
        $this->tax_amount = $taxAmount;
        $this->total = $subtotal + $taxAmount - $this->discount_amount;
    }

    public function getTotalPaid(): float
    {
        return $this->payments->sum('amount');
    }

    public function getAmountDue(): float
    {
        return $this->total - $this->getTotalPaid();
    }

    public function isPaid(): bool
    {
        return $this->getAmountDue() <= 0;
    }

    public function isOverdue(): bool
    {
        return !$this->isPaid() && $this->due_date->isPast() && $this->status !== 'cancelled';
    }

    public function markAsSent(): void
    {
        if ($this->status === 'draft') {
            $this->update(['status' => 'sent']);
        }
    }

    public function markAsViewed(): void
    {
        if (in_array($this->status, ['sent'])) {
            $this->update(['status' => 'viewed']);
        }
    }

    public function markAsPaid(): void
    {
        $this->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'gray',
            'sent' => 'blue',
            'viewed' => 'yellow',
            'paid' => 'green',
            'overdue' => 'red',
            'cancelled' => 'gray',
            default => 'gray',
        };
    }
}
