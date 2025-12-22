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
        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('awb', 10)->unique(); // Air Waybill - 10 character unique identifier
            $table->enum('status', ['Draft', 'In Progress', 'Completed', 'Cancelled'])->default('Draft');
            $table->date('shipping_date');
            $table->integer('total_items')->default(0); // Calculated from items
            $table->decimal('total_weight', 8, 3)->default(0); // Calculated from items
            $table->json('total_dimension')->nullable(); // Calculated from items
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            // Indexes
            $table->index('awb');
            $table->index('status');
            $table->index('shipping_date');
            $table->index('created_by');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('shipments');
    }
};
