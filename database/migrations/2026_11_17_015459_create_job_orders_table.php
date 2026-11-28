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

        if (!Schema::hasTable('ops.job_orders')) {
            Schema::create('ops.job_orders', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lot_number_id');
                $table->date('delivery_date');
                $table->decimal('quantity', 15, 2);
                $table->date('process_date')->nullable();
                $table->text('note')->nullable();
                $table->decimal('target', 15, 2)->nullable();
                $table->decimal('production_result', 15, 2)->nullable();
                $table->integer('specification_id')->nullable();
                $table->integer('composition_id')->nullable();
                $table->integer('composition_revision_id')->nullable();
                $table->integer('mesh')->nullable();
                $table->integer('sifter_mesh')->nullable();
                $table->integer('packaging_id')->nullable();
                $table->decimal('packaging_weight', 10, 2)->nullable();
                $table->integer('packaging_quantity')->nullable();
                $table->string('material_item_request')->nullable();
                $table->decimal('quantity_item_request', 12, 2)->nullable();
                $table->created_at('time_stamp')->nullable();
                $table->updated_at('time_stamp')->nullable();
                $table->deleted_at('time_stamp')->nullable();
            });
        }
    }

    
    public function down(): void
    {
        Schema::dropIfExists('ops.job_orders');
    }
};
