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
        Schema::table('pos_sales', function (Blueprint $table) {
            if (!Schema::hasColumn('pos_sales', 'withholding_tax_amount')) {
                $table->decimal('withholding_tax_amount', 15, 2)->default(0)->after('vat_type');
            }
            if (!Schema::hasColumn('pos_sales', 'withholding_tax_rate')) {
                $table->decimal('withholding_tax_rate', 5, 2)->default(0)->after('withholding_tax_amount');
            }
            if (!Schema::hasColumn('pos_sales', 'withholding_tax_type')) {
                $table->enum('withholding_tax_type', ['percentage', 'fixed'])->default('percentage')->after('withholding_tax_rate');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pos_sales', function (Blueprint $table) {
            $table->dropColumn(['withholding_tax_amount', 'withholding_tax_rate', 'withholding_tax_type']);
        });
    }
};
