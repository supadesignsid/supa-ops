<?php

namespace App\Services;

use App\Models\Core\Product;
use App\Models\Core\Supplier;
use App\Models\Ops\LotNumber;
use App\Models\Ops\LotSupplier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateLotNumber
{
    public function __construct(
        private readonly LotCodeFormatter $formatter,
        private readonly LotQuantityConverter $quantityConverter,
    ) {}

    public function handle(
        array $input,
        ?int $creatorId,
        ?LotNumber $existingLot = null
    ): LotNumber {

        return DB::transaction(function () use (
            $input,
            $creatorId,
            $existingLot
        ) {

            if ($existingLot !== null) {
                $existingLot = LotNumber::query()
                    ->lockForUpdate()
                    ->findOrFail($existingLot->id);
            }

            $productionDate = CarbonImmutable::parse(
                $input['production_date']
            );

            $quantity = $this->quantityConverter->toKilograms(
                $input['quantity'],
                $input['quantity_unit']
            );

            $year = (int) $productionDate->year;
            $month = (int) $productionDate->month;
            $divisionId = (int) $input['product_division_id'];

            $supplierIds = array_map(
                'intval',
                $input['supplier_ids']
            );

            if (count($supplierIds) !== count(array_unique($supplierIds))) {
                throw ValidationException::withMessages([
                    'supplier_ids' => 'Supplier tidak boleh duplikat.'
                ]);
            }

            $suppliersById = Supplier::query()
                ->whereIn('id', $supplierIds)
                ->get()
                ->keyBy('id');

            $suppliers = collect($supplierIds)
                ->map(fn ($id) => $suppliersById->get($id));

            if (
                $suppliers->contains(null) ||
                $suppliers->contains(
                    fn ($supplier) =>
                        (int) $supplier->production_division_id
                        !== $divisionId
                )
            ) {
                throw ValidationException::withMessages([
                    'supplier_ids' =>
                        'Supplier tidak ditemukan atau tidak sesuai divisi.'
                ]);
            }

            $supplierCodes = $suppliers->pluck('code')->all();

            $productCode = Product::query()
                ->whereKey($input['product_id'])
                ->value('code');

            if (!is_string($productCode) || trim($productCode) === '') {
                throw ValidationException::withMessages([
                    'product_id' => 'Product code tidak ditemukan.'
                ]);
            }

            $locks = [
                "lot:{$divisionId}:{$year}:{$month}"
            ];

            if ($existingLot !== null) {
                $locks[] = sprintf(
                    'lot:%s:%s:%s',
                    $existingLot->product_division_id,
                    $existingLot->year,
                    $existingLot->month
                );
            }

            $locks = array_unique($locks);
            sort($locks, SORT_STRING);

            foreach ($locks as $lock) {
                DB::select(
                    'SELECT pg_advisory_xact_lock(hashtextextended(?, 0))',
                    [$lock]
                );
            }

            $scope = LotNumber::query()
                ->where('product_division_id', $divisionId)
                ->where('year', $year)
                ->where('month', $month);

            $nextQueue = ((int) (clone $scope)
                ->max('month_queue')) + 1;

            $sameScope = $existingLot !== null
                && (int) $existingLot->product_division_id === $divisionId
                && (int) $existingLot->year === $year
                && (int) $existingLot->month === $month;

            $queue = isset($input['month_queue'])
                ? (int) $input['month_queue']
                : ($sameScope
                    ? (int) $existingLot->month_queue
                    : $nextQueue);

            if ($queue < 1 || $queue > 999) {
                throw ValidationException::withMessages([
                    'month_queue' =>
                        'Nomor antrean harus antara 1–999.'
                ]);
            }

            $duplicateQuery = (clone $scope)
                ->where('month_queue', $queue);

            if ($existingLot !== null) {
                $duplicateQuery->where(
                    'id',
                    '!=',
                    $existingLot->id
                );
            }

            if ($duplicateQuery->exists()) {
                throw ValidationException::withMessages([
                    'month_queue' =>
                        "Nomor antrean {$queue} sudah digunakan."
                ]);
            }

            $productionCode = $this->formatter->productionCode(
                $productCode,
                $queue,
                $supplierCodes,
                $month,
                $year
            );

            $now = now();

            $attributes = [
                'po_id' => $input['po_id'],
                'product_id' => $input['product_id'],
                'customer_id' => $input['customer_id'],
                'product_division_id' => $divisionId,

                'production_date' => $productionDate->toDateString(),
                'month_queue' => $queue,
                'month' => $month,
                'year' => $year,

                'year_material' => (int) $input['year_material'],

                'material_lot' => str_pad(
                    trim((string) $input['material_lot']),
                    3,
                    '0',
                    STR_PAD_LEFT
                ),

                'production_code' => $productionCode,
                'quantity' => $quantity,
                'updated_at' => $now,
            ];

            if ($existingLot !== null) {

                $existingLot->fill($attributes);
                $existingLot->save();

                $lot = $existingLot;

                LotSupplier::query()
                    ->where('lot_number_id', $lot->id)
                    ->delete();

            } else {

                $lot = LotNumber::query()->create(
                    array_merge($attributes, [
                        'created_by' => $creatorId,
                        'created_at' => $now,
                    ])
                );
            }

            foreach ($supplierIds as $id) {

                LotSupplier::query()->create([
                    'lot_number_id' => $lot->id,
                    'supplier_id' => $id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return $lot->refresh()->load([
                'suppliers',
                'division',
                'product',
                'customer'
            ]);

        }, 3);
    }
}