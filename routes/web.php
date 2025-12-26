<?php

use App\Http\Controllers\AddressController;
use App\Http\Controllers\AddressPullController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPullController;
use App\Http\Controllers\DeliveryNoteController;
use App\Http\Controllers\DeliveryNotePullController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ItemPullController;
use App\Http\Controllers\ShipmentController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('customers/pull', CustomerPullController::class)->name('customers.pull');
    Route::get('customers/search', [CustomerController::class, 'search'])->name('customers.search');
    Route::post('addresses/pull', AddressPullController::class)->name('addresses.pull');
    Route::get('addresses/search', [AddressController::class, 'search'])->name('addresses.search');
    Route::post('items/pull', ItemPullController::class)->name('items.pull');
    Route::post('delivery-notes/pull', DeliveryNotePullController::class)->name('delivery-notes.pull');
    Route::get('delivery-notes/search', [DeliveryNoteController::class, 'search'])->name('delivery-notes.search');

    Route::resource('customers', CustomerController::class);
    Route::resource('addresses', AddressController::class)->except(['show']);
    Route::resource('items', ItemController::class)->except(['show']);
    Route::resource('delivery-notes', DeliveryNoteController::class);
    Route::resource('shipments', ShipmentController::class);
    Route::get('delivery-notes/{deliveryNote}/shipment-data', [ShipmentController::class, 'getDeliveryNoteData'])->name('delivery-notes.shipment-data');
});

require __DIR__.'/settings.php';
