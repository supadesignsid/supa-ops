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

        if (!Schema::hasTable('core.supplier_materials')) {
            Schema::create('core.supplier_materials', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('supplier_id');
                $table->foreignId('material_id');
                $table->timestamp('created_at')->nullable();
                $table->timestamp('updated_at')->nullable();
                $table->timestamp('deleted_at')->nullable();
            });
        }
    }


    public function down(): void
    {
        Schema::dropIfExists('core.supplier_materials');
    }
};
