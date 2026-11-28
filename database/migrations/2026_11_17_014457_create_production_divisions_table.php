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

        if (!Schema::hasTable('core.production_divisions')) {
            Schema::create('core.production_divisions', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->created_at('timestamp')->nullable();
                $table->updated_at('timestamp')->nullable();
                $table->deleted_at('timestamp')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('core.production_divisions');
    }
};
