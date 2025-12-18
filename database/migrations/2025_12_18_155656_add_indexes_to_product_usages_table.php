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
        Schema::table('product_usages', function (Blueprint $table) {
            // Get existing indexes
            $conn = Schema::getConnection();
            $dbSchema = $conn->getSchemaBuilder();
            // Direct SQL check for MySQL to be safe and robust
            $indexes = collect(\DB::select("SHOW INDEXES FROM product_usages"))->pluck('Key_name')->toArray();

            if (!in_array('product_usages_product_id_index', $indexes)) {
                 $table->index('product_id');
            }
            if (!in_array('product_usages_usage_count_index', $indexes)) {
                 $table->index('usage_count');
            }
        });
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
