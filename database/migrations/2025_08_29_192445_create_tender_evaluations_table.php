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
        Schema::create('tender_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained('request_for_quotations')->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained()->onDelete('cascade');
            $table->foreignId('quotation_id')->constrained('supplier_quotations')->onDelete('cascade');
            
            // Scoring breakdown
            $table->decimal('price_score', 5, 2)->default(0);
            $table->decimal('technical_score', 5, 2)->default(0);
            $table->decimal('experience_score', 5, 2)->default(0);
            $table->decimal('delivery_score', 5, 2)->default(0);
            $table->decimal('financial_score', 5, 2)->default(0);
            $table->decimal('total_score', 5, 2)->default(0);
            
            // Compliance checks
            $table->boolean('has_valid_licenses')->default(false);
            $table->boolean('has_tax_clearance')->default(false);
            $table->boolean('has_bid_security')->default(false);
            $table->boolean('is_compliant')->default(false);
            
            // Evaluation details
            $table->text('evaluation_notes')->nullable();
            $table->enum('status', ['pending', 'evaluated', 'recommended', 'awarded', 'rejected'])->default('pending');
            $table->integer('ranking')->nullable();
            
            // Evaluation committee
            $table->foreignId('evaluated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('evaluated_at')->nullable();
            $table->foreignId('recommended_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('recommended_at')->nullable();
            $table->foreignId('awarded_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('awarded_at')->nullable();
            
            $table->timestamps();
            
            $table->unique(['tender_id', 'supplier_id']);
            $table->index(['status']);
            $table->index(['ranking']);
            $table->index(['total_score']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tender_evaluations');
    }
};
