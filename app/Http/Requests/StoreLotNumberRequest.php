<?php

namespace App\Http\Requests;

use App\Models\Core\Customer;
use App\Models\Core\Product;
use App\Models\Core\ProductionDivision;
use App\Models\Core\Supplier;
use App\Models\Sales\JobOrder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLotNumberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'po_id' => ['required', 'integer', Rule::exists(JobOrder::class, 'id')],
            'product_id' => ['required', 'integer', Rule::exists(Product::class, 'id')],
            'customer_id' => ['required', 'integer', Rule::exists(Customer::class, 'id')],
            'product_division_id' => ['required', 'integer', Rule::exists(ProductionDivision::class, 'id')],
            'production_date' => ['required', 'date_format:Y-m-d'],
            'year_material' => ['required', 'integer', 'between:2000,2100'],
            'month_queue' => ['nullable', 'integer', 'between:1,2000'],
            'material_lot' => ['required', 'regex:/^\d+$/', 'max:20'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'quantity_unit' => ['required', Rule::in(['kg', 'g'])],
            'supplier_ids' => ['required', 'array', 'min:1', 'max:20'],
            'supplier_ids.*' => ['required', 'integer', 'distinct', Rule::exists(Supplier::class, 'id')],
        ];
    }
}
