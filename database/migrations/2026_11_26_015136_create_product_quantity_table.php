<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ops.product_quantity', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name', 100);
            $table->decimal('quantity', 12, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ops.product_quantity');
    }
};
