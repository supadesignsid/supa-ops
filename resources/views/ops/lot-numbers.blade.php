@extends('layouts.supa')

@section('title', 'Lot Number Generator Mente')
@section('page-title', 'Lot Number Generator')
@section('breadcrumb', 'Operations / Lot Number Generator')

@section('content')
<div class="heading sheet-heading" style="justify-content: space-between; align-items: center; gap: 16px; margin-top: 0; margin-bottom: 16px;">
  <div>
    <div class="eyebrow">PRODUCTION MANAGEMENT</div>
    <h1>Lot Number Generator</h1>
    <p class="sub">Input beberapa lot sekaligus seperti spreadsheet. Geser tabel ke kanan untuk melihat seluruh kolom.</p>
  </div>
</div>
@if(session('success'))<div class="alert success">{{ session('success') }}</div>@endif
@if($errors->any())
<div class="alert error"><strong>Data belum dapat disimpan:</strong>
  <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif
<section class="card sheet-card" id="lotSpreadsheet"
  data-supplier-options="{{ base64_encode($suppliers->map(fn($s) => ['id' => $s->id, 'code' => $s->code, 'name' => $s->name, 'division_id' => $s->production_division_id])->values()->toJson()) }}"
  data-product-options="{{ base64_encode($products->map(fn($p) => ['id' => $p->id, 'code' => $p->code])->values()->toJson()) }}"
  data-po-options="{{ base64_encode($jobOrders->map(fn($po) => ['id' => $po->id, 'po_no' => $po->po_no])->values()->toJson()) }}"
  data-customer-options="{{ base64_encode($customers->map(fn($c) => ['id' => $c->id, 'name' => $c->name])->values()->toJson()) }}"
  data-division-options="{{ base64_encode($divisions->map(fn($d) => ['id' => $d->id, 'name' => $d->name])->values()->toJson()) }}"
  data-initial-rows="{{ base64_encode(json_encode(old('lots', []))) }}"
  data-today="{{ now()->toDateString() }}" data-year="{{ now()->year }}"
  data-queue-url="{{ route('lot-numbers.queue-preview') }}">
  <div class="sheet-toolbar" style="padding: 10px 16px; display: flex; justify-content: space-between; align-items: center;">
    <div>
      <h2>Input Lot Produksi</h2>
      <p class="sub">Satu baris = satu lot. Maksimal 50 baris per penyimpanan.</p>
    </div>
    <div class="sheet-toolbar-actions">
      <span class="sheet-count" id="sheetRowCount">1 baris</span>
      <button type="button" class="button secondary" id="addLotRow">+ Tambah Baris</button>
      <button type="submit" form="bulkLotForm" class="button primary" id="saveLotRows">Simpan Semua Baris</button>
    </div>
  </div>
  <form action="{{ route('lot-numbers.bulk-store') }}" method="POST" id="bulkLotForm">@csrf
    <div class="sheet-scroll" tabindex="0" aria-label="Tabel input lot, dapat digeser horizontal">
      <table class="sheet-table" id="lotInputTable">
        <thead>
          <tr class="sheet-groups">
            <th colspan="2">Input</th>
            <th colspan="4">Produksi</th>
            <th colspan="1">Supplier Dinamis</th>
            <th colspan="2">Bahan Baku</th>
            <th colspan="2">Kode Hasil</th>
            <th colspan="2">Order</th>
            <th rowspan="2">Aksi</th>
          </tr>
          <tr>
            <th class="sheet-sticky">No.</th>
            <th>PO No.</th>
            <th>Tanggal Produksi</th>
            <th>Divisi</th>
            <th>Kode Produk</th>
            <th>Antrean (editable)</th>
            <th>Supplier (Tambah / Hapus)</th>
            <th>Lot Manual</th>
            <th>Tahun Bahan</th>
            <th>Lot Bahan Baku</th>
            <th>Kode Produksi</th>
            <th>Jumlah (kg/g)</th>
            <th>Customer</th>
          </tr>
        </thead>
        <tbody id="lotInputRows"></tbody>
      </table>
    </div>
  </form>
  <div class="sheet-footnote">*Jumlah diinput manual, default kg atau pilih g; sistem mengonversi ke kg dan menyimpan maksimal dua angka desimal. Nomor antrean otomatis menampilkan angka berikutnya, dapat diubah jika belum digunakan. Validasi final dilakukan kembali ketika Simpan. Tombol + Supplier menambah dropdown pada baris yang sama (maksimal 20). Tiga atau lebih supplier menghasilkan <strong>MIX</strong>. Pilihan supplier harus sesuai divisi produksi. Bulan bahan baku mengikuti bulan produksi berdasarkan skema saat ini.</div>
</section>
<section id="history" class="card table-card">
  <div class="table-top lot-history-toolbar">
    <div>
      <h2>Data Lot</h2>
      <p class="sub">
        Total {{ $lots->total() }} data lot produksi
      </p>
    </div>

    <form action="{{ route('lot-numbers.index') }}#history" method="GET" class="lot-filter-form">
      <div class="lot-filter-field">
        <label>Divisi</label>
        <select name="division">
          <option value="">Semua Divisi</option>
          @foreach($divisions as $division)
          <option value="{{ $division->id }}"
            @selected(request('division')==$division->id)>
            {{ $division->name }}
          </option>
          @endforeach
        </select>
      </div>
      <div class="lot-filter-field">
        <label>Dari Tanggal</label>
        <input type="date" name="start_date" value="{{ $start_date }}">
      </div>
      <div class="lot-filter-field">
        <label>Sampai Tanggal</label>
        <input type="date" name="end_date" value="{{ $end_date }}">
      </div>
      <button type="submit" class="button primary"><i data-lucide="filter"></i> Filter</button>
      <a href="{{ route('lot-numbers.index') }}#history" class="button secondary"><i data-lucide="rotate-ccw"></i>Reset</a>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kode Produksi</th>
          <th>Kode Lot Bahan Baku</th>
          <th>Kode Product</th>
          <th>Tanggal Produksi</th>
          <th>Divisi</th>
          <th>Suppliers</th>
          <th>Qty</th>
          <th>Customer</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        @forelse($lots as $lot)
        <tr>
          <td><strong>{{ $lot->production_code }}</strong><br></td>
          <td>{{ $lot->material_lot_code }}</td>
          <td>{{ $lot->product?->code ?? '—' }}</td>
          <td>{{ $lot->production_date?->format('d M Y') }}</td>
          @php
          $divisionIcons = [
          1 => 'leaf',
          2 => 'package',
          3 => 'wheat',
          4 => 'factory',
          5 => 'flame',
          6 => 'layers',
          ];

          $divisionId = $lot->division?->id ?? 0;
          @endphp
          <td>
            <span class="pill pill-division-{{ $divisionId }}">
              <i data-lucide="{{ $divisionIcons[$divisionId] ?? 'circle-help' }}"></i>
              {{ $lot->division?->name ?? '—' }}
            </span>
          </td>
          <td>{{ $lot->suppliers->map(fn($s) => $s->code . ' · ' . $s->name)->join(', ') ?: '—' }}</td>
          <td>{{ number_format((float) $lot->quantity, 2) }} kg</td>
          <td>{{ $lot->customer?->name ?? '—' }}</td>
          <td class="flex gap-1" style="justify-content: center; align-items: center;">
            <button type="button"
              class="button btn-primary small btn-edit-lot"
              data-edit-url="{{ route('lot-numbers.edit', $lot) }}"
              data-update-url="{{ route('lot-numbers.update', $lot) }}"
              title="Edit Lot"
              style="padding: 3px 6px;">
              <i data-lucide="pencil"></i>
            </button>
            <form action="{{ route('lot-numbers.destroy', $lot) }}" method="POST" style="display: inline; padding: 3px 6px;" onsubmit="return confirm('Hapus lot {{ $lot->production_code }}?');">
              @csrf
              @method('DELETE')
              <button type="submit" class="button btn-danger small" style="padding: 3px 6px;"><span><i data-lucide="trash-2"></i></span></button>
            </form>
          </td>
        </tr>
        @empty<tr>
          <td colspan="8" class="empty">Belum ada lot.</td>
        </tr>@endforelse
      </tbody>
    </table>
  </div>
  <div class="pagination">{{ $lots->links() }}</div>
</section>
<footer class="footer">SUPA · From Nature. · Product &amp; Food Ingredients</footer>
<dialog id="editLotModal" class="lot-edit-modal">

    <form id="editLotForm">
        @csrf

        <div class="lot-modal-header">
            <div>
                <h2>Edit Lot Number</h2>
                <p class="sub">
                    Perbarui informasi lot produksi.
                </p>
            </div>

            <button type="button"
                    class="button secondary"
                    data-close-lot-modal>
                <i data-lucide="x"></i>
            </button>
        </div>

        <div class="lot-modal-body">

            <div id="editLotError"
                 class="alert error"
                 hidden></div>

            <div class="lot-code-preview">
                <small>Kode produksi saat ini</small>
                <strong id="editProductionCode">—</strong>
                <small id="editMaterialCode">—</small>
            </div>

            <div class="lot-edit-grid">

                <div class="lot-edit-field">
                    <label>PO No.</label>
                    <select name="po_id" required>
                        @foreach($jobOrders as $po)
                            <option value="{{ $po->id }}">
                                {{ $po->po_no }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lot-edit-field">
                    <label>Tanggal Produksi</label>
                    <input type="date"
                           name="production_date"
                           required>
                </div>

                <div class="lot-edit-field">
                    <label>Divisi</label>
                    <select name="product_division_id" required>
                        @foreach($divisions as $division)
                            <option value="{{ $division->id }}">
                                {{ $division->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lot-edit-field">
                    <label>Kode Produk</label>
                    <select name="product_id" required>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">
                                {{ $product->code }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lot-edit-field">
                    <label>Nomor Antrean</label>
                    <input type="number"
                           name="month_queue"
                           min="1"
                           max="999"
                           placeholder="Otomatis jika kosong">
                </div>

                <div class="lot-edit-field">
                    <label>Lot Manual</label>
                    <input type="text"
                           name="material_lot"
                           maxlength="3"
                           required>
                </div>

                <div class="lot-edit-field">
                    <label>Tahun Bahan</label>
                    <input type="number"
                           name="year_material"
                           required>
                </div>

                <div class="lot-edit-field">
                    <label>Customer</label>
                    <select name="customer_id" required>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}">
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lot-edit-field full">
                    <label>Supplier</label>
                    <div id="editSupplierRows"></div>
                    <button type="button" id="addEditSupplier" class="button secondary">+ Supplier</button>
                </div>

                <div class="lot-edit-field full">
                    <label>Quantity</label>
                    <div class="lot-quantity-group">
                        <input type="number" name="quantity" min="0.01" step="any" required>
                        <select name="quantity_unit">
                            <option value="kg">kg</option>
                            <option value="g">g</option>
                        </select>
                    </div>
                </div>

            </div>
        </div>

        <div class="lot-modal-footer">
            <button type="button" class="button secondary" data-close-lot-modal>
                Batal
            </button>
            <button type="submit" id="saveEditLot" class="button primary">
                <i data-lucide="save"></i>Simpan Perubahan
            </button>
        </div>

    </form>
</dialog>
@endsection