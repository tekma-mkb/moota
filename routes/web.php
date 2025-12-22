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
    Route::post('addresses/pull', AddressPullController::class)->name('addresses.pull');
    Route::post('items/pull', ItemPullController::class)->name('items.pull');
    Route::post('delivery-notes/pull', DeliveryNotePullController::class)->name('delivery-notes.pull');

    Route::resource('customers', CustomerController::class)->except(['show']);
    Route::resource('addresses', AddressController::class)->except(['show']);
    Route::resource('items', ItemController::class)->except(['show']);
    Route::resource('delivery-notes', DeliveryNoteController::class);
    Route::resource('shipments', ShipmentController::class);

    // Shipment specific routes
    Route::patch('shipments/{shipment}/status', [ShipmentController::class, 'updateStatus'])->name('shipments.updateStatus');
    Route::patch('shipments/{shipment}/stops/{stop}/status', [ShipmentController::class, 'updateStopStatus'])->name('shipments.stops.updateStatus');
    Route::get('api/shipments/customer-addresses', [ShipmentController::class, 'getCustomerAddresses'])->name('api.shipments.customer-addresses');
    
    // Bulk operations
    Route::post('shipments/bulk-update-status', [ShipmentController::class, 'bulkUpdateStatus'])->name('shipments.bulkUpdateStatus');
    Route::post('shipments/bulk-delete', [ShipmentController::class, 'bulkDestroy'])->name('shipments.bulkDestroy');
    
    // Shipment duplication
    Route::post('shipments/{shipment}/duplicate', [ShipmentController::class, 'duplicate'])->name('shipments.duplicate');
    
    // Statistics
    Route::get('shipments/statistics', [ShipmentController::class, 'statistics'])->name('shipments.statistics');
});

require __DIR__.'/settings.php';
