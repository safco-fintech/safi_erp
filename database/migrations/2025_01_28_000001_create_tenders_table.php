<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tenders', function (Blueprint $table) {
            $table->id();
            $table->string('tender_number')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            
            // Tender Type & Method
            $table->enum('tender_type', ['goods', 'works', 'services', 'consultancy']);
            $table->enum('evaluation_method', ['meat', 'qcbs', 'lowest_price', 'lowest_evaluated_cost']);
            $table->enum('envelope_model', ['single', 'two_envelope', 'three_stage']);
            
            // Financial Settings
            $table->string('base_currency', 3)->default('TZS');
            $table->json('permitted_currencies')->nullable();
            $table->string('fx_source')->nullable(); // e.g., 'central_bank', 'commercial_bank'
            $table->enum('fx_date_type', ['bid_opening', 'evaluation', 'award'])->default('bid_opening');
            $table->boolean('tax_inclusive')->default(true);
            
            // Preference Rules
            $table->decimal('local_supplier_margin', 5, 2)->default(0); // percentage
            $table->decimal('sme_preference', 5, 2)->default(0); // percentage
            $table->decimal('domestic_preference', 5, 2)->default(0); // percentage
            
            // Timeline
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('close_at');
            $table->timestamp('technical_evaluation_start')->nullable();
            $table->timestamp('financial_opening')->nullable();
            $table->timestamp('award_date')->nullable();
            
            // Status & Governance
            $table->enum('status', [
                'draft', 'published', 'submission_closed', 
                'compliance_check', 'technical_evaluation', 
                'financial_evaluation', 'evaluation_complete',
                'awarded', 'cancelled', 'completed'
            ])->default('draft');
            
            $table->integer('min_evaluators')->default(3);
            $table->boolean('require_consensus')->default(true);
            $table->boolean('blind_evaluation')->default(true);
            
            // Lots & Partial Awards
            $table->boolean('enable_lots')->default(false);
            $table->boolean('allow_partial_awards')->default(false);
            $table->json('lot_constraints')->nullable();
            
            // Security & Audit
            $table->string('sealed_hash')->nullable();
            $table->json('opening_register')->nullable();
            $table->boolean('tamper_evident')->default(true);
            
            // Company & Branch
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('procurement_officer_id')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['company_id', 'branch_id']);
            $table->index(['status', 'close_at']);
            $table->index('tender_number');
        });
    }

    public function down()
    {
        Schema::dropIfExists('tenders');
    }
}; 