<?php

namespace App\Models\Ops;

use App\Models\Core\Customer;
use App\Models\Core\Product;
use App\Models\Core\ProductionDivision;
use App\Models\Core\Supplier;
use App\Models\Sales\JobOrder;
use App\Services\LotCodeFormatter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LotNumber extends Model
{
    use softDeletes;

    protected $table = 'ops.lot_numbers';

    protected $fillable = [
        'po_id', 'product_id', 'customer_id', 'product_division_id', 'created_by',
        'created_at', 'production_date', 'month_queue', 'month', 'year',
        'year_material', 'material_lot', 'production_code', 'quantity', 'time_stamp',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime', 'production_date' => 'date:Y-m-d',
            'time_stamp' => 'datetime', 'month_queue' => 'integer',
            'month' => 'integer', 'year' => 'integer', 'year_material' => 'integer',
            'quantity' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(ProductionDivision::class, 'product_division_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class, 'ops.lot_suppliers', 'lot_number_id', 'supplier_id')
            ->select(['core.suppliers.id', 'core.suppliers.code', 'core.suppliers.name', 'core.suppliers.production_division_id'])
            ->withPivot('id')->orderByPivot('id');
    }

    public function po(): BelongsTo
    {
        return $this->belongsTo(JobOrder::class, 'po_id');
    }

    public function getMaterialLotCodeAttribute(): string
    {
        return app(LotCodeFormatter::class)->materialLotCode(
            $this->material_lot, $this->suppliers->pluck('code')->all(),
            $this->month, $this->year_material
        );
    }
}
