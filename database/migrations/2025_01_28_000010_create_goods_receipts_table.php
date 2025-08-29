<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('goods_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_order_id')->constrained()->onDelete('cascade');
            $table->string('grn_number')->unique();
            
            // Receipt Information
            $table->date('receipt_date');
            $table->foreignId('received_by')->constrained('users')->onDelete('cascade');
            $table->decimal('total_quantity', 10, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            
            // Status
            $table->enum('status', ['draft', 'received', 'quality_checked', 'approved', 'rejected'])->default('draft');
            $table->enum('quality_check_status', ['pending', 'passed', 'failed', 'partial'])->default('pending');
            $table->foreignId('quality_check_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('quality_check_date')->nullable();
            
            // Warehouse
            $table->foreignId('warehouse_id')->nullable()->constrained()->onDelete('set null');
            
            // Company & Branch
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            
            $table->timestamps();
            
            $table->index(['company_id', 'branch_id']);
            $table->index(['status', 'receipt_date']);
            $table->index('grn_number');
            $table->index('purchase_order_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('goods_receipts');
    }
}; 