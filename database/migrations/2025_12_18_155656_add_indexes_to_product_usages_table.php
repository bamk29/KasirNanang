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
        try {
            Schema::table('product_usages', function (Blueprint $table) {
                $table->index('product_id');
            });
        } catch (\Exception $e) {}

        try {
            Schema::table('product_usages', function (Blueprint $table) {
                $table->index('usage_count');
            });
        } catch (\Exception $e) {}
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_usages', function (Blueprint $table) {
            $table->dropIndex(['product_id']);
            $table->dropIndex(['usage_count']);
        });
    }
};
