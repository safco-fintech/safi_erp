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
        if (!Schema::hasTable('inventory_items')) {
            Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('cascade');
            $table->foreignId('category_id')->nullable()->constrained('inventory_categories')->onDelete('cascade');
            $table->foreignId('location_id')->nullable()->constrained('inventory_locations')->onDelete('set null');
            $table->string('name'); // Required
            $table->string('code')->unique(); // Required (item_code)
            $table->text('description')->nullable();
            $table->string('unit_of_measure', 50)->nullable();
            $table->enum('item_type', ['product', 'service']); // Required (no default)
            $table->decimal('cost_price', 15, 2)->nullable();
            $table->decimal('selling_price', 15, 2); // Required
            $table->decimal('current_stock', 15, 2)->nullable();
            $table->integer('minimum_stock')->nullable();
            $table->integer('maximum_stock')->nullable();
            $table->integer('reorder_level')->nullable();
            $table->unsignedBigInteger('inventory_account_id')->nullable();
            $table->unsignedBigInteger('sales_account_id'); // Required
            $table->unsignedBigInteger('cost_account_id')->nullable();
            $table->boolean('is_active')->nullable();
            $table->boolean('track_stock')->nullable();
            
            $table->softDeletes();
            $table->timestamps();
            
            // Foreign key constraints for chart accounts
            $table->foreign('inventory_account_id')->references('id')->on('chart_accounts')->onDelete('set null');
            $table->foreign('sales_account_id')->references('id')->on('chart_accounts')->onDelete('cascade');
            $table->foreign('cost_account_id')->references('id')->on('chart_accounts')->onDelete('set null');
            
            // Indexes
            $table->index(['branch_id', 'is_active']);
            $table->index(['category_id', 'is_active']);
            $table->index(['location_id', 'is_active']);
            $table->index('code');
            $table->index(['current_stock', 'minimum_stock']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
