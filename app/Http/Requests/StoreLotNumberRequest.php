<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLotNumberRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'po_id' => ['required', 'integer', Rule::exists('sales.job_orders', 'id')],
            'product_id' => ['required', 'integer', Rule::exists('core.product', 'id')],
            'customer_id' => ['required', 'integer', Rule::exists('core.customers', 'id')],
            'product_division_id' => ['required', 'integer', Rule::exists('core.production_divisions', 'id')],
            'production_date' => ['required', 'date_format:Y-m-d'],
            'year_material' => ['required', 'integer', 'between:2000,2100'],
            'month_queue' => ['nullable', 'integer', 'between:1,2000'],
            'material_lot' => ['required', 'regex:/^\d+$/', 'max:20'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'quantity_unit' => ['required', Rule::in(['kg', 'g'])],
            'supplier_ids' => ['required', 'array', 'min:1', 'max:20'],
            'supplier_ids.*' => ['required', 'integer', 'distinct', Rule::exists('core.supplier', 'id')],
        ];
    }
}
