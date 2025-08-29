<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->text('location_address')->nullable();
            $table->string('location_type')->default('warehouse'); // warehouse, store, distribution_center, etc.
            $table->string('manager_name')->nullable();
            $table->string('manager_phone')->nullable();
            $table->string('manager_email')->nullable();
            $table->decimal('capacity', 15, 2)->nullable(); // storage capacity
            $table->string('capacity_unit')->default('sq_meters'); // sq_meters, cubic_meters, etc.
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false); // default warehouse for the branch
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');
            $table->timestamps();
            
            $table->index(['company_id', 'branch_id']);
            $table->index(['branch_id', 'is_default']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('warehouses');
    }
}; 