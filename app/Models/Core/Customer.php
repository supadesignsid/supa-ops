<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'core.customers';
    public $timestamps = false;
    protected $guarded = ['*'];
}
