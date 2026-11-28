<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE UNIQUE INDEX lot_numbers_division_year_month_queue_unique ON ops.lot_numbers (product_division_id, year, month, month_queue)');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS ops.lot_numbers_division_year_month_queue_unique');
    }
};
