<?php

namespace App\Models\Ops;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Core\Supplier;

class LotSupplier extends Model
{
    protected $table = 'ops.lot_suppliers';
    protected $fillable = ['lot_number_id', 'supplier_id', 'timestamp'];


    public function lotNumber(): BelongsTo
    {
        return $this->belongsTo(LotNumber::class, 'lot_number_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }
}
