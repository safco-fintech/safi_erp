<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Update the enum to include 'bank'
        DB::statement("ALTER TABLE pos_sales MODIFY COLUMN payment_method ENUM('cash', 'card', 'mobile_money', 'mixed', 'bank') DEFAULT 'cash'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove 'bank' from the enum
        DB::statement("ALTER TABLE pos_sales MODIFY COLUMN payment_method ENUM('cash', 'card', 'mobile_money', 'mixed') DEFAULT 'cash'");
    }
};
