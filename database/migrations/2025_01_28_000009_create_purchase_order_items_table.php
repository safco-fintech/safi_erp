<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('purchase_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->onDelete('cascade');
            $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items')->onDelete('set null');
            
            // Item Information
            $table->string('item_name');
            $table->string('item_code')->nullable();
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('total_amount', 15, 2);
            $table->string('unit_of_measure')->nullable();
            $table->text('specifications')->nullable();
            $table->text('notes')->nullable();
            
            // Tracking
            $table->decimal('received_quantity', 10, 2)->default(0);
            $table->decimal('invoiced_quantity', 10, 2)->default(0);
            
            $table->timestamps();
            
            $table->index(['purchase_order_id', 'inventory_item_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_order_items');
    }
}; 