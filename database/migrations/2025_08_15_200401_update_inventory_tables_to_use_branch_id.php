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
        // This migration is for updating existing inventory tables to use branch_id
        // Since we're creating fresh tables with branch_id, this migration can be empty
        // but we need to keep it for migration history consistency
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No down migration needed for this update
    }
};
