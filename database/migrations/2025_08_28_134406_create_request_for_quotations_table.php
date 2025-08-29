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
        Schema::create('request_for_quotations', function (Blueprint $table) {
            $table->id();
            $table->string('rfq_number')->unique()->nullable();
            $table->foreignId('purchase_requisition_id')->constrained('purchase_requisitions')->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained('suppliers')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->decimal('total_estimated_value', 15, 2)->default(0);
            $table->string('currency', 3)->default('TZS');
            $table->enum('status', ['draft', 'sent', 'received', 'closed', 'cancelled'])->default('draft');
            $table->date('submission_deadline')->nullable();
            $table->date('valid_until')->nullable();
            $table->text('terms_conditions')->nullable();
            $table->text('special_instructions')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->timestamps();
            
            $table->index(['company_id', 'status']);
            $table->index(['purchase_requisition_id', 'status']);
            $table->index('rfq_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_for_quotations');
    }
};
