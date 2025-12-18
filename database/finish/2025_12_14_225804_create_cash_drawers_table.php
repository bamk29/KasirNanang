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
        if (!Schema::hasTable('cash_drawers')) {
            Schema::create('cash_drawers', function (Blueprint $table) {
                $table->id();
                $table->string('business_unit', 50); // 'nanang', 'giling', 'main'
                $table->string('opened_by_name')->nullable(); // Snapshot of user name
                $table->decimal('starting_cash', 15, 2);
                $table->decimal('final_balance', 15, 2)->nullable();
                $table->text('notes')->nullable();
                $table->enum('status', ['open', 'closed'])->default('open');
                $table->timestamp('opened_at')->useCurrent();
                $table->timestamp('closed_at')->nullable();
                $table->foreignId('closed_by')->nullable()->constrained('users');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_drawers');
    }
};
