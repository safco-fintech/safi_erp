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
        Schema::table('inventory_items', function (Blueprint $table) {
            // Add missing columns for inventory management (only if they don't exist)
            if (!Schema::hasColumn('inventory_items', 'has_opening_balance')) {
                $table->boolean('has_opening_balance')->default(false)->after('is_active');
            }
            if (!Schema::hasColumn('inventory_items', 'opening_balance_quantity')) {
                $table->decimal('opening_balance_quantity', 15, 2)->default(0)->after('has_opening_balance');
            }
            if (!Schema::hasColumn('inventory_items', 'opening_balance_value')) {
                $table->decimal('opening_balance_value', 15, 2)->default(0)->after('opening_balance_quantity');
            }
            if (!Schema::hasColumn('inventory_items', 'track_stock')) {
                $table->boolean('track_stock')->default(true)->after('opening_balance_value');
            }
            // current_stock already exists, so we don't add it
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn([
                'has_opening_balance',
                'opening_balance_quantity',
                'opening_balance_value',
                'track_stock',
                'current_stock'
            ]);
        });
    }
};
