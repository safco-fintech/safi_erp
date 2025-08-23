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
            $table->boolean('has_opening_balance')->default(false)->after('track_stock');
            $table->decimal('opening_balance_quantity', 15, 2)->default(0)->after('has_opening_balance');
            $table->decimal('opening_balance_value', 15, 2)->default(0)->after('opening_balance_quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn(['has_opening_balance', 'opening_balance_quantity', 'opening_balance_value']);
        });
    }
};
