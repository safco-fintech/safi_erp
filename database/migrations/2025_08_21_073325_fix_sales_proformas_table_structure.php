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
            // Add missing company_id field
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
            
            // Drop added column
            $table->dropColumn('company_id');
        });
    }
};
