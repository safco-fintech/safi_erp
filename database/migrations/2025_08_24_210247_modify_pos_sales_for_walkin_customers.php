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
        Schema::table('pos_sales', function (Blueprint $table) {
            // Make customer_id nullable to allow walk-in customers
            $table->foreignId('customer_id')->nullable()->change();
            
            // Add customer_name field for walk-in customers
            $table->string('customer_name')->nullable()->after('customer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pos_sales', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable(false)->change();
            $table->dropColumn('customer_name');
        });
    }
};
