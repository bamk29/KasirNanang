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
        Schema::table('products', function (Blueprint $table) {
             // Index key length 50 is sufficient for searching abbreviations
             // Using DB::raw for custom index length if needed, or Schema if supported
            $table->index(['description'], 'products_description_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            try { $table->dropIndex('products_description_index'); } catch (\Exception $e) {}
        });
    }
};
