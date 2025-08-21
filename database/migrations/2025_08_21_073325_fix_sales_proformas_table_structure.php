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
        Schema::table('sales_proformas', function (Blueprint $table) {
            // Rename user_id to created_by
            $table->renameColumn('user_id', 'created_by');
            
            // Add missing fields
            $table->string('vat_type')->default('no_vat')->after('vat_rate');
            $table->decimal('tax_amount', 15, 2)->default(0)->after('vat_amount');
            $table->string('discount_type')->default('percentage')->after('discount_amount');
            $table->decimal('discount_rate', 5, 2)->default(0)->after('discount_type');
            $table->unsignedBigInteger('company_id')->after('branch_id');
            
            // Add foreign key for company_id
            $table->foreign('company_id')->references('id')->on('companies')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sales_proformas', function (Blueprint $table) {
            // Drop foreign key
            $table->dropForeign(['company_id']);
            
            // Drop added columns
            $table->dropColumn([
                'company_id',
                'discount_rate',
                'discount_type',
                'tax_amount',
                'vat_type'
            ]);
            
            // Rename created_by back to user_id
            $table->renameColumn('created_by', 'user_id');
        });
    }
};
