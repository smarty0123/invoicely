<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
        {{ $invoice ? __('Edit Invoice') : __('New Invoice') }}
    </h2>
</x-slot>

<div class="py-12">
    <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
        <form wire:submit="save">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 space-y-6">
                    <!-- Invoice Header -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <div class="lg:col-span-2">
                            <x-input-label for="client_id" :value="__('Client')" />
                            <select wire:model="client_id" id="client_id" class="block mt-1 w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="">Select a client</option>
                                @foreach($this->clients as $client)
                                    <option value="{{ $client->id }}">{{ $client->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('client_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="invoice_number" :value="__('Invoice Number')" />
                            <x-text-input wire:model="invoice_number" id="invoice_number" class="block mt-1 w-full" type="text" required />
                            <x-input-error :messages="$errors->get('invoice_number')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="currency" :value="__('Currency')" />
                            <select wire:model="currency" id="currency" class="block mt-1 w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="USD">USD</option>
                                <option value="EUR">EUR</option>
                                <option value="GBP">GBP</option>
                                <option value="CAD">CAD</option>
                                <option value="AUD">AUD</option>
                                <option value="JPY">JPY</option>
                                <option value="CHF">CHF</option>
                                <option value="CNY">CNY</option>
                                <option value="INR">INR</option>
                                <option value="THB">THB</option>
                            </select>
                            <x-input-error :messages="$errors->get('currency')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="issue_date" :value="__('Issue Date')" />
                            <x-text-input wire:model="issue_date" id="issue_date" class="block mt-1 w-full" type="date" required />
                            <x-input-error :messages="$errors->get('issue_date')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="due_date" :value="__('Due Date')" />
                            <x-text-input wire:model="due_date" id="due_date" class="block mt-1 w-full" type="date" required />
                            <x-input-error :messages="$errors->get('due_date')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Line Items -->
                    <div class="border-t border-gray-200 dark:border-gray-700 pt-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Line Items</h3>

                        <div class="space-y-4">
                            @foreach($items as $index => $item)
                                <div class="grid grid-cols-12 gap-4 items-start bg-gray-50 dark:bg-gray-700 p-4 rounded-lg" wire:key="item-{{ $index }}">
                                    <div class="col-span-12 md:col-span-5">
                                        <x-input-label :for="'items.'.$index.'.description'" :value="__('Description')" />
                                        <x-text-input wire:model="items.{{ $index }}.description" :id="'items.'.$index.'.description'" class="block mt-1 w-full" type="text" placeholder="Item description" />
                                        <x-input-error :messages="$errors->get('items.'.$index.'.description')" class="mt-2" />
                                    </div>

                                    <div class="col-span-6 md:col-span-2">
                                        <x-input-label :for="'items.'.$index.'.quantity'" :value="__('Qty')" />
                                        <x-text-input wire:model.live="items.{{ $index }}.quantity" :id="'items.'.$index.'.quantity'" class="block mt-1 w-full" type="number" step="0.01" min="0.01" />
                                        <x-input-error :messages="$errors->get('items.'.$index.'.quantity')" class="mt-2" />
                                    </div>

                                    <div class="col-span-6 md:col-span-2">
                                        <x-input-label :for="'items.'.$index.'.unit_price'" :value="__('Unit Price')" />
                                        <x-text-input wire:model.live="items.{{ $index }}.unit_price" :id="'items.'.$index.'.unit_price'" class="block mt-1 w-full" type="number" step="0.01" min="0" />
                                        <x-input-error :messages="$errors->get('items.'.$index.'.unit_price')" class="mt-2" />
                                    </div>

                                    <div class="col-span-6 md:col-span-2">
                                        <x-input-label :for="'items.'.$index.'.tax_rate'" :value="__('Tax %')" />
                                        <x-text-input wire:model.live="items.{{ $index }}.tax_rate" :id="'items.'.$index.'.tax_rate'" class="block mt-1 w-full" type="number" step="0.01" min="0" max="100" />
                                        <x-input-error :messages="$errors->get('items.'.$index.'.tax_rate')" class="mt-2" />
                                    </div>

                                    <div class="col-span-6 md:col-span-1 flex items-end justify-end">
                                        @if(count($items) > 1)
                                            <button type="button" wire:click="removeItem({{ $index }})" class="mb-1 p-2 text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach

                            <x-input-error :messages="$errors->get('items')" class="mt-2" />

                            <button type="button" wire:click="addItem" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                                Add Line Item
                            </button>
                        </div>
                    </div>

                    <!-- Totals -->
                    <div class="border-t border-gray-200 dark:border-gray-700 pt-6">
                        <div class="flex justify-end">
                            <div class="w-full md:w-1/2 lg:w-1/3 space-y-4">
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-500 dark:text-gray-400">Subtotal</span>
                                    <span class="text-gray-900 dark:text-gray-100 font-medium">{{ number_format($this->subtotal, 2) }} {{ $currency }}</span>
                                </div>
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-500 dark:text-gray-400">Tax</span>
                                    <span class="text-gray-900 dark:text-gray-100 font-medium">{{ number_format($this->taxTotal, 2) }} {{ $currency }}</span>
                                </div>
                                <div class="flex justify-between items-center text-sm">
                                    <span class="text-gray-500 dark:text-gray-400">Discount</span>
                                    <div class="w-32">
                                        <x-text-input wire:model.live="discount_amount" type="number" step="0.01" min="0" class="w-full text-right text-sm py-1" />
                                    </div>
                                </div>
                                <div class="flex justify-between text-lg font-semibold border-t border-gray-200 dark:border-gray-700 pt-4">
                                    <span class="text-gray-900 dark:text-gray-100">Total</span>
                                    <span class="text-gray-900 dark:text-gray-100">{{ number_format($this->total, 2) }} {{ $currency }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Notes and Terms -->
                    <div class="border-t border-gray-200 dark:border-gray-700 pt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <x-input-label for="notes" :value="__('Notes')" />
                            <textarea wire:model="notes" id="notes" rows="4" class="block mt-1 w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Notes visible to client"></textarea>
                            <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="terms" :value="__('Terms & Conditions')" />
                            <textarea wire:model="terms" id="terms" rows="4" class="block mt-1 w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Payment terms, late fees, etc."></textarea>
                            <x-input-error :messages="$errors->get('terms')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center justify-end gap-4 border-t border-gray-200 dark:border-gray-700 pt-6">
                        <a href="{{ route('invoices.index') }}" wire:navigate class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                            {{ __('Cancel') }}
                        </a>
                        <x-primary-button>
                            {{ $invoice ? __('Update Invoice') : __('Create Invoice') }}
                        </x-primary-button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
