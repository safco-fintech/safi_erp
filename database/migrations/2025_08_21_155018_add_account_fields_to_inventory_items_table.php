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
            $table->unsignedBigInteger('vat_account_id')->nullable()->after('cost_account_id');
            $table->unsignedBigInteger('withholding_tax_account_id')->nullable()->after('vat_account_id');
            $table->unsignedBigInteger('discount_account_id')->nullable()->after('withholding_tax_account_id');
            
            // Foreign key constraints
            $table->foreign('vat_account_id')->references('id')->on('chart_accounts')->onDelete('set null');
            $table->foreign('withholding_tax_account_id')->references('id')->on('chart_accounts')->onDelete('set null');
            $table->foreign('discount_account_id')->references('id')->on('chart_accounts')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropForeign(['vat_account_id']);
            $table->dropForeign(['withholding_tax_account_id']);
            $table->dropForeign(['discount_account_id']);
            $table->dropColumn(['vat_account_id', 'withholding_tax_account_id', 'discount_account_id']);
        });
    }
};
