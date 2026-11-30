<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Product extends Model
{
    use softDeletes;
    protected $table = 'core.products';
    protected $guarded = ['*'];
}
