<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use softDeletes;
    protected $table = 'core.customers';
    public $timestamps = false;
    protected $guarded = ['*'];
}
