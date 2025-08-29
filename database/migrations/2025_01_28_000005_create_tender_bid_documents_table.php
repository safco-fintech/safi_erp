<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('tender_bid_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tender_bid_id')->constrained()->onDelete('cascade');
            $table->foreignId('tender_criterion_id')->nullable()->constrained()->onDelete('cascade');
            
            // Document Information
            $table->string('document_type'); // 'registration', 'tax_clearance', 'technical_proposal', 'financial_proposal', etc.
            $table->string('document_name');
            $table->string('file_path');
            $table->string('file_name');
            $table->string('mime_type');
            $table->bigInteger('file_size');
            $table->string('file_hash')->nullable(); // for integrity verification
            
            // Validation & Compliance
            $table->boolean('is_mandatory')->default(false);
            $table->boolean('auto_validated')->default(false);
            $table->enum('validation_status', ['pending', 'valid', 'invalid', 'manual_review'])->default('pending');
            $table->text('validation_notes')->nullable();
            $table->json('validation_results')->nullable(); // detailed validation results
            
            // Document Metadata
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->json('metadata')->nullable(); // additional document-specific data
            
            // Envelope Assignment
            $table->enum('envelope_type', ['technical', 'financial', 'both'])->default('technical');
            $table->boolean('is_encrypted')->default(true);
            
            // Audit
            $table->foreignId('uploaded_by')->constrained('users')->onDelete('cascade');
            $table->timestamp('uploaded_at');
            $table->timestamp('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->onDelete('set null');
            
            $table->timestamps();
            
            $table->index(['tender_bid_id', 'document_type']);
            $table->index(['tender_bid_id', 'validation_status']);
            $table->index(['tender_bid_id', 'envelope_type']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('tender_bid_documents');
    }
}; 