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
        Schema::create('supplier_quotations', function (Blueprint $table) {
            $table->id();
            $table->string('quotation_number')->unique()->nullable();
            $table->foreignId('request_for_quotation_id')->constrained('request_for_quotations')->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained('suppliers')->onDelete('cascade');
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->string('currency', 3)->default('TZS');
            $table->enum('status', ['draft', 'submitted', 'accepted', 'rejected', 'expired'])->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->date('valid_until')->nullable();
            $table->text('delivery_terms')->nullable();
            $table->text('payment_terms')->nullable();
            $table->string('delivery_time')->nullable();
            $table->text('warranty_terms')->nullable();
            $table->text('technical_specifications')->nullable();
            $table->text('additional_notes')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->timestamps();
            
            $table->index(['company_id', 'status']);
            $table->index(['request_for_quotation_id', 'status']);
            $table->index('quotation_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplier_quotations');
    }
};
