<x-slot name="header">
    <div class="flex justify-between items-center">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ $client->name }}
            </h2>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('invoices.create', ['client' => $client->id]) }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                {{ __('New Invoice') }}
            </a>
            <a href="{{ route('clients.edit', $client) }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                {{ __('Edit') }}
            </a>
        </div>
    </div>
</x-slot>

<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        @if (session('message'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative dark:bg-green-900 dark:border-green-700 dark:text-green-300" role="alert">
                {{ session('message') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Client Details -->
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Client Details</h3>

                        <dl class="space-y-4">
                            @if($client->email)
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Email</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                        <a href="mailto:{{ $client->email }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                            {{ $client->email }}
                                        </a>
                                    </dd>
                                </div>
                            @endif

                            @if($client->phone)
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Phone</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                        <a href="tel:{{ $client->phone }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                            {{ $client->phone }}
                                        </a>
                                    </dd>
                                </div>
                            @endif

                            @if($client->address || $client->city || $client->country)
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Address</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                        @if($client->address){{ $client->address }}<br>@endif
                                        @if($client->city || $client->postal_code)
                                            {{ collect([$client->city, $client->postal_code])->filter()->join(', ') }}<br>
                                        @endif
                                        @if($client->country){{ $client->country }}@endif
                                    </dd>
                                </div>
                            @endif

                            @if($client->tax_number)
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Tax Number</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $client->tax_number }}</dd>
                                </div>
                            @endif

                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Currency</dt>
                                <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $client->currency }}</dd>
                            </div>

                            @if($client->notes)
                                <div>
                                    <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Notes</dt>
                                    <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100 whitespace-pre-line">{{ $client->notes }}</dd>
                                </div>
                            @endif
                        </dl>

                        <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                            <button wire:click="delete" wire:confirm="Are you sure you want to delete this client?" class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300 text-sm font-medium">
                                Delete Client
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Summary Card -->
                <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Summary</h3>

                        <dl class="space-y-4">
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Outstanding Amount</dt>
                                <dd class="mt-1 text-2xl font-semibold {{ $totalOutstanding > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-gray-100' }}">
                                    {{ number_format($totalOutstanding, 2) }} {{ $client->currency }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Total Invoices</dt>
                                <dd class="mt-1 text-lg text-gray-900 dark:text-gray-100">{{ $client->invoices()->count() }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>

            <!-- Recent Invoices -->
            <div class="lg:col-span-2">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Recent Invoices</h3>
                            <a href="{{ route('invoices.index', ['client' => $client->id]) }}" wire:navigate class="text-sm text-indigo-600 dark:text-indigo-400 hover:underline">
                                View all
                            </a>
                        </div>

                        @if($invoices->count() > 0)
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead class="bg-gray-50 dark:bg-gray-700">
                                        <tr>
                                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                                Number
                                            </th>
                                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                                Date
                                            </th>
                                            <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                                Status
                                            </th>
                                            <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                                                Total
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                        @foreach($invoices as $invoice)
                                            <tr>
                                                <td class="px-4 py-3 whitespace-nowrap">
                                                    <a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="text-indigo-600 dark:text-indigo-400 hover:underline font-medium">
                                                        {{ $invoice->invoice_number }}
                                                    </a>
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                                    {{ $invoice->issue_date->format('M d, Y') }}
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap">
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                                        @switch($invoice->status)
                                                            @case('draft') bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300 @break
                                                            @case('sent') bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-300 @break
                                                            @case('viewed') bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-300 @break
                                                            @case('paid') bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-300 @break
                                                            @case('overdue') bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-300 @break
                                                            @case('cancelled') bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300 @break
                                                        @endswitch
                                                    ">
                                                        {{ ucfirst($invoice->status) }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100 text-right font-medium">
                                                    {{ number_format($invoice->total, 2) }} {{ $invoice->currency }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-12">
                                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">No invoices yet.</p>
                                <a href="{{ route('invoices.create', ['client' => $client->id]) }}" wire:navigate class="mt-2 inline-flex items-center text-sm text-indigo-600 dark:text-indigo-400 hover:underline">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                    </svg>
                                    Create first invoice
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
