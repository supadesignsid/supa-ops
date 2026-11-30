import { Head, Link, router, useForm } from '@inertiajs/react';
import { CircleHelp, Factory, Flame, Layers, Leaf, Package, Pencil, Trash2, Wheat, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import SupaLayout from '../components/SupaLayout';
import { LotFields, lotColumns, lotPayload, scopeOf, updateLot, useQueues } from '../components/LotFields';

let rowSequence = 0;
const freshRow = (today) => ({
    key: ++rowSequence,
    po_id: '', product_id: '', customer_id: '', product_division_id: '',
    production_date: today, month_queue: '', supplier_ids: [''],
    material_lot: '001', year_material: today.slice(0, 4), quantity: '', quantity_unit: 'kg',
});

function ErrorList({ errors }) {
    const messages = Object.values(errors ?? {}).flat();
    return messages.length > 0 && <div className="alert error" role="alert">
        <ul>{messages.map((message, index) => <li key={index}>{message}</li>)}</ul>
    </div>;
}

function BulkEntry({ today, urls, options }) {
    const [initialRow] = useState(() => freshRow(today));
    const form = useForm({ lots: [initialRow] });
    const rows = form.data.lots;
    const [queueVersion, setQueueVersion] = useState(0);
    const previews = useQueues(rows, urls.queue, queueVersion);

    function save(event) {
        event.preventDefault();
        if (form.processing) return;
        form.transform(({ lots }) => ({
            lots: lots.map((row, index) => lotPayload(row, previews[index].queue)),
        }));
        form.post(urls.store, {
            preserveScroll: true,
            errorBag: 'bulk',
            onSuccess: () => {
                form.setData('lots', [freshRow(today)]);
                setQueueVersion((value) => value + 1);
            },
            onError: () => setQueueVersion((value) => value + 1),
        });
    }

    return <section className="card sheet-card">
        <form onSubmit={save}>
            <div className="sheet-toolbar">
                <div><h2>Input Lot Produksi</h2><p className="sub">Maksimal 50 baris per penyimpanan.</p></div>
                <div className="sheet-toolbar-actions">
                    <span className="sheet-count">{rows.length} baris</span>
                    <button type="button" className="button secondary" disabled={form.processing || rows.length >= 50}
                        onClick={() => form.setData('lots', [...rows, freshRow(today)])}>+ Tambah Baris</button>
                    <button className="button primary" disabled={form.processing}>
                        {form.processing ? 'Menyimpan…' : 'Simpan Semua Baris'}
                    </button>
                </div>
            </div>
            <ErrorList errors={form.errors} />
            <fieldset className="lot-input-fields" disabled={form.processing}>
                <div className="sheet-scroll" tabIndex={0} aria-label="Tabel input lot yang bisa digeser horizontal">
                    <table className="sheet-table">
                        <thead><tr>
                            <th scope="col" className="sheet-sticky">No.</th>
                            {lotColumns.map(([field, label]) => <th scope="col" key={field}>{label}</th>)}
                            <th scope="col">Aksi</th>
                        </tr></thead>
                        <tbody>{rows.map((row, index) => <tr key={row.key}>
                            <td className="sheet-sticky sheet-number">{index + 1}</td>
                            <LotFields row={row} options={options} preview={previews[index]}
                                change={(field, value) => form.setData('lots', rows.map((item) => item.key === row.key ? updateLot(item, field, value) : item))}
                                renderField={(field, _label, input) => <td key={field} className={field === 'supplier_ids' ? 'sheet-supplier-cell' : undefined}>{input}</td>} />
                            <td><button type="button" className="sheet-delete" aria-label={`Hapus baris ${index + 1}`}
                                disabled={rows.length === 1}
                                onClick={() => form.setData('lots', rows.filter((item) => item.key !== row.key))}>×</button></td>
                        </tr>)}</tbody>
                    </table>
                </div>
            </fieldset>
        </form>
    </section>;
}

function EditLot({ lot, urls, options, close }) {
    const dialog = useRef(null);
    const form = useForm(lot.data);
    const [preview] = useQueues([form.data], urls.queue);
    if (scopeOf(form.data) === scopeOf(lot.data)
        && Number(preview.queue) === Number(lot.data.month_queue)) {
        preview.taken = false;
    }

    useEffect(() => { dialog.current.showModal(); }, []);

    function save(event) {
        event.preventDefault();
        if (form.processing) return;
        form.transform((row) => lotPayload(row, preview.queue));
        form.put(lot.url, { errorBag: 'edit', preserveScroll: true, onSuccess: close });
    }

    return <dialog ref={dialog} className="lot-edit-modal" aria-labelledby="edit-lot-title"
        onCancel={(event) => { event.preventDefault(); if (!form.processing) close(); }}>
        <form onSubmit={save}>
            <header className="lot-modal-header">
                <h2 id="edit-lot-title">Edit Lot</h2>
                <button type="button" className="icon-button" aria-label="Tutup" disabled={form.processing} onClick={close}><X /></button>
            </header>
            <div className="lot-modal-body">
                <ErrorList errors={form.errors} />
                <fieldset className="lot-input-fields lot-edit-grid" disabled={form.processing}>
                    <LotFields row={form.data} options={options} preview={preview}
                        change={(field, value) => form.setData(updateLot(form.data, field, value))}
                        renderField={(field, label, input) => <div key={field}
                            className={`lot-edit-field ${field === 'supplier_ids' ? 'full' : ''}`}>
                            <span className="lot-field-label">{label}</span>{input}
                        </div>} />
                </fieldset>
            </div>
            <footer className="lot-modal-footer">
                <button type="button" className="button secondary" disabled={form.processing} onClick={close}>Batal</button>
                <button className="button primary" disabled={form.processing}>{form.processing ? 'Menyimpan…' : 'Simpan Perubahan'}</button>
            </footer>
        </form>
    </dialog>;
}

const divisionIcons = { 1: Leaf, 2: Package, 3: Wheat, 4: Factory, 5: Flame, 6: Layers };
const quantityFormat = new Intl.NumberFormat('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const dateFormat = new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeZone: 'UTC' });

function History({ lots, filters, urls, divisions, options }) {
    const filter = useForm({ ...filters, division: filters.division ?? '' });
    const [editor, setEditor] = useState(null);
    const [pending, setPending] = useState(false);
    const [actionError, setActionError] = useState('');

    useEffect(() => {
        filter.setData({ ...filters, division: filters.division ?? '' });
    }, [filters]);

    async function openEditor(lot) {
        setPending(true);
        setActionError('');
        try {
            const response = await fetch(lot.edit_url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const data = await response.json();
            const fields = ['po_id', 'product_id', 'customer_id', 'product_division_id', 'production_date',
                'month_queue', 'material_lot', 'year_material', 'quantity', 'quantity_unit', 'supplier_ids'];
            setEditor({
                url: lot.update_url,
                data: Object.fromEntries(fields.map((field) => [field, (data[field] ?? '')])),
            });
        } catch {
            setActionError('Data lot gagal dimuat. Coba lagi.');
        } finally {
            setPending(false);
        }
    }

    function deleteLot(lot) {
        if (!window.confirm(`Hapus lot ${lot.production_code}?`)) return;
        setPending(true);
        router.delete(lot.delete_url, {
            preserveScroll: true,
            onFinish: () => setPending(false),
        });
    }

    return <section id="history" className="card table-card">
        <div className="table-top"><h2>Riwayat Lot</h2></div>
        <form className="lot-filters" onSubmit={(event) => {
            event.preventDefault();
            filter.get(urls.index, { preserveState: true, preserveScroll: true, errorBag: 'filters' });
        }}>
            <label>Divisi<select aria-label="Divisi" value={filter.data.division} onChange={(event) => filter.setData('division', event.target.value)}>
                <option value="">Semua divisi</option>
                {divisions.map((division) => <option key={division.id} value={division.id}>{division.name}</option>)}
            </select></label>
            <label>Dibuat dari<input type="date" value={filter.data.start_date}
                onChange={(event) => filter.setData('start_date', event.target.value)} /></label>
            <label>Dibuat sampai<input type="date" value={filter.data.end_date}
                onChange={(event) => filter.setData('end_date', event.target.value)} /></label>
            <button className="button primary" disabled={filter.processing}>Filter</button>
            <Link className="button secondary" href={urls.index} preserveState preserveScroll>Reset</Link>
        </form>
        <ErrorList errors={filter.errors} />
        {actionError && <div className="alert error" role="alert">{actionError}</div>}
        <div className="table-wrap">
            <table>
                <thead><tr>{['PO Number','Kode Produksi', 'Kode Lot Bahan Baku', 'Kode Produk', 'Tanggal Produksi', 'Divisi', 'Supplier', 'Qty', 'Customer', 'Aksi']
                    .map((label) => <th scope="col" key={label}>{label}</th>)}</tr></thead>
                <tbody>{lots.data.map((lot) => {
                    const DivisionIcon = divisionIcons[lot.division_id] ?? CircleHelp;
                    return <tr key={lot.id}>
                        <td><strong>{lot.po_number}</strong></td>
                        <td><strong>{lot.production_code}</strong></td>
                        <td>{lot.material_lot_code}</td>
                        <td>{lot.product_code ?? '—'}</td>
                        <td>{lot.production_date ? dateFormat.format(new Date(lot.production_date)) : '—'}</td>
                        <td><span className={`pill pill-division-${lot.division_id}`}><DivisionIcon aria-hidden="true" />{lot.division_name ?? '—'}</span></td>
                        <td>{lot.suppliers || '—'}</td>
                        <td>{quantityFormat.format(lot.quantity)} kg</td>
                        <td>{lot.customer_name ?? '—'}</td>
                        <td><div className="lot-row-actions">
                            <button type="button" className="button btn-primary small" disabled={pending}
                                aria-label={`Edit lot ${lot.production_code}`} onClick={() => openEditor(lot)}><Pencil /></button>
                            <button type="button" className="button btn-danger small" disabled={pending}
                                aria-label={`Hapus lot ${lot.production_code}`} onClick={() => deleteLot(lot)}><Trash2 /></button>
                        </div></td>
                    </tr>;
                })}
                {lots.data.length === 0 && <tr><td colSpan={9} className="empty">Belum ada lot.</td></tr>}</tbody>
            </table>
        </div>
        {lots.last_page > 1 && <nav className="pagination lot-pagination" aria-label="Halaman riwayat">
            {lots.prev_page_url && <Link href={lots.prev_page_url} preserveState preserveScroll>Sebelumnya</Link>}
            <span>Halaman {lots.current_page} dari {lots.last_page}</span>
            {lots.next_page_url && <Link href={lots.next_page_url} preserveState preserveScroll>Berikutnya</Link>}
        </nav>}
        {editor && <EditLot lot={editor} urls={urls} options={options} close={() => setEditor(null)} />}
    </section>;
}

const selectOptions = (rows, labelOf) => rows.map((row) => ({ value: String(row.id), text: labelOf(row) }));

export default function LotNumbers({ divisions, suppliers, products, customers, jobOrders, lots, filters, urls, today, userName, success }) {
    const options = useMemo(() => ({
        divisions: selectOptions(divisions, (row) => row.name),
        products: selectOptions(products, (row) => row.code),
        customers: selectOptions(customers, (row) => row.name),
        jobOrders: selectOptions(jobOrders, (row) => row.po_no),
        supplierById: Object.fromEntries(suppliers.map((row) => [row.id, row])),
        productById: Object.fromEntries(products.map((row) => [row.id, row.code])),
        suppliersByDivision: Object.groupBy(selectOptions(suppliers, (row) => `${row.code} · ${row.name}`),
            (_, index) => suppliers[index].production_division_id),
    }), [divisions, suppliers, products, customers, jobOrders]);

    return <SupaLayout url={urls.index} userName={userName}>
        <Head title="Lot Number Generator · SUPA" />
        <div className="heading sheet-heading">
            <div><h1>Lot Number Generator</h1><p className="sub">Geser tabel ke kanan untuk melihat seluruh kolom.</p></div>
        </div>
        {success && <div className="alert success" role="status">{success}</div>}
        <BulkEntry today={today} urls={urls} options={options} />
        <History {...{ lots, filters, urls, divisions, options }} />
    </SupaLayout>;
}
