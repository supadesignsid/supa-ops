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

        if (!Schema::hasTable('core.suppliers')) {
            Schema::create('core.suppliers', function (Blueprint $table): void {
                $table->id();
                $table->string('code');
                $table->string('name');
                $table->foreignId('production_division_id');
                $table->created_at('timestamp')->nullable();
                $table->updated_at('timestamp')->nullable();
                $table->deleted_at('timestamp')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('core.suppliers');
    }
};
