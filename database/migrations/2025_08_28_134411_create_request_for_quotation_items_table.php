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
        Schema::create('request_for_quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_for_quotation_id')->constrained('request_for_quotations')->onDelete('cascade');
            $table->foreignId('inventory_item_id')->nullable()->constrained('inventory_items')->onDelete('set null');
            $table->string('item_name');
            $table->string('item_code')->nullable();
            $table->string('unit_of_measure')->nullable();
            $table->decimal('quantity', 10, 2);
            $table->decimal('estimated_unit_price', 15, 2)->nullable();
            $table->text('specifications')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index('request_for_quotation_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_for_quotation_items');
    }
};
