<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBulkLotNumberRequest;
use App\Http\Requests\StoreLotNumberRequest;
use App\Models\Core\Customer;
use App\Models\Core\Product;
use App\Models\Core\ProductionDivision;
use App\Models\Core\Supplier;
use App\Models\Ops\LotNumber;
use App\Models\Sales\JobOrder;
use App\Services\CreateLotNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Validation\Rule;

class LotNumberController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'division' => [
                'nullable',
                'integer',
                Rule::exists(ProductionDivision::class, 'id')
            ],
            'start_date' => [
                'nullable',
                'date_format:Y-m-d'
            ],
            'end_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:start_date'
            ],
        ]);
        $start_date = $request->start_date ?? Carbon::now()->startOfMonth()->format('Y-m-d');
        $end_date = $request->end_date ?? Carbon::now()->endOfMonth()->format('Y-m-d');

        $divisions = ProductionDivision::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();
        $products = Product::orderBy('code')->get();
        $jobOrders = JobOrder::orderByDesc('id')->get();
        $customers = Customer::orderBy('name')->get();
        $lots = LotNumber::with(['division', 'suppliers', 'product', 'customer'])
            // ->where('product_division_id', $filters['division'])
            ->whereBetween('created_at', [$start_date, $end_date])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('ops.lot-numbers', compact('divisions', 'suppliers', 'products', 'jobOrders', 'customers', 'lots', 'start_date', 'end_date'));
    }

    public function edit(LotNumber $lotNumber)
    {
        $lotNumber->load('suppliers');

        return response()->json([
            'id' => $lotNumber->id,
            'po_id' => $lotNumber->po_id,
            'product_id' => $lotNumber->product_id,
            'customer_id' => $lotNumber->customer_id,
            'product_division_id' => $lotNumber->product_division_id,
            'production_date' => $lotNumber->production_date->format('Y-m-d'),
            'month_queue' => $lotNumber->month_queue,
            'material_lot' => $lotNumber->material_lot,
            'year_material' => $lotNumber->year_material,
            'quantity' => $lotNumber->quantity,
            'quantity_unit' => 'kg',
            'production_code' => $lotNumber->production_code,
            'material_lot_code' => $lotNumber->material_lot_code,
            'supplier_ids' => $lotNumber->suppliers->pluck('id')->values(),
        ]);
    }

    public function update(StoreLotNumberRequest $request, LotNumber $lotNumber, CreateLotNumber $creator) {
        $lot = $creator->handle($request->validated(), $lotNumber->created_by, $lotNumber);
        return response()->json([
            'message' => 'Data lot berhasil diperbarui.',
            'lot' => [
                'id' => $lot->id,
                'production_code' => $lot->production_code,
                'material_lot_code' => $lot->material_lot_code,
            ],
        ]);
    }

    public function show(LotNumber $lotNumber)
    {
        $lotNumber->load(['division', 'suppliers', 'product', 'customer']);
        return view('ops.lot-numbers', compact('lotNumber'));
    }

    public function queuePreview(Request $request)
    {
        $data = $request->validate([
            'product_division_id' => ['required', 'integer', Rule::exists(ProductionDivision::class, 'id')],
            'production_date' => ['required', 'date_format:Y-m-d'],
        ]);
        $date = \Carbon\CarbonImmutable::parse($data['production_date']);
        $numbers = LotNumber::query()
            ->where('product_division_id', $data['product_division_id'])
            ->where('year', $date->year)
            ->where('month', $date->month)
            ->orderBy('month_queue')
            ->pluck('month_queue')
            ->map(fn($n) => (int) $n);

        return response()->json([
            'next' => ($numbers->max() ?? 0) + 1,
            'used' => $numbers->values(),
        ]);
    }

    public function store(StoreLotNumberRequest $request, CreateLotNumber $creator)
    {
        $creatorId = $request->user()?->getAuthIdentifier();
        $lot = $creator->handle($request->validated(), $creatorId === null ? null : (int) $creatorId);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Lot berhasil disimpan.',
                'lot' => [
                    'id' => $lot->id,
                    'production_code' => $lot->production_code,
                    'material_lot_code' => $lot->material_lot_code,
                ],
            ], 201);
        }

        return redirect()->route('lot-numbers.index')
            ->with('success', 'Lot dibuat: ' . $lot->production_code . ' | Bahan baku: ' . $lot->material_lot_code);
    }

    public function bulkStore(StoreBulkLotNumberRequest $request, CreateLotNumber $creator)
    {
        $created = DB::transaction(function () use ($request, $creator) {
            $actorId = $request->user()?->getAuthIdentifier();
            $actor = $actorId === null ? null : (int) $actorId;
            $results = [];
            foreach ($request->validated('lots') as $row) {
                $results[] = $creator->handle($row, $actor);
            }
            return $results;
        }, 3);

        return redirect()->route('lot-numbers.index')
            ->with('success', count($created) . ' lot berhasil dibuat. Nomor: ' . collect($created)->pluck('production_code')->join(', '));
    }
}
