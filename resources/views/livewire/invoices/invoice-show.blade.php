<x-slot name="header">
    <div class="flex justify-between items-center">
        <div>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ $invoice->invoice_number }}
            </h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                {{ $invoice->client->name }}
            </p>
        </div>
        <div class="flex items-center gap-2">
            @if($invoice->status === 'draft')
                <button wire:click="markAsSent" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                    Mark as Sent
                </button>
            @endif

            @if(in_array($invoice->status, ['sent', 'viewed', 'overdue']))
                <button wire:click="openPaymentModal" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 focus:bg-green-700 active:bg-green-900 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    Record Payment
                </button>
            @endif

            <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                PDF
            </a>

            <a href="{{ route('invoices.edit', $invoice) }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                Edit
            </a>
        </div>
    </div>
</x-slot>

<div class="py-12">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        @if (session('message'))
            <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative dark:bg-green-900 dark:border-green-700 dark:text-green-300" role="alert">
                {{ session('message') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Invoice Details -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <!-- Header -->
                        <div class="flex justify-between items-start mb-8">
                            <div>
                                <h3 class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $invoice->invoice_number }}</h3>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium mt-2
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
                            </div>
                            <div class="text-right text-sm text-gray-500 dark:text-gray-400">
                                <p><span class="font-medium">Issue Date:</span> {{ $invoice->issue_date->format('M d, Y') }}</p>
                                <p><span class="font-medium">Due Date:</span> {{ $invoice->due_date->format('M d, Y') }}</p>
                                @if($invoice->paid_at)
                                    <p><span class="font-medium">Paid:</span> {{ $invoice->paid_at->format('M d, Y') }}</p>
                                @endif
                            </div>
                        </div>

                        <!-- Bill To -->
                        <div class="mb-8">
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase mb-2">Bill To</h4>
                            <div class="text-gray-900 dark:text-gray-100">
                                <p class="font-medium">{{ $invoice->client->name }}</p>
                                @if($invoice->client->address)
                                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $invoice->client->address }}</p>
                                @endif
                                @if($invoice->client->city || $invoice->client->postal_code || $invoice->client->country)
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ collect([$invoice->client->city, $invoice->client->postal_code, $invoice->client->country])->filter()->join(', ') }}
                                    </p>
                                @endif
                                @if($invoice->client->email)
                                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $invoice->client->email }}</p>
                                @endif
                            </div>
                        </div>

                        <!-- Line Items -->
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead>
                                    <tr>
                                        <th class="text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase py-3">Description</th>
                                        <th class="text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase py-3">Qty</th>
                                        <th class="text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase py-3">Price</th>
                                        <th class="text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase py-3">Tax</th>
                                        <th class="text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase py-3">Amount</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach($invoice->items as $item)
                                        <tr>
                                            <td class="py-4 text-sm text-gray-900 dark:text-gray-100">{{ $item->description }}</td>
                                            <td class="py-4 text-sm text-gray-500 dark:text-gray-400 text-right">{{ $item->quantity }}</td>
                                            <td class="py-4 text-sm text-gray-500 dark:text-gray-400 text-right">{{ number_format($item->unit_price, 2) }}</td>
                                            <td class="py-4 text-sm text-gray-500 dark:text-gray-400 text-right">{{ $item->tax_rate }}%</td>
                                            <td class="py-4 text-sm text-gray-900 dark:text-gray-100 text-right font-medium">{{ number_format($item->amount, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Totals -->
                        <div class="mt-6 border-t border-gray-200 dark:border-gray-700 pt-6">
                            <div class="flex justify-end">
                                <div class="w-64 space-y-2">
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-500 dark:text-gray-400">Subtotal</span>
                                        <span class="text-gray-900 dark:text-gray-100">{{ number_format($invoice->subtotal, 2) }} {{ $invoice->currency }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-500 dark:text-gray-400">Tax</span>
                                        <span class="text-gray-900 dark:text-gray-100">{{ number_format($invoice->tax_amount, 2) }} {{ $invoice->currency }}</span>
                                    </div>
                                    @if($invoice->discount_amount > 0)
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-500 dark:text-gray-400">Discount</span>
                                            <span class="text-gray-900 dark:text-gray-100">-{{ number_format($invoice->discount_amount, 2) }} {{ $invoice->currency }}</span>
                                        </div>
                                    @endif
                                    <div class="flex justify-between text-lg font-semibold border-t border-gray-200 dark:border-gray-700 pt-2">
                                        <span class="text-gray-900 dark:text-gray-100">Total</span>
                                        <span class="text-gray-900 dark:text-gray-100">{{ number_format($invoice->total, 2) }} {{ $invoice->currency }}</span>
                                    </div>
                                    @if($invoice->getTotalPaid() > 0)
                                        <div class="flex justify-between text-sm text-green-600 dark:text-green-400">
                                            <span>Paid</span>
                                            <span>-{{ number_format($invoice->getTotalPaid(), 2) }} {{ $invoice->currency }}</span>
                                        </div>
                                        <div class="flex justify-between text-lg font-semibold border-t border-gray-200 dark:border-gray-700 pt-2">
                                            <span class="text-gray-900 dark:text-gray-100">Amount Due</span>
                                            <span class="{{ $invoice->getAmountDue() > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }}">
                                                {{ number_format($invoice->getAmountDue(), 2) }} {{ $invoice->currency }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Notes and Terms -->
                        @if($invoice->notes || $invoice->terms)
                            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6 border-t border-gray-200 dark:border-gray-700 pt-6">
                                @if($invoice->notes)
                                    <div>
                                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase mb-2">Notes</h4>
                                        <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $invoice->notes }}</p>
                                    </div>
                                @endif
                                @if($invoice->terms)
                                    <div>
                                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase mb-2">Terms & Conditions</h4>
                                        <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $invoice->terms }}</p>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Payments -->
                @if($invoice->payments->count() > 0)
                    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Payments</h3>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                    <thead>
                                        <tr>
                                            <th class="text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase py-3">Date</th>
                                            <th class="text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase py-3">Method</th>
                                            <th class="text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase py-3">Notes</th>
                                            <th class="text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase py-3">Amount</th>
                                            <th class="py-3"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                        @foreach($invoice->payments as $payment)
                                            <tr>
                                                <td class="py-3 text-sm text-gray-900 dark:text-gray-100">{{ $payment->payment_date->format('M d, Y') }}</td>
                                                <td class="py-3 text-sm text-gray-500 dark:text-gray-400">{{ $payment->payment_method_label }}</td>
                                                <td class="py-3 text-sm text-gray-500 dark:text-gray-400">{{ $payment->notes ?? '-' }}</td>
                                                <td class="py-3 text-sm text-gray-900 dark:text-gray-100 text-right font-medium">{{ number_format($payment->amount, 2) }} {{ $invoice->currency }}</td>
                                                <td class="py-3 text-right">
                                                    <button wire:click="deletePayment({{ $payment->id }})" wire:confirm="Are you sure you want to delete this payment?" class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300 text-sm">
                                                        Delete
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Actions -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Actions</h3>
                        <div class="space-y-3">
                            @if($invoice->status !== 'cancelled' && $invoice->status !== 'paid')
                                <button wire:click="cancel" wire:confirm="Are you sure you want to cancel this invoice?" class="w-full inline-flex justify-center items-center px-4 py-2 bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200 rounded-md text-sm font-medium hover:bg-yellow-200 dark:hover:bg-yellow-800 transition">
                                    Cancel Invoice
                                </button>
                            @endif

                            <button wire:click="delete" wire:confirm="Are you sure you want to delete this invoice?" class="w-full inline-flex justify-center items-center px-4 py-2 bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200 rounded-md text-sm font-medium hover:bg-red-200 dark:hover:bg-red-800 transition">
                                Delete Invoice
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Share Link -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Share</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Send this link to your client to view the invoice:</p>
                        <div class="flex items-center gap-2">
                            <input type="text" readonly value="{{ $this->getPublicUrl() }}" class="flex-1 text-xs rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm" />
                            <button onclick="navigator.clipboard.writeText('{{ $this->getPublicUrl() }}')" class="px-3 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-md text-sm hover:bg-gray-200 dark:hover:bg-gray-600 transition">
                                Copy
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    @if($showPaymentModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="$set('showPaymentModal', false)"></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <form wire:submit="recordPayment">
                        <div class="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Record Payment</h3>

                            <div class="space-y-4">
                                <div>
                                    <x-input-label for="paymentAmount" :value="__('Amount')" />
                                    <x-text-input wire:model="paymentAmount" id="paymentAmount" class="block mt-1 w-full" type="number" step="0.01" min="0.01" max="{{ $invoice->getAmountDue() }}" required />
                                    <x-input-error :messages="$errors->get('paymentAmount')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="paymentDate" :value="__('Payment Date')" />
                                    <x-text-input wire:model="paymentDate" id="paymentDate" class="block mt-1 w-full" type="date" required />
                                    <x-input-error :messages="$errors->get('paymentDate')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="paymentMethod" :value="__('Payment Method')" />
                                    <select wire:model="paymentMethod" id="paymentMethod" class="block mt-1 w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        <option value="bank_transfer">Bank Transfer</option>
                                        <option value="cash">Cash</option>
                                        <option value="card">Card</option>
                                        <option value="other">Other</option>
                                    </select>
                                    <x-input-error :messages="$errors->get('paymentMethod')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label for="paymentNotes" :value="__('Notes (optional)')" />
                                    <textarea wire:model="paymentNotes" id="paymentNotes" rows="2" class="block mt-1 w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                                    <x-input-error :messages="$errors->get('paymentNotes')" class="mt-2" />
                                </div>
                            </div>
                        </div>

                        <div class="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                            <x-primary-button class="w-full sm:w-auto sm:ml-3">
                                Record Payment
                            </x-primary-button>
                            <button type="button" wire:click="$set('showPaymentModal', false)" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-800 text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:w-auto sm:text-sm">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
