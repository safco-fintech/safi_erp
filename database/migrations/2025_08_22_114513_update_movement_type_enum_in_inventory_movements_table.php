<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, change the column to VARCHAR to allow any value temporarily
        DB::statement("ALTER TABLE inventory_movements MODIFY COLUMN movement_type VARCHAR(50) NOT NULL");
        
        // Update any existing data to use the new enum values
        DB::statement("UPDATE inventory_movements SET movement_type = 'adjustment_in' WHERE movement_type = 'in'");
        DB::statement("UPDATE inventory_movements SET movement_type = 'adjustment_out' WHERE movement_type = 'out'");
        DB::statement("UPDATE inventory_movements SET movement_type = 'adjustment_in' WHERE movement_type = 'adjustment'");
        
        // Now set the new enum constraint
        DB::statement("ALTER TABLE inventory_movements MODIFY COLUMN movement_type ENUM('inventory_in', 'transfer_in', 'transfer_out', 'sold', 'purchased', 'adjustment_in', 'adjustment_out') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to old enum values
        DB::statement("UPDATE inventory_movements SET movement_type = 'in' WHERE movement_type IN ('inventory_in', 'transfer_in', 'purchased')");
        DB::statement("UPDATE inventory_movements SET movement_type = 'out' WHERE movement_type IN ('transfer_out', 'sold')");
        DB::statement("UPDATE inventory_movements SET movement_type = 'adjustment' WHERE movement_type IN ('adjustment_in', 'adjustment_out')");
        
        // Restore the old enum
        DB::statement("ALTER TABLE inventory_movements MODIFY COLUMN movement_type ENUM('in', 'out', 'adjustment') NOT NULL");
    }
};
