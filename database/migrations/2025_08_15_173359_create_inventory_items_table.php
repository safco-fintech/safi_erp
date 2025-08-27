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
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->foreignId('category_id')->constrained('inventory_categories')->onDelete('cascade');
            $table->bigInteger('location_id')->unsigned()->nullable();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->enum('item_type', ['product', 'service'])->default('product');
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('cost_price', 15, 2)->default(0.00);
            $table->string('unit_of_measure')->default('piece');
            $table->integer('minimum_stock')->default(0);
            $table->integer('current_stock')->default(0);
            $table->integer('reorder_level')->nullable();
            $table->decimal('average_cost', 15, 2)->default(0.00);
            $table->bigInteger('inventory_account_id')->unsigned()->nullable();
            $table->bigInteger('sales_account_id')->unsigned()->nullable();
            $table->bigInteger('cost_account_id')->unsigned()->nullable();
            $table->bigInteger('vat_account_id')->unsigned()->nullable();
            $table->bigInteger('withholding_tax_account_id')->unsigned()->nullable();
            $table->bigInteger('withholding_tax_expense_account_id')->unsigned()->nullable();
            $table->bigInteger('purchase_payable_account_id')->unsigned()->nullable();
            $table->bigInteger('discount_account_id')->unsigned()->nullable();
            $table->bigInteger('discount_income_account_id')->unsigned()->nullable();
            $table->boolean('is_withholding_receivable')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_service')->default(false);
            $table->string('sku')->nullable();
            $table->string('barcode')->nullable();
            
            $table->softDeletes();
            $table->timestamps();
            
            // Indexes
            $table->index(['branch_id', 'is_active']);
            $table->index('code');
            $table->index('sku');
            $table->index('barcode');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
