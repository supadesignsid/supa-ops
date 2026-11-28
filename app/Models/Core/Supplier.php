<?php

namespace App\Models\Core;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Supplier extends Model
{
    protected $table = 'core.suppliers';
    public $timestamps = false;
    protected $guarded = ['*'];

    public function division(): BelongsTo
    {
        return $this->belongsTo(ProductionDivision::class, 'production_division_id');
    }

    public function materials(): BelongsToMany
    {
        return $this->belongsToMany(Material::class, 'core.supplier_materials', 'supplier_id', 'material_id');
    }
}
