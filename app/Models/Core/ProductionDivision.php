<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductionDivision extends Model
{
    protected $table = 'core.production_divisions';
    protected $guarded = ['*'];

    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class, 'production_division_id');
    }
}
