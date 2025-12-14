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
        Schema::create('product_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bundle_product_id')
                  ->constrained('products')
                  ->onDelete('cascade')
                  ->comment('The bundle/package product');
            $table->foreignId('component_product_id')
                  ->constrained('products')
                  ->onDelete('cascade')
                  ->comment('The component/ingredient product');
            $table->decimal('quantity', 10, 3)
                  ->default(1)
                  ->comment('Quantity of component needed for 1 unit of bundle');
            $table->timestamps();
            
            // Prevent duplicate components in same bundle
            $table->unique(['bundle_product_id', 'component_product_id'], 'unique_bundle_component');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_components');
    }
};
