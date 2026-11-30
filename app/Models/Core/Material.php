<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Material extends Model
{
    use softDeletes;
    protected $table = 'core.materials';
    protected $guarded = ['*'];
}