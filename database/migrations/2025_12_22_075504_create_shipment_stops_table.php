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
        Schema::create('shipment_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->onDelete('cascade');
            $table->foreignId('customer_id')->constrained()->onDelete('cascade');
            $table->foreignId('address_id')->constrained()->onDelete('cascade');
            $table->foreignId('delivery_note_id')->nullable()->constrained()->onDelete('set null');
            $table->string('contact_person')->nullable(); // Override contact person
            $table->string('contact_phone')->nullable(); // Override contact phone
            $table->integer('sequence'); // Order of stops
            $table->enum('type', ['pickup', 'drop-off']);
            $table->enum('status', ['pending', 'picked up', 'delivered', 'canceled'])->default('pending');
            $table->datetime('actual_arrival_time')->nullable(); // When actually arrived
            $table->text('stop_notes')->nullable(); // Specific stop notes
            $table->timestamps();

            // Indexes
            $table->unique(['shipment_id', 'sequence']); // Unique sequence per shipment
            $table->index('shipment_id');
            $table->index('customer_id');
            $table->index('address_id');
            $table->index('delivery_note_id');
            $table->index(['type', 'sequence']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipment_stops');
    }
};
