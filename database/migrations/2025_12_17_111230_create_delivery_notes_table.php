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
        Schema::create('delivery_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('shipping_address_id')->constrained('addresses')->onDelete('cascade');
            $table->string('erpnext_docname')->unique()->nullable();
            $table->enum('status', ['Draft', 'To Bill', 'Completed', 'Return Issued', 'Cancelled', 'Closed'])->default('Draft');
            $table->date('delivery_date');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'delivery_date']);
        });

        Schema::create('delivery_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_note_id')->constrained()->onDelete('cascade');
            $table->foreignId('item_id')->constrained()->onDelete('cascade');
            $table->string('erpnext_docname')->nullable(); // Reference to item erpnext_docname
            $table->integer('quantity');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['delivery_note_id', 'item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_note_items');
        Schema::dropIfExists('delivery_notes');
    }
};