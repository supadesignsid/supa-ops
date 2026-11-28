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

        if (!Schema::hasTable('ops.lot_numbers')) {
            Schema::create('ops.lot_numbers', function (Blueprint $table): void {
                $table->id();
                $table->integer('po_id');
                $table->foreignId('product_id');
                $table->integer('customer_id');
                $table->foreignId('product_division_id');
                $table->foreignId('created_by');
                $table->timestamp('created_at')->useCurrent();
                $table->date('production_date');
                $table->string('month_queue', 10);
                $table->string('month', 10);
                $table->string('year', 10);
                $table->string('year_material', 10);
                $table->string('material_lot', 50);
                $table->string('production_code', 50);
                $table->decimal('quantity', 12, 2);
                $table->updated_at('time_stamp')->nullable();
                $table->deleted_at('time_stamp')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ops.lot_numbers');
    }
};
