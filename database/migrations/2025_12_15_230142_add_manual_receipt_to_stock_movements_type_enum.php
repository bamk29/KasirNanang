<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Alter the enum column to add 'manual_receipt'
        DB::statement("ALTER TABLE stock_movements MODIFY COLUMN type ENUM('sale', 'purchase', 'adjustment', 'return', 'item_add', 'item_remove', 'correction', 'stock_opname', 'manual_receipt')");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to previous enum values
        DB::statement("ALTER TABLE stock_movements MODIFY COLUMN type ENUM('sale', 'purchase', 'adjustment', 'return', 'item_add', 'item_remove', 'correction', 'stock_opname')");
    }
};
