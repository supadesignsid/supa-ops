<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $table = 'core.materials';
    protected $guarded = ['*'];
}