import { createIcons, X, Save, Trash2 } from 'lucide';

function initLotEdit() {

    const modal = document.getElementById('editLotModal');
    const form = document.getElementById('editLotForm');
    const spreadsheet = document.getElementById('lotSpreadsheet');

    if (!modal || !form || !spreadsheet) return;

    const supplierRows = document.getElementById('editSupplierRows');
    const addSupplierBtn = document.getElementById('addEditSupplier');
    const saveBtn = document.getElementById('saveEditLot');
    const errorBox = document.getElementById('editLotError');

    const divisionInput = form.elements.namedItem('product_division_id');
    const dateInput = form.elements.namedItem('production_date');
    const queueInput = form.elements.namedItem('month_queue');

    let updateUrl = '';
    let originalScope = '';
    let originalQueue = '';
    let queueRequest = null;
    let saving = false;

    /*
    |--------------------------------------------------------------------------
    | Decode Supplier Options
    |--------------------------------------------------------------------------
    */

    function decodeBase64Json(value) {
        const bytes = Uint8Array.from(
            atob(value),
            char => char.charCodeAt(0)
        );

        return JSON.parse(
            new TextDecoder().decode(bytes)
        );
    }

    const suppliers = decodeBase64Json(
        spreadsheet.dataset.supplierOptions
    );

    function refreshIcons() {
        createIcons({
            icons: {
                X,
                Save,
                Trash2
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Error Handling
    |--------------------------------------------------------------------------
    */

    function clearErrors() {
        errorBox.hidden = true;
        errorBox.textContent = '';
    }

    function showErrors(messages) {

        errorBox.replaceChildren();

        const list = document.createElement('ul');

        messages.forEach(message => {
            const item = document.createElement('li');
            item.textContent = message;
            list.appendChild(item);
        });

        errorBox.appendChild(list);
        errorBox.hidden = false;

        errorBox.scrollIntoView({
            behavior: 'smooth',
            block: 'nearest'
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Dynamic Suppliers
    |--------------------------------------------------------------------------
    */

    function getSelectedSuppliers() {
        return [...supplierRows.querySelectorAll('select')]
            .map(select => select.value)
            .filter(Boolean);
    }

    function syncSupplierOptions() {

        const selected = getSelectedSuppliers();

        supplierRows.querySelectorAll('select').forEach(select => {

            [...select.options].forEach(option => {

                option.disabled =
                    option.value !== '' &&
                    option.value !== select.value &&
                    selected.includes(option.value);

            });

        });

        addSupplierBtn.disabled =
            supplierRows.children.length >= 20;
    }

    function addSupplier(selectedId = '') {

        if (supplierRows.children.length >= 20) return;

        const row = document.createElement('div');
        row.className = 'lot-edit-supplier-row';

        const select = document.createElement('select');

        select.name = 'supplier_ids[]';
        select.required = true;

        select.add(new Option('Pilih Supplier', ''));

        suppliers
            .filter(supplier =>
                String(supplier.division_id) ===
                String(divisionInput.value)
            )
            .forEach(supplier => {

                select.add(new Option(
                    `${supplier.code} · ${supplier.name}`,
                    supplier.id
                ));

            });

        select.value = String(selectedId);

        const removeBtn = document.createElement('button');

        removeBtn.type = 'button';
        removeBtn.className = 'button btn-danger small';
        removeBtn.title = 'Hapus Supplier';

        removeBtn.innerHTML = '<i data-lucide="trash-2"></i>';

        removeBtn.addEventListener('click', () => {

            if (supplierRows.children.length <= 1) {
                select.value = '';
            } else {
                row.remove();
            }

            syncSupplierOptions();

        });

        select.addEventListener(
            'change',
            syncSupplierOptions
        );

        row.append(select, removeBtn);
        supplierRows.appendChild(row);

        syncSupplierOptions();
        refreshIcons();
    }

    addSupplierBtn.addEventListener('click', () => {
        addSupplier();
    });

    /*
    |--------------------------------------------------------------------------
    | Queue Preview
    |--------------------------------------------------------------------------
    */

    function getScope() {
        return `${divisionInput.value}:${dateInput.value.slice(0, 7)}`;
    }

    async function refreshQueue() {

        queueRequest?.abort();
        queueRequest = null;

        if (!divisionInput.value || !dateInput.value) {
            queueInput.value = '';
            return;
        }

        if (getScope() === originalScope) {
            queueInput.value = originalQueue;
            return;
        }

        const controller = new AbortController();
        queueRequest = controller;

        queueInput.value = '';

        const params = new URLSearchParams({
            product_division_id: divisionInput.value,
            production_date: dateInput.value
        });

        try {

            const url = new URL(
                spreadsheet.dataset.queueUrl,
                window.location.origin
            );

            url.search = params.toString();

            const response = await fetch(url, {
                signal: controller.signal,
                headers: {
                    Accept: 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Gagal mengambil nomor antrean.');
            }

            const data = await response.json();

            if (queueRequest !== controller) return;

            queueInput.value = data.next;

        } catch (error) {

            if (error.name !== 'AbortError') {
                showErrors([error.message]);
            }

        } finally {

            if (queueRequest === controller) {
                queueRequest = null;
            }

        }
    }

    divisionInput.addEventListener('change', () => {

        supplierRows.replaceChildren();

        addSupplier();
        refreshQueue();

    });

    dateInput.addEventListener('change', () => {

        if (getScope() !== originalScope) {
            refreshQueue();
        } else if (queueRequest || !queueInput.value) {
            refreshQueue();
        }

    });

    /*
    |--------------------------------------------------------------------------
    | Open Edit Modal
    |--------------------------------------------------------------------------
    */

    document.addEventListener('click', async event => {

        const button = event.target.closest('.btn-edit-lot');

        if (!button || button.disabled) return;

        button.disabled = true;

        try {

            clearErrors();
            form.reset();

            const response = await fetch(
                button.dataset.editUrl,
                {
                    headers: {
                        Accept: 'application/json'
                    }
                }
            );

            if (!response.ok) {
                throw new Error('Data lot gagal dimuat.');
            }

            const data = await response.json();

            updateUrl = button.dataset.updateUrl;

            const fields = [
                'po_id',
                'product_id',
                'customer_id',
                'product_division_id',
                'production_date',
                'month_queue',
                'material_lot',
                'year_material',
                'quantity',
                'quantity_unit'
            ];

            fields.forEach(field => {

                const input = form.elements.namedItem(field);

                if (input) {
                    input.value = data[field] ?? '';
                }

            });

            originalScope = getScope();
            originalQueue = data.month_queue;

            document.getElementById(
                'editProductionCode'
            ).textContent = data.production_code ?? '—';

            document.getElementById(
                'editMaterialCode'
            ).textContent = data.material_lot_code ?? '—';

            supplierRows.replaceChildren();

            if (data.supplier_ids?.length) {

                data.supplier_ids.forEach(id => {
                    addSupplier(id);
                });

            } else {
                addSupplier();
            }

            if (!modal.open) {
                modal.showModal();
            }

            refreshIcons();

        } catch (error) {

            alert(error.message);

        } finally {

            button.disabled = false;

        }

    });

    /*
    |--------------------------------------------------------------------------
    | Close Modal
    |--------------------------------------------------------------------------
    */

    modal.querySelectorAll('[data-close-lot-modal]')
        .forEach(button => {

            button.addEventListener('click', () => {

                if (!saving) {
                    modal.close();
                }

            });

        });

    modal.addEventListener('cancel', event => {

        if (saving) {
            event.preventDefault();
        }

    });

    modal.addEventListener('close', () => {

        queueRequest?.abort();
        queueRequest = null;

    });

    /*
    |--------------------------------------------------------------------------
    | Update Lot
    |--------------------------------------------------------------------------
    */

    form.addEventListener('submit', async event => {

        event.preventDefault();

        if (saving || !updateUrl) return;

        if (queueRequest) {
            showErrors(['Tunggu hingga nomor antrean selesai dimuat.']);
            return;
        }

        clearErrors();

        saving = true;
        saveBtn.disabled = true;

        const originalContent = saveBtn.innerHTML;

        saveBtn.textContent = 'Menyimpan...';

        const formData = new FormData(form);

        formData.set('_method', 'PUT');

        try {

            const response = await fetch(updateUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });

            const data = await response.json().catch(() => ({}));

            if (response.status === 422) {

                const errors = Object.values(
                    data.errors ?? {}
                ).flat();

                showErrors(
                    errors.length
                        ? errors
                        : [data.message ?? 'Data tidak valid.']
                );

                return;
            }

            if (!response.ok) {

                throw new Error(
                    data.message ?? 'Data gagal diperbarui.'
                );

            }

            modal.close();

            window.location.reload();

        } catch (error) {

            showErrors([error.message]);

        } finally {

            saving = false;
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalContent;

            refreshIcons();

        }

    });

}

if (document.readyState === 'loading') {

    document.addEventListener(
        'DOMContentLoaded',
        initLotEdit
    );

} else {

    initLotEdit();

}