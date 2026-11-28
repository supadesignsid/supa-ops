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

        if (!Schema::hasTable('ops.lot_suppliers')) {
            Schema::create('ops.lot_suppliers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('lot_number_id');
                $table->foreignId('supplier_id');
                $table->created_at('timestamp')->nullable();
                $table->updated_at('timestamp')->nullable();
                $table->deleted_at('timestamp')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ops.lot_suppliers');
    }
};
