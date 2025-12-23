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
            $table->integer('qty');
            $table->enum('action', ['pickup', 'dropoff', 'transfer']);
            $table->enum('status', ['pending', 'completed', 'canceled'])->default('pending');
            $table->text('item_notes')->nullable();
            $table->timestamps();

            $table->index(['shipment_stop_id', 'item_id']);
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
