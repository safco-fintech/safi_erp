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
        DB::statement("ALTER TABLE sales_proforma_items MODIFY subtotal DECIMAL(15,2) NOT NULL DEFAULT 0");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to NOT NULL without explicit default (MySQL may still imply a default)
        DB::statement("ALTER TABLE sales_proforma_items MODIFY subtotal DECIMAL(15,2) NOT NULL");
    }
};
