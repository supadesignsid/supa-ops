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

        if (!Schema::hasTable('ops.composition_revisions')) {
            Schema::create('ops.composition_revisions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('job_order_id');
                $table->foreignId('product_id');
                $table->foreignId('material_id');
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
        Schema::dropIfExists('ops.composition_revisions');
    }
};
