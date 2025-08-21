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
        Schema::table('sales_proforma_items', function (Blueprint $table) {
            // Add missing fields
            $table->string('item_code')->after('item_name');
            $table->string('vat_type')->default('no_vat')->after('vat_rate');
            $table->string('discount_type')->default('percentage')->after('discount_rate');
            
            // Rename total to line_total
            $table->renameColumn('total', 'line_total');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_proforma_items', function (Blueprint $table) {
            // Drop added columns
            $table->dropColumn(['item_code', 'vat_type', 'discount_type']);
            
            // Rename line_total back to total
            $table->renameColumn('line_total', 'total');
        });
    }
};
