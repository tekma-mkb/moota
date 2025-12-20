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
        Schema::table('delivery_notes', function (Blueprint $table) {
            // Make delivery_date nullable
            $table->date('delivery_date')->nullable()->change();

            // Add posting_date column
            $table->date('posting_date')->nullable()->after('status');

            // Update index to include posting_date
            $table->dropIndex(['status', 'delivery_date']);
            $table->index(['status', 'delivery_date', 'posting_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delivery_notes', function (Blueprint $table) {
            // Make delivery_date not nullable again
            $table->date('delivery_date')->nullable(false)->change();

            // Remove posting_date column
            $table->dropColumn('posting_date');

            // Restore original index
            $table->dropIndex(['status', 'delivery_date', 'posting_date']);
            $table->index(['status', 'delivery_date']);
        });
    }
};
