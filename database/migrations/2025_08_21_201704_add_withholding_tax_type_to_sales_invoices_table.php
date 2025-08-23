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
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->enum('withholding_tax_type', ['percentage', 'fixed'])->default('percentage')->after('withholding_tax_rate');
            $table->dropColumn(['vat_rate', 'vat_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_invoices', function (Blueprint $table) {
            $table->dropColumn('withholding_tax_type');
            $table->decimal('vat_rate', 8, 2)->nullable()->after('payment_days');
            $table->enum('vat_type', ['inclusive', 'exclusive'])->nullable()->after('vat_rate');
        });
    }
};
