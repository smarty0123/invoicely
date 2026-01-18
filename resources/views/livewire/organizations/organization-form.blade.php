<x-slot name="header">
    <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
        {{ __('Create Organization') }}
    </h2>
</x-slot>

<div class="py-12">
    <div class="max-w-xl mx-auto sm:px-6 lg:px-8">
        <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
            <form wire:submit="save" class="p-6 space-y-6">
                <div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 mb-6">
                        Create a new organization to manage clients and invoices. You can switch between organizations at any time.
                    </p>

                    <x-input-label for="name" :value="__('Organization Name')" />
                    <x-text-input wire:model="name" id="name" class="block mt-1 w-full" type="text" required autofocus placeholder="e.g., Acme Inc." />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div class="flex items-center justify-end">
                    <x-primary-button>
                        {{ __('Create Organization') }}
                    </x-primary-button>
                </div>
            </form>
        </div>
    </div>
</div>
