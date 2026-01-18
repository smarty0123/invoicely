<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public function getOrganizationIdProperty(): int
    {
        return auth()->user()->current_organization_id;
    }

    public function getRevenueThisMonthProperty(): float
    {
        return Payment::whereHas('invoice', function ($query) {
            $query->where('organization_id', $this->organizationId);
        })
            ->whereMonth('payment_date', now()->month)
            ->whereYear('payment_date', now()->year)
            ->sum('amount');
    }

    public function getRevenueThisYearProperty(): float
    {
        return Payment::whereHas('invoice', function ($query) {
            $query->where('organization_id', $this->organizationId);
        })
            ->whereYear('payment_date', now()->year)
            ->sum('amount');
    }

    public function getOutstandingAmountProperty(): float
    {
        return Invoice::where('organization_id', $this->organizationId)
            ->whereIn('status', ['sent', 'viewed', 'overdue'])
            ->sum('total');
    }

    public function getOverdueCountProperty(): int
    {
        return Invoice::where('organization_id', $this->organizationId)
            ->where('status', 'overdue')
            ->count();
    }

    public function getOverdueAmountProperty(): float
    {
        return Invoice::where('organization_id', $this->organizationId)
            ->where('status', 'overdue')
            ->sum('total');
    }

    public function getTotalClientsProperty(): int
    {
        return auth()->user()->currentOrganization->clients()->count();
    }

    public function getRecentInvoicesProperty()
    {
        return Invoice::with('client')
            ->where('organization_id', $this->organizationId)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
    }

    public function getMonthlyRevenueProperty(): array
    {
        $data = Payment::whereHas('invoice', function ($query) {
            $query->where('organization_id', $this->organizationId);
        })
            ->whereYear('payment_date', now()->year)
            ->selectRaw('CAST(strftime("%m", payment_date) AS INTEGER) as month, SUM(amount) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->pluck('total', 'month')
            ->toArray();

        $months = [];
        for ($i = 1; $i <= 12; $i++) {
            $months[$i] = $data[$i] ?? 0;
        }

        return $months;
    }

    public function getInvoicesByStatusProperty(): array
    {
        return Invoice::where('organization_id', $this->organizationId)
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
    }

    public function getCurrencyProperty(): string
    {
        return auth()->user()->currentOrganization->default_currency ?? 'THB';
    }

    public function getRecentActivityProperty()
    {
        return ActivityLog::with('user')
            ->where('organization_id', $this->organizationId)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard');
    }
}
