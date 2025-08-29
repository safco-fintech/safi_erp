<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number')->unique();
            
            // References
            $table->foreignId('purchase_requisition_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('tender_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('tender_bid_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('supplier_id')->constrained()->onDelete('cascade');
            
            // Basic Information
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('po_date');
            $table->date('expected_delivery_date')->nullable();
            $table->string('currency', 3)->default('TZS');
            
            // Financial Information
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            
            // Status & Approval
            $table->enum('status', [
                'draft', 'pending_approval', 'approved', 'sent_to_supplier',
                'acknowledged', 'partially_received', 'fully_received', 'cancelled', 'completed'
            ])->default('draft');
            
            $table->enum('approval_status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->integer('current_approval_level')->default(0);
            $table->json('approval_history')->nullable();
            
            // Terms & Conditions
            $table->string('payment_terms')->nullable();
            $table->string('delivery_terms')->nullable();
            $table->text('shipping_address')->nullable();
            $table->text('billing_address')->nullable();
            $table->text('notes')->nullable();
            $table->text('terms_conditions')->nullable();
            
            // Timestamps
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('sent_to_supplier_at')->nullable();
            $table->timestamp('acknowledgment_received_at')->nullable();
            $table->string('acknowledgment_reference')->nullable();
            
            // Company & Branch
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['company_id', 'branch_id']);
            $table->index(['status', 'po_date']);
            $table->index('po_number');
            $table->index('supplier_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_orders');
    }
}; 