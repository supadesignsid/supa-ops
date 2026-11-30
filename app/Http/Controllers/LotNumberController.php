<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBulkLotNumberRequest;
use App\Http\Requests\StoreLotNumberRequest;
use App\Models\Core\Customer;
use App\Models\Core\Product;
use App\Models\Core\ProductionDivision;
use App\Models\Core\Supplier;
use App\Models\Ops\LotNumber;
use App\Models\Ops\LotSupplier;
use App\Models\Sales\JobOrder;
use App\Services\CreateLotNumber;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LotNumberController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'division' => ['nullable', 'integer', Rule::exists(ProductionDivision::class, 'id')],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ]);

        $startDate = $filters['start_date'] ?? now()->startOfMonth()->toDateString();
        $endDate = $filters['end_date'] ?? now()->endOfMonth()->toDateString();
        $division = $filters['division'] ?? null;

        $lots = LotNumber::with(['division', 'suppliers', 'product', 'customer'])
            ->when($division, fn ($query) => $query->where('product_division_id', $division))
            ->where('created_at', '>=', $startDate)
            ->where('created_at', '<', Carbon::parse($endDate)->addDay()->toDateString())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (LotNumber $lot) => [
                'id' => $lot->id,
                'production_code' => $lot->production_code,
                'po_number' => $lot->po?->po_no,
                'material_lot_code' => $lot->material_lot_code,
                'production_date' => $lot->production_date?->toDateString(),
                'product_code' => $lot->product?->code,
                'division_id' => $lot->division?->id,
                'division_name' => $lot->division?->name,
                'suppliers' => $lot->suppliers->map(fn (Supplier $supplier) => $supplier->code.' · '.$supplier->name)->join(', '),
                'quantity' => $lot->quantity,
                'customer_name' => $lot->customer?->name,
                'edit_url' => route('lot-numbers.edit', $lot),
                'update_url' => route('lot-numbers.update', $lot),
                'delete_url' => route('lot-numbers.destroy', $lot),
            ]);

        return Inertia::render('LotNumbers', [
            'divisions' => ProductionDivision::orderBy('name')->get(['id', 'name']),
            'suppliers' => Supplier::orderBy('name')->get(['id', 'code', 'name', 'production_division_id']),
            'products' => Product::orderBy('code')->get(['id', 'code']),
            'jobOrders' => JobOrder::orderByDesc('id')->get(['id', 'po_no']),
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
            'lots' => $lots,
            'filters' => ['division' => $division, 'start_date' => $startDate, 'end_date' => $endDate],
            'today' => now()->toDateString(),
            'userName' => $request->user()?->name ?? 'User',
            'urls' => [
                'index' => route('lot-numbers.index'),
                'store' => route('lot-numbers.bulk-store'),
                'queue' => route('lot-numbers.queue-preview'),
            ],
        ]);
    }

    public function edit(LotNumber $lotNumber): JsonResponse
    {
        $lotNumber->load('suppliers');

        return response()->json([
            'id' => $lotNumber->id,
            'po_id' => $lotNumber->po_id,
            'product_id' => $lotNumber->product_id,
            'customer_id' => $lotNumber->customer_id,
            'product_division_id' => $lotNumber->product_division_id,
            'production_date' => $lotNumber->production_date?->toDateString(),
            'month_queue' => $lotNumber->month_queue,
            'material_lot' => $lotNumber->material_lot,
            'year_material' => $lotNumber->year_material,
            'quantity' => $lotNumber->quantity,
            'quantity_unit' => 'kg',
            'production_code' => $lotNumber->production_code,
            'po_number' => $lotNumber->po?->po_no,
            'material_lot_code' => $lotNumber->material_lot_code,
            'supplier_ids' => $lotNumber->suppliers->pluck('id')->values(),
        ]);
    }

    public function update(StoreLotNumberRequest $request, LotNumber $lotNumber, CreateLotNumber $creator): JsonResponse|RedirectResponse
    {
        $lot = $creator->handle($request->validated(), $lotNumber->created_by, $lotNumber);
        if ($request->header('X-Inertia')) {
            return redirect()->back()->with('success', 'Data lot berhasil diperbarui.');
        }

        return response()->json([
            'message' => 'Data lot berhasil diperbarui.',
            'lot' => [
                'id' => $lot->id,
                'production_code' => $lot->production_code,
                'material_lot_code' => $lot->material_lot_code,
            ],
        ]);
    }

    public function destroy(LotNumber $lotNumber): RedirectResponse
    {
        DB::transaction(function () use ($lotNumber) {
            $lockedLot = LotNumber::query()->lockForUpdate()->findOrFail($lotNumber->id);
            LotSupplier::query()->where('lot_number_id', $lockedLot->id)->delete();
            $lockedLot->delete();
        }, 3);

        return redirect()->back()->with('success', 'Lot berhasil dihapus.');
    }

    public function queuePreview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_division_id' => ['required', 'integer', Rule::exists(ProductionDivision::class, 'id')],
            'production_date' => ['required', 'date_format:Y-m-d'],
        ]);
        $date = CarbonImmutable::parse($data['production_date']);
        $numbers = LotNumber::query()
            ->where('product_division_id', $data['product_division_id'])
            ->where('year', $date->year)
            ->where('month', $date->month)
            ->orderBy('month_queue')
            ->pluck('month_queue')
            ->map(fn ($n) => (int) $n);

        return response()->json([
            'next' => ($numbers->max() ?? 0) + 1,
            'used' => $numbers->values(),
        ]);
    }

    public function store(StoreLotNumberRequest $request, CreateLotNumber $creator): JsonResponse|RedirectResponse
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
            ->with('success', 'Lot dibuat: '.$lot->production_code.' | Bahan baku: '.$lot->material_lot_code);
    }

    public function bulkStore(StoreBulkLotNumberRequest $request, CreateLotNumber $creator): RedirectResponse
    {
        $created = DB::transaction(function () use ($request, $creator) {
            $actorId = $request->user()?->getAuthIdentifier();
            $actor = $actorId === null ? null : (int) $actorId;
            $results = [];
            foreach ($request->validated('lots') as $index => $row) {
                try {
                    $results[] = $creator->handle($row, $actor);
                } catch (ValidationException $exception) {
                    $errors = collect($exception->errors())->mapWithKeys(fn (array $messages, string $field) => [
                        "lots.{$index}.{$field}" => array_map(fn (string $message) => 'Baris '.($index + 1).': '.$message, $messages),
                    ]);

                    throw ValidationException::withMessages($errors->all());
                }
            }

            return $results;
        }, 3);

        return redirect()->route('lot-numbers.index')
            ->with('success', count($created).' lot berhasil dibuat. Nomor: '.collect($created)->pluck('production_code')->join(', '));
    }
}
