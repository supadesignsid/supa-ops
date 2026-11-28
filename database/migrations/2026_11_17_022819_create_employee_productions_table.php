<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS core');

        if (!Schema::hasTable('core.employee_productions')) {
            Schema::create('core.employee_productions', function (Blueprint $table): void {
                $table->id();
                $table->integer('job_order_id');
                $table->integer('employee_production_id');
                $table->created_at('time_stamp')->nullable();
                $table->updated_at('time_stamp')->nullable();
                $table->deleted_at('time_stamp')->nullable();
            });
        }
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('core.employee_productions');
    }
};
