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
            $table->text('description');
            $table->decimal('quantity', 10, 2);
            $table->string('unit_of_measure', 50);
            $table->decimal('estimated_unit_price', 15, 2)->default(0);
            $table->decimal('estimated_total_price', 15, 2)->default(0);
            $table->text('specifications')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            
            $table->index(['request_for_quotation_id']);
            $table->index(['inventory_item_id']);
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
