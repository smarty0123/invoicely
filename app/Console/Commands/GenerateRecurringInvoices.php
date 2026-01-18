<?php

namespace App\Console\Commands;

use App\Models\RecurringInvoice;
use Illuminate\Console\Command;

class GenerateRecurringInvoices extends Command
{
    protected $signature = 'invoices:generate-recurring';

    protected $description = 'Generate invoices from recurring invoice templates';

    public function handle(): int
    {
        $recurringInvoices = RecurringInvoice::with(['organization', 'client'])
            ->where('is_active', true)
            ->where('next_issue_date', '<=', now()->endOfDay())
            ->get();

        $generated = 0;

        foreach ($recurringInvoices as $recurring) {
            try {
                $invoice = $recurring->generateInvoice();
                $this->info("Generated invoice {$invoice->invoice_number} for {$recurring->client->name}");
                $generated++;
            } catch (\Exception $e) {
                $this->error("Failed to generate invoice for recurring #{$recurring->id}: {$e->getMessage()}");
            }
        }

        $this->info("Generated {$generated} invoice(s) from recurring templates.");

        return Command::SUCCESS;
    }
}
