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
        if (Schema::hasColumn('financial_transactions', 'business_unit')) {
            Schema::table('financial_transactions', function (Blueprint $table) {
                // Drop index first if it exists, though dropColumn usually handles it.
                // $table->dropIndex(['business_unit', 'type', 'date']); 
                $table->dropColumn('business_unit');
            });
        }

        if (Schema::hasColumn('cash_drawers', 'business_unit')) {
            Schema::table('cash_drawers', function (Blueprint $table) {
                $table->dropColumn('business_unit');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasColumn('financial_transactions', 'business_unit')) {
            Schema::table('financial_transactions', function (Blueprint $table) {
                $table->string('business_unit')->nullable()->after('id');
            });
        }

        if (!Schema::hasColumn('cash_drawers', 'business_unit')) {
            Schema::table('cash_drawers', function (Blueprint $table) {
                $table->string('business_unit')->nullable()->after('id');
            });
        }
    }
};
