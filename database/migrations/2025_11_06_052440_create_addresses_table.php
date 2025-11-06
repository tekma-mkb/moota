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
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->integer('customer_id')->unsigned();//referer to customer ID
            $table->boolean('is_primary');
            $table->string('contact_name');
            $table->string('contact_phone');
            $table->string('title');
            $table->string('type');
            $table->text('detail');
            $table->string('district');
            $table->string('city');
            $table->string('province');
            $table->string('notes'); // notes for courier
            $table->json('coordinates');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
