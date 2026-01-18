<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;

class MarkOverdueInvoices extends Command
{
    protected $signature = 'invoices:mark-overdue';

    protected $description = 'Mark invoices as overdue when they pass their due date';

    public function handle(): int
    {
        $count = Invoice::whereIn('status', ['sent', 'viewed'])
            ->where('due_date', '<', now()->startOfDay())
            ->update(['status' => 'overdue']);

        $this->info("Marked {$count} invoice(s) as overdue.");

        return Command::SUCCESS;
    }
}
