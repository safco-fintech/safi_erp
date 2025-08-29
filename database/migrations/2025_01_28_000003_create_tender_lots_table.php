<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tender_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained()->onDelete('cascade');
            
            $table->string('lot_number');
            $table->string('title');
            $table->text('description')->nullable();
            
            // Lot Configuration
            $table->decimal('estimated_value', 15, 2)->nullable();
            $table->string('currency', 3)->default('TZS');
            $table->boolean('allow_partial_award')->default(false);
            $table->integer('max_awards')->default(1); // number of suppliers that can be awarded this lot
            
            // Constraints
            $table->json('inter_lot_constraints')->nullable(); // dependencies between lots
            $table->json('supplier_constraints')->nullable(); // supplier-specific rules
            
            // Status
            $table->enum('status', ['active', 'awarded', 'cancelled'])->default('active');
            $table->foreignId('awarded_supplier_id')->nullable()->constrained('suppliers')->onDelete('set null');
            $table->timestamp('awarded_at')->nullable();
            
            $table->timestamps();
            
            $table->unique(['tender_id', 'lot_number']);
            $table->index(['tender_id', 'status']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('tender_lots');
    }
}; 