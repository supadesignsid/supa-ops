<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductionDivision extends Model
{
    use SoftDeletes;
    protected $table = 'core.production_divisions';
    protected $guarded = ['*'];

    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class, 'production_division_id');
    }
}
