<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('shipment_stop_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_stop_id')->constrained()->onDelete('cascade');
            $table->foreignId('item_id')->constrained()->onDelete('cascade');
            $table->integer('qty'); // Quantity of this item
            $table->enum('action', ['pickup', 'dropoff', 'transfer']); // Item action at this stop
            $table->enum('status', ['pending', 'completed', 'canceled'])->default('pending');
            $table->text('item_notes')->nullable(); // Specific item notes
            $table->timestamps();

            // Indexes
            $table->index('shipment_stop_id');
            $table->index('item_id');
            $table->index(['shipment_stop_id', 'item_id']);
            $table->index(['action', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_stop_items');
    }
};
