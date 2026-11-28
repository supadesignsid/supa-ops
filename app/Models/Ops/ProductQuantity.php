<?php

namespace App\Models\Ops;

use Illuminate\Database\Eloquent\Model;

class ProductQuantity extends Model
{
    protected $table = 'ops.product_quantity';
    protected $fillable = ['name', 'quantity'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:2'];
    }
}
