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
        Schema::table('items', function (Blueprint $table) {
            $table->string('item_code')->after('id')->nullable();
            $table->renameColumn('item_group_name', 'item_group');
        });

        // Update the status column to boolean disabled
        Schema::table('items', function (Blueprint $table) {
            $table->boolean('disabled')->default(false)->after('item_group');
        });

        // Migrate existing status values to disabled boolean
        \DB::table('items')->update([
            'disabled' => \DB::raw('CASE WHEN status IN ("inactive", "discontinued") THEN 1 ELSE 0 END')
        ]);

        // Drop the old status column
        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->string('status')->default('active')->after('item_group');
        });

        // Migrate disabled values back to status
        \DB::table('items')->update([
            'status' => \DB::raw('CASE WHEN disabled = 1 THEN "inactive" ELSE "active" END')
        ]);

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('disabled');
            $table->renameColumn('item_group', 'item_group_name');
            $table->dropColumn('item_code');
        });
    }
};
