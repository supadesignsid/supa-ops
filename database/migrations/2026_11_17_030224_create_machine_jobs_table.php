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

        if (!Schema::hasTable('ops.machine_jobs')) {
            Schema::create('ops.machine_jobs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('job_order_id');
                $table->foreignId('machine_id');
                $table->created_at('time_stamp')->nullable();
                $table->updated_at('time_stamp')->nullable();
                $table->deleted_at('time_stamp')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ops.machine_jobs');
    }
};
