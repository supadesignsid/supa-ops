<?php

use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();

    foreach (['core', 'ops', 'sales'] as $schema) {
        DB::statement("ATTACH DATABASE ':memory:' AS {$schema}");
    }

    DB::statement('CREATE TABLE core.production_divisions (id INTEGER PRIMARY KEY, name TEXT)');
    DB::statement('CREATE TABLE core.suppliers (id INTEGER PRIMARY KEY, code TEXT, name TEXT, production_division_id INTEGER)');
    DB::statement('CREATE TABLE core.products (id INTEGER PRIMARY KEY, code TEXT)');
    DB::statement('CREATE TABLE core.customers (id INTEGER PRIMARY KEY, name TEXT)');
    DB::statement('CREATE TABLE sales.job_orders (id INTEGER PRIMARY KEY, po_no TEXT)');
    DB::statement('CREATE TABLE ops.lot_numbers (
        id INTEGER PRIMARY KEY, po_id INTEGER, product_id INTEGER, customer_id INTEGER,
        product_division_id INTEGER, created_at TEXT, production_date TEXT, month_queue INTEGER,
        month INTEGER, year INTEGER, year_material INTEGER, material_lot TEXT, production_code TEXT, quantity DECIMAL
    )');
    DB::statement('CREATE TABLE ops.lot_suppliers (id INTEGER PRIMARY KEY, lot_number_id INTEGER, supplier_id INTEGER)');

    DB::table('core.production_divisions')->insert([
        ['id' => 1, 'name' => 'Mente'],
        ['id' => 2, 'name' => 'Rempah'],
    ]);
    DB::table('core.suppliers')->insert(['id' => 8, 'code' => 'SUP', 'name' => 'Supplier', 'production_division_id' => 1]);
    DB::table('core.products')->insert(['id' => 3, 'code' => 'ME']);
    DB::table('core.customers')->insert(['id' => 4, 'name' => 'Customer']);
    DB::table('sales.job_orders')->insert(['id' => 5, 'po_no' => 'PO-005']);

    foreach ([
        [1, 1, '2026-11-28 23:59:59', 'ME/001/SUP/11/26'],
        [2, 2, '2026-11-28 12:00:00', 'ME/002/SUP/11/26'],
        [3, 1, '2026-11-29 00:00:00', 'ME/003/SUP/11/26'],
    ] as [$id, $division, $createdAt, $productionCode]) {
        DB::table('ops.lot_numbers')->insert([
            'id' => $id,
            'po_id' => 5,
            'product_id' => 3,
            'customer_id' => 4,
            'product_division_id' => $division,
            'created_at' => $createdAt,
            'production_date' => '2026-11-28',
            'month_queue' => $id,
            'month' => 11,
            'year' => 2026,
            'year_material' => 2026,
            'material_lot' => '1',
            'production_code' => $productionCode,
            'quantity' => 1,
        ]);
        DB::table('ops.lot_suppliers')->insert(['lot_number_id' => $id, 'supplier_id' => 8]);
    }
});

test('the Inertia lot history filters by division and includes the entire end date', function () {
    $this->get(route('lot-numbers.index', [
        'division' => 1,
        'start_date' => '2026-11-28',
        'end_date' => '2026-11-28',
    ]))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('LotNumbers', false)
        ->where('filters.division', '1')
        ->has('lots.data', 1)
        ->where('lots.data.0.id', 1)
        ->where('lots.data.0.material_lot_code', '001/SUP/11/26'));
});

test('the edit endpoint returns the values needed to populate the React form', function () {
    $this->getJson(route('lot-numbers.edit', 1))
        ->assertOk()
        ->assertJsonPath('production_date', '2026-11-28')
        ->assertJsonPath('supplier_ids', [8]);
});

test('the delete endpoint removes both the lot and its supplier links', function () {
    $index = route('lot-numbers.index');

    $this->from($index)->delete(route('lot-numbers.destroy', 1))
        ->assertRedirect($index)
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('ops.lot_numbers', ['id' => 1]);
    $this->assertDatabaseMissing('ops.lot_suppliers', ['lot_number_id' => 1]);
    $this->assertDatabaseHas('ops.lot_numbers', ['id' => 2]);
});
