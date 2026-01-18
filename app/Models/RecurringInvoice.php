<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecurringInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'organization_id',
        'client_id',
        'frequency',
        'next_issue_date',
        'last_issued_at',
        'is_active',
        'template_data',
    ];

    protected function casts(): array
    {
        return [
            'next_issue_date' => 'date',
            'last_issued_at' => 'datetime',
            'is_active' => 'boolean',
            'template_data' => 'array',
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

    public function generateInvoice(): Invoice
    {
        $invoice = Invoice::create([
            'organization_id' => $this->organization_id,
            'client_id' => $this->client_id,
            'invoice_number' => $this->organization->generateInvoiceNumber(),
            'status' => 'draft',
            'issue_date' => now(),
            'due_date' => now()->addDays($this->template_data['payment_terms'] ?? 30),
            'currency' => $this->template_data['currency'] ?? $this->organization->default_currency,
            'notes' => $this->template_data['notes'] ?? null,
            'terms' => $this->template_data['terms'] ?? null,
        ]);

        foreach ($this->template_data['items'] ?? [] as $item) {
            $invoice->items()->create([
                'description' => $item['description'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'tax_rate' => $item['tax_rate'] ?? 0,
            ]);
        }

        $invoice->calculateTotals();
        $invoice->save();

        $this->update([
            'last_issued_at' => now(),
            'next_issue_date' => $this->calculateNextIssueDate(),
        ]);

        return $invoice;
    }

    public function calculateNextIssueDate(): \Carbon\Carbon
    {
        $date = $this->next_issue_date->copy();

        return match ($this->frequency) {
            'weekly' => $date->addWeek(),
            'monthly' => $date->addMonth(),
            'quarterly' => $date->addMonths(3),
            'yearly' => $date->addYear(),
            default => $date->addMonth(),
        };
    }

    public function getFrequencyLabelAttribute(): string
    {
        return match ($this->frequency) {
            'weekly' => 'Weekly',
            'monthly' => 'Monthly',
            'quarterly' => 'Quarterly',
            'yearly' => 'Yearly',
            default => ucfirst($this->frequency),
        };
    }
}
