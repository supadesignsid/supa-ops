<?php

namespace App\Http\Requests;

use App\Models\Core\Customer;
use App\Models\Core\Product;
use App\Models\Core\ProductionDivision;
use App\Models\Core\Supplier;
use App\Models\Sales\JobOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBulkLotNumberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'lots' => ['required', 'array', 'min:1', 'max:50'],
            'lots.*.po_id' => ['required', 'integer', Rule::exists(JobOrder::class, 'id')],
            'lots.*.product_id' => ['required', 'integer', Rule::exists(Product::class, 'id')],
            'lots.*.customer_id' => ['required', 'integer', Rule::exists(Customer::class, 'id')],
            'lots.*.product_division_id' => ['required', 'integer', Rule::exists(ProductionDivision::class, 'id')],
            'lots.*.production_date' => ['required', 'date_format:Y-m-d'],
            'lots.*.year_material' => ['required', 'integer'],
            'lots.*.month_queue' => ['nullable', 'string', 'regex:/^\d+$/', 'max:10'],
            'lots.*.material_lot' => ['required', 'regex:/^\d+$/', 'max:50'],
            'lots.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lots.*.quantity_unit' => ['required', Rule::in(['kg', 'g'])],
            'lots.*.supplier_ids' => ['required', 'array', 'min:1', 'max:20'],
            'lots.*.supplier_ids.*' => ['required', 'integer', Rule::exists(Supplier::class, 'id')],
        ];
    }

    public function attributes(): array
    {
        return ['lots' => 'baris lot'];
    }
}
