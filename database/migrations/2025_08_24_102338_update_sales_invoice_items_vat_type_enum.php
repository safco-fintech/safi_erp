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
        Schema::table('sales_invoice_items', function (Blueprint $table) {
            // Drop the existing enum column
            $table->dropColumn('vat_type');
        });

        Schema::table('sales_invoice_items', function (Blueprint $table) {
            // Recreate the enum column with 'no_vat' option
            $table->enum('vat_type', ['inclusive', 'exclusive', 'no_vat'])->default('inclusive')->after('line_total');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_invoice_items', function (Blueprint $table) {
            // Drop the updated enum column
            $table->dropColumn('vat_type');
        });

        Schema::table('sales_invoice_items', function (Blueprint $table) {
            // Recreate the original enum column without 'no_vat'
            $table->enum('vat_type', ['inclusive', 'exclusive'])->default('inclusive')->after('line_total');
        });
    }
};
