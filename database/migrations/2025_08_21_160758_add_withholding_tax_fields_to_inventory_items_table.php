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
            $table->unsignedBigInteger('withholding_tax_expense_account_id')->nullable()->after('withholding_tax_account_id');
            $table->unsignedBigInteger('purchase_payable_account_id')->nullable()->after('withholding_tax_expense_account_id');
            $table->unsignedBigInteger('discount_income_account_id')->nullable()->after('purchase_payable_account_id');
            $table->boolean('is_withholding_receivable')->default(false)->after('discount_income_account_id');
            
            // Foreign key constraints
            $table->foreign('withholding_tax_expense_account_id')->references('id')->on('chart_accounts')->onDelete('set null');
            $table->foreign('purchase_payable_account_id')->references('id')->on('chart_accounts')->onDelete('set null');
            $table->foreign('discount_income_account_id')->references('id')->on('chart_accounts')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropForeign(['withholding_tax_expense_account_id']);
            $table->dropForeign(['purchase_payable_account_id']);
            $table->dropForeign(['discount_income_account_id']);
            $table->dropColumn(['withholding_tax_expense_account_id', 'purchase_payable_account_id', 'discount_income_account_id', 'is_withholding_receivable']);
        });
    }
};
