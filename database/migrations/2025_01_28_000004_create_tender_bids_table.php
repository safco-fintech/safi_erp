<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tender_bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_id')->constrained()->onDelete('cascade');
            $table->foreignId('supplier_id')->constrained()->onDelete('cascade');
            $table->foreignId('tender_lot_id')->nullable()->constrained()->onDelete('cascade');
            
            // Bid Identification
            $table->string('bid_number')->unique();
            $table->string('submission_hash')->unique(); // cryptographic hash of submission
            $table->string('receipt_hash')->nullable(); // receipt hash for supplier verification
            
            // Submission Details
            $table->timestamp('submitted_at');
            $table->timestamp('last_modified_at')->nullable();
            $table->enum('submission_type', ['initial', 'amendment', 'withdrawal'])->default('initial');
            $table->foreignId('amended_bid_id')->nullable()->constrained('tender_bids')->onDelete('set null');
            
            // Envelope Status
            $table->enum('technical_envelope_status', ['sealed', 'opened', 'evaluated'])->default('sealed');
            $table->enum('financial_envelope_status', ['sealed', 'opened', 'evaluated'])->default('sealed');
            $table->timestamp('technical_opened_at')->nullable();
            $table->timestamp('financial_opened_at')->nullable();
            
            // Compliance & Eligibility
            $table->enum('compliance_status', ['pending', 'compliant', 'non_compliant', 'disqualified'])->default('pending');
            $table->text('compliance_notes')->nullable();
            $table->boolean('passed_compliance_gate')->default(false);
            
            // Evaluation Status
            $table->enum('technical_status', ['pending', 'evaluated', 'passed', 'failed'])->default('pending');
            $table->enum('financial_status', ['pending', 'evaluated', 'passed', 'failed'])->default('pending');
            $table->enum('overall_status', ['pending', 'evaluated', 'awarded', 'rejected'])->default('pending');
            
            // Scores
            $table->decimal('technical_score', 5, 2)->nullable();
            $table->decimal('financial_score', 5, 2)->nullable();
            $table->decimal('total_score', 5, 2)->nullable();
            $table->integer('rank')->nullable();
            
            // Financial Details
            $table->decimal('bid_amount', 15, 2)->nullable();
            $table->string('bid_currency', 3)->nullable();
            $table->decimal('evaluated_cost', 15, 2)->nullable(); // after adjustments
            $table->decimal('fx_rate', 10, 4)->nullable();
            $table->json('price_breakdown')->nullable();
            $table->json('adjustments')->nullable(); // TCO, delivery penalties, etc.
            
            // Security & Audit
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('audit_trail')->nullable();
            
            // Withdrawal
            $table->boolean('is_withdrawn')->default(false);
            $table->timestamp('withdrawn_at')->nullable();
            $table->text('withdrawal_reason')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['tender_id', 'supplier_id']);
            $table->index(['tender_id', 'compliance_status']);
            $table->index(['tender_id', 'overall_status']);
            $table->index('submission_hash');
            $table->index('bid_number');
        });
    }

    public function down()
    {
        Schema::dropIfExists('tender_bids');
    }
}; 