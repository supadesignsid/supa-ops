import { useEffect, useRef, useState } from 'react';
import TomSelect from 'tom-select';

export const lotColumns = [
    ['po_id', 'PO No.'],
    ['production_date', 'Tanggal Produksi'],
    ['product_division_id', 'Divisi'],
    ['product_id', 'Kode Produk'],
    ['month_queue', 'Antrean'],
    ['supplier_ids', 'Supplier'],
    ['material_lot', 'Lot Manual'],
    ['year_material', 'Tahun Bahan'],
    ['material_code', 'Lot Bahan Baku'],
    ['production_code', 'Kode Produksi'],
    ['quantity', 'Jumlah'],
    ['customer_id', 'Customer'],
];

export function SearchSelect({ value, options, onChange, label }) {
    const input = useRef(null);
    const control = useRef(null);
    const change = useRef(onChange);
    change.current = onChange;

    useEffect(() => {
        const select = new TomSelect(input.current, {
            options,
            maxItems: 1,
            dropdownParent: input.current.closest('dialog') ? null : 'body',
            placeholder: 'Cari pilihan…',
            onChange: (selected) => change.current(selected),
        });
        select.control_input.setAttribute('aria-label', label);
        control.current = select;
        return () => select.destroy();
    }, [options, label]);

    useEffect(() => {
        control.current.setValue(String(value ?? ''), true);
    }, [value, options, label]);

    return <select ref={input} aria-label={label} />;
}

const pad = (value) => String(value).padStart(3, '0');
export const scopeOf = (row) => row.product_division_id && row.production_date
    ? `${row.product_division_id}:${row.production_date.slice(0, 7)}`
    : '';

export function useQueues(rows, url, version = 0) {
    const scopes = [...new Set(rows.map(scopeOf).filter(Boolean))].sort().join(',');
    const [result, setResult] = useState({ scopes: null, version: null, values: {} });

    useEffect(() => {
        const abort = new AbortController();
        const keys = scopes ? scopes.split(',') : [];
        Promise.all(keys.map(async (scope) => {
            const [division, month] = scope.split(':');
            const endpoint = new URL(url, window.location.href);
            endpoint.search = new URLSearchParams({
                product_division_id: division,
                production_date: `${month}-01`,
            });

            try {
                const response = await fetch(endpoint, {
                    headers: { Accept: 'application/json' },
                    signal: abort.signal,
                });
                return [scope, response.ok ? await response.json() : { failed: true }];
            } catch {
                return [scope, { failed: true }];
            }
        })).then((values) => {
            if (!abort.signal.aborted) setResult({ scopes, version, values: Object.fromEntries(values) });
        });
        return () => abort.abort();
    }, [scopes, url, version]);

    const claimed = new Map();
    for (const row of rows) {
        const scope = scopeOf(row);
        if (!claimed.has(scope)) claimed.set(scope, new Set());
        if (row.month_queue) claimed.get(scope).add(Number(row.month_queue));
    }

    return rows.map((row) => {
        const scope = scopeOf(row);
        const data = result.scopes === scopes && result.version === version ? result.values[scope] : null;
        let queue = row.month_queue;
        if (!queue && data?.next) {
            let next = data.next;
            while (claimed.get(scope).has(next)) next += 1;
            claimed.get(scope).add(next);
            queue = pad(next);
        }

        return {
            queue,
            taken: data?.used?.includes(Number(queue)) ?? false,
            status: !scope ? 'Pilih divisi dan tanggal'
                : data?.failed ? 'Pratinjau antrean gagal'
                    : !data ? 'Memeriksa antrean…'
                        : queue ? '' : 'Otomatis saat disimpan',
        };
    });
}

export function LotFields({ row, change, options, preview, renderField }) {
    const supplierIds = row.supplier_ids;
    const selectedSuppliers = supplierIds.map((id) => options.supplierById[id]?.code?.trim()).filter(Boolean);
    const supplierCode = selectedSuppliers.length >= 3 ? 'MIX' : selectedSuppliers.join('.');
    const [year, month] = row.production_date.split('-');
    const product = options.productById[row.product_id]?.trim();
    const numberField = (field, label, props) => (
        <input aria-label={label} value={row[field]} onChange={(event) => change(field, event.target.value)} {...props} />
    );

    const fields = {
        po_id: <SearchSelect label="PO No." value={row.po_id} options={options.jobOrders} onChange={(value) => change('po_id', value)} />,
        production_date: numberField('production_date', 'Tanggal produksi', { type: 'date', className: 'cell-date', required: true }),
        product_division_id: <SearchSelect label="Divisi" value={row.product_division_id} options={options.divisions} onChange={(value) => change('product_division_id', value)} />,
        product_id: <SearchSelect label="Kode produk" value={row.product_id} options={options.products} onChange={(value) => change('product_id', value)} />,
        month_queue: <>
            {numberField('month_queue', 'Antrean', {
                className: `cell-queue ${preview.taken ? 'queue-taken' : ''}`,
                inputMode: 'numeric', pattern: '[0-9]{1,3}', maxLength: 3,
                placeholder: preview.queue || 'Otomatis',
            })}
            <small className="queue-status">{preview.taken ? 'Nomor sudah dipakai' : preview.status}</small>
        </>,
        supplier_ids: <div className="supplier-layout lot-supplier-layout">
            <div className="d-flex flex-column gap-1">
                <div className="lot-supplier-entries">
                    {supplierIds.map((id, index) => (
                        <div key={index} className="supplier-entry">
                            <SearchSelect label={`Supplier ${index + 1}`} value={id}
                                options={options.suppliersByDivision[row.product_division_id] ?? emptyOptions}
                                onChange={(value) => change('supplier_ids', supplierIds.map((existing, position) => index === position ? value : existing))} />
                            <button type="button" className="sheet-delete" aria-label={`Hapus supplier ${index + 1}`}
                                disabled={supplierIds.length === 1}
                                onClick={() => change('supplier_ids', supplierIds.filter((_, position) => index !== position))}>×</button>
                        </div>
                    ))}
                </div>
                <button type="button" className="supplier-add" disabled={!row.product_division_id || supplierIds.length >= 20} onClick={() => change('supplier_ids', [...supplierIds, ''])}>+ Supplier</button>
            </div>
        </div>,
        material_lot: numberField('material_lot', 'Lot manual', {
            inputMode: 'numeric', pattern: '[0-9]+', maxLength: 20, className: 'cell-lot', required: true,
        }),
        year_material: numberField('year_material', 'Tahun bahan', {
            type: 'number', min: 2000, max: 2100, className: 'cell-year', required: true,
        }),
        material_code: <output className="sheet-output">{row.material_lot && supplierCode && month && row.year_material
            ? `${pad(row.material_lot)}/${supplierCode}/${month}/${String(row.year_material).slice(-2)}` : '—'}</output>,
        production_code: <output className="sheet-output">{product && preview.queue && supplierCode && month
            ? `${product}/${pad(preview.queue)}/${supplierCode}/${month}/${year.slice(-2)}` : '—'}</output>,
        quantity: <div className="lot-quantity">
            {numberField('quantity', 'Jumlah', {
                type: 'number', step: 'any', min: row.quantity_unit === 'g' ? 5 : 0.01, required: true,
            })}
            <select aria-label="Satuan jumlah" value={row.quantity_unit} onChange={(event) => change('quantity_unit', event.target.value)}>
                <option value="kg">kg</option>
                <option value="g">g</option>
            </select>
        </div>,
        customer_id: <SearchSelect label="Customer" value={row.customer_id} options={options.customers} onChange={(value) => change('customer_id', value)} />,
    };

    return lotColumns.map(([field, label]) => renderField(field, label, fields[field]));
}

const emptyOptions = [];

export function updateLot(row, field, value) {
    const next = { ...row, [field]: value };
    if (field === 'product_division_id' && String(row[field]) !== String(value)) {
        next.supplier_ids = [''];
    }
    if (scopeOf(row) !== scopeOf(next)) next.month_queue = '';
    return next;
}

export function lotPayload(row, queue = row.month_queue) {
    const fields = { ...row };
    delete fields.key;
    return { ...fields, month_queue: queue || null, supplier_ids: row.supplier_ids.filter(Boolean) };
}
