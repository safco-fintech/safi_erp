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
        Schema::table('inventory_movements', function (Blueprint $table) {
            // Add back the original columns that were used for full inventory tracking
            $table->decimal('unit_cost', 15, 2)->nullable()->after('unit_price');
            $table->decimal('total_cost', 15, 2)->nullable()->after('unit_cost');
            $table->decimal('balance_before', 15, 2)->nullable()->after('total_cost');
            $table->decimal('balance_after', 15, 2)->nullable()->after('balance_before');
            $table->string('reference')->nullable()->after('reference_number'); // Original reference field
            $table->text('notes')->nullable()->after('reason');
            $table->date('movement_date')->nullable()->after('notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropColumn([
                'unit_cost',
                'total_cost', 
                'balance_before',
                'balance_after',
                'reference',
                'notes',
                'movement_date'
            ]);
        });
    }
};
