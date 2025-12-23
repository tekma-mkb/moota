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
            $table->string('contact_person')->nullable();
            $table->string('contact_phone')->nullable();
            $table->integer('sequence');
            $table->enum('type', ['pickup', 'drop-off']);
            $table->enum('status', ['pending', 'picked up', 'delivered', 'canceled'])->default('pending');
            $table->dateTime('actual_arrival_time')->nullable();
            $table->text('stop_notes')->nullable();
            $table->timestamps();

            $table->unique(['shipment_id', 'sequence']);
            $table->index(['shipment_id', 'sequence']);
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
