<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::middleware(['auth', 'verified', 'org'])->group(function () {
    Route::get('dashboard', \App\Livewire\Dashboard::class)->name('dashboard');

    // Clients
    Route::get('clients', \App\Livewire\Clients\ClientIndex::class)->name('clients.index');
    Route::get('clients/create', \App\Livewire\Clients\ClientForm::class)->name('clients.create');
    Route::get('clients/{client}', \App\Livewire\Clients\ClientShow::class)->name('clients.show');
    Route::get('clients/{client}/edit', \App\Livewire\Clients\ClientForm::class)->name('clients.edit');

    // Invoices
    Route::get('invoices', \App\Livewire\Invoices\InvoiceIndex::class)->name('invoices.index');
    Route::get('invoices/create', \App\Livewire\Invoices\InvoiceForm::class)->name('invoices.create');
    Route::get('invoices/{invoice}', \App\Livewire\Invoices\InvoiceShow::class)->name('invoices.show');
    Route::get('invoices/{invoice}/edit', \App\Livewire\Invoices\InvoiceForm::class)->name('invoices.edit');
    Route::get('invoices/{invoice}/pdf', [\App\Http\Controllers\InvoicePdfController::class, 'download'])->name('invoices.pdf');

    // Recurring Invoices
    Route::get('recurring-invoices', \App\Livewire\RecurringInvoices\RecurringInvoiceIndex::class)->name('recurring-invoices.index');
    Route::get('recurring-invoices/create', \App\Livewire\RecurringInvoices\RecurringInvoiceForm::class)->name('recurring-invoices.create');
    Route::get('recurring-invoices/{recurringInvoice}/edit', \App\Livewire\RecurringInvoices\RecurringInvoiceForm::class)->name('recurring-invoices.edit');

    // Settings
    Route::get('settings/organization', \App\Livewire\Settings\OrganizationSettings::class)->name('settings.organization');
});

Route::middleware(['auth'])->group(function () {
    Route::view('profile', 'profile')->name('profile');
    Route::get('organizations/create', \App\Livewire\Organizations\OrganizationForm::class)->name('organizations.create');
});

// Public invoice view (signed URL)
Route::get('invoice/{invoice}/view', [\App\Http\Controllers\InvoicePdfController::class, 'publicView'])
    ->name('invoices.public')
    ->middleware('signed');

require __DIR__.'/auth.php';
