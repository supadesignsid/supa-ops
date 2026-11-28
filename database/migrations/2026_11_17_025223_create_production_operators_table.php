<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS ops');

        if (!Schema::hasTable('ops.production_operators')) {
            Schema::create('ops.production_operators', function (Blueprint $table): void {
                $table->id();
                $table->integer('job_order_id');
                $table->integer('employee_production_id');
                $table->created_at('time_stamp')->nullable();
                $table->updated_at('time_stamp')->nullable();
                $table->deleted_at('time_stamp')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ops.production_operators');
    }
};
