import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.css';

import {
    createIcons,
    Leaf,
    Package,
    Wheat,
    Factory,
    Flame,
    Layers,
    CircleHelp,
    Plus,
    Search,
    Pencil,
    Trash2,
    ListOrdered,
    ChevronDown,
    ChevronRight,
    Menu,
    Eye,
    X
} from 'lucide';

document.addEventListener('DOMContentLoaded', () => {
    createIcons({
        icons: {
            Leaf,
            Package,
            Wheat,
            Factory,
            Flame,
            Layers,
            CircleHelp,
            Plus,
            Search,
            Pencil,
            Trash2,
            ListOrdered,
            ChevronDown,
            ChevronRight,
            Menu,
            Eye,
            X
        }
    });
});

const root = document.getElementById('lotSpreadsheet');
if (root) {
  const read = (value) => JSON.parse(new TextDecoder().decode(Uint8Array.from(atob(value), x => x.charCodeAt(0))));
  const suppliers = read(root.dataset.supplierOptions);
  const products = read(root.dataset.productOptions);
  const divisions = read(root.dataset.divisionOptions);
  const jobOrders = read(root.dataset.poOptions);
  const customers = read(root.dataset.customerOptions);
  const restored = read(root.dataset.initialRows);
  const quantityUnits = [{id:'kg',name:'kg'},{id:'g',name:'g'}];
  const tbody = document.getElementById('lotInputRows');
  const form = document.getElementById('bulkLotForm');
  const addButton = document.getElementById('addLotRow');
  // Scoped styles for the supplier layout and compact quantity unit.
  const style = document.createElement('style');
  style.textContent = `
    #lotSpreadsheet .supplier-layout .supplier-entry {
      display: flex; align-items: center; gap: 4px; min-width: 0;
    }
    #lotSpreadsheet .supplier-layout .supplier-entry .ts-wrapper {
      flex: 1 1 0; min-width: 0; width: 0;
    }
    #lotSpreadsheet .supplier-layout .supplier-remove { flex-shrink: 0; }
    #lotSpreadsheet .supplier-layout .supplier-add {
      width: max-content !important; margin: 0 !important; white-space: nowrap;
    }
    #lotSpreadsheet .quantity-input-group { display: flex; align-items: center; gap: 4px; }
    #lotSpreadsheet .quantity-input-group .cell-quantity { flex: 1 1 0; width: 0; min-width: 0; }
    #lotSpreadsheet .quantity-input-group .ts-wrapper { flex: 0 0 auto; width: max-content !important; min-width: 0 !important; }
    #lotSpreadsheet .quantity-input-group .ts-control { width: max-content; min-width: 0 !important; padding-left: 8px; padding-right: 24px !important; white-space: nowrap; }
  `;
  document.head.appendChild(style);
  let serial = 0;
  let queueVersion = 0;
  const queueApi = root.dataset.queueUrl;
  // month_queue stays an INTEGER in PostgreSQL; only its UI/code is zero-padded.
  const formatQueue = value => {
    if (value === '' || value == null) return '';
    const text = String(value).trim();
    if (!/^\d+$/.test(text)) return text;
    return text.padStart(3, '0');
  };
  const queueNumber = value => /^\d{1,3}$/.test(String(value).trim())
    ? Number(value) : NaN;


  function enhance(container) {
    container.querySelectorAll('select:not(.tomselected)').forEach(el => {
      new TomSelect(el, {
        create: false,
        maxItems: 1,
        allowEmptyOption: true,
        plugins: ['dropdown_input'],
        placeholder: el.classList.contains('sheet-supplier')
          ? 'Cari supplier...' : 'Cari pilihan...',
        dropdownParent: 'body',
        onChange() {
          const row = el.closest('tr');
          if (!row) return;
          if (el.dataset.field === 'product_division_id') {
            row.querySelectorAll('.supplier-entry').forEach(entry => {
              const old = entry.querySelector('select');
              old.tomselect?.destroy();
              entry.outerHTML = supplierDropdown('', el.value);
            });
            enhance(row);
            row.querySelectorAll('.sheet-supplier').forEach(sel => sel.tomselect?.clear(true));
            const queue = row.querySelector('[data-field="month_queue"]');
            if (queue) queue.dataset.auto = '1';
            refreshQueuePreviews();
          }
          updateRow(row);
        }
      });
    });
  }

  // Queue is scoped by production division, month and year.
  // Preview is advisory; the PHP transaction and unique index are final authority.
  async function refreshQueuePreviews() {
    const version = ++queueVersion;
    if (!queueApi) {
      [...tbody.rows].forEach(row => {
        const status = row.querySelector('.queue-status');
        if (status) { status.textContent = 'Route queue-preview belum dikonfigurasi'; status.classList.add('error'); }
        row.querySelector('[data-field="month_queue"]')?.classList.add('queue-conflict');
      });
      return;
    }
    const groups = new Map();
    [...tbody.rows].forEach(row => {
      const div = row.querySelector('[data-field="product_division_id"]')?.value;
      const date = row.querySelector('[data-field="production_date"]')?.value;
      const queue = row.querySelector('[data-field="month_queue"]');
      if (!div || !/^\d{4}-\d{2}-\d{2}$/.test(date)) {
        if (queue.dataset.auto === '1') queue.value = '';
        queue.closest('td').querySelector('.queue-status').textContent = 'Pilih divisi & tanggal';
        updateRow(row); return;
      }
      const key = `${div}:${date.slice(0,7)}`;
      if (!groups.has(key)) groups.set(key, {div,date,rows:[]});
      groups.get(key).rows.push(row);
    });
    await Promise.all([...groups.values()].map(async ({div,date,rows}) => {
      try {
        const url = new URL(queueApi, window.location.href);
        url.searchParams.set('product_division_id',div);
        url.searchParams.set('production_date',date);
        const res = await fetch(url, {headers:{Accept:'application/json', 'X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'});
        const body = await res.json().catch(() => null);
        if (!res.ok) {
          const detail = body?.message || body?.error || res.statusText || 'Unknown server error';
          throw new Error(`HTTP ${res.status}: ${detail}`);
        }
        if (!body || !Array.isArray(body.used) || !Number.isFinite(Number(body.next))) {
          throw new Error('Respons API tidak valid: harus berisi next (angka) dan used (array).');
        }
        const json = body;
        if (version !== queueVersion) return;
        const used = new Set(json.used.map(Number));
        const already = new Set();
        const reservedManual = new Set(rows
          .map(r => r.querySelector('[data-field="month_queue"]'))
          .filter(input => input.dataset.auto !== '1' && input.value)
          .map(input => queueNumber(input.value)));
        let next = Number(json.next);
        rows.forEach(row => {
          const input = row.querySelector('[data-field="month_queue"]');
          const status = row.querySelector('.queue-status');
          if (input.dataset.auto === '1' || !input.value) {
            while (used.has(next) || already.has(next) || reservedManual.has(next)) next++;
            input.value = formatQueue(next++);
            input.dataset.auto = '1';
          }
          if (input.value && /^\d+$/.test(input.value)) input.value = formatQueue(input.value);
          const value = queueNumber(input.value);
          const taken = used.has(value);
          const collision = already.has(value);
          const valid = Number.isInteger(value) && value >= 1 && value <= 999 && !taken && !collision;
          input.classList.toggle('queue-taken',taken);
          input.classList.toggle('queue-conflict',collision || !valid);
          input.classList.toggle('queue-available',valid);
          status.classList.toggle('error',!valid);
          status.textContent = taken ? 'Sudah terpakai' : collision ? 'Duplikat di form' : !valid ? 'Rentang 1–999' : (input.dataset.auto === '1' ? 'Otomatis · tersedia*' : 'Manual · tersedia*');
          if (valid) already.add(value);
          updateRow(row);
        });
      } catch (error) {
        console.error('[SUPA queue-preview]', {url: queueApi, division: div, date, error});
        if (version !== queueVersion) return;
        rows.forEach(row => {
          const status = row.querySelector('.queue-status');
          status.textContent = `Gagal memeriksa antrean (${error.message})`;
          status.title = error.message;
          status.classList.add('error');
          row.querySelector('[data-field="month_queue"]').classList.add('queue-conflict');
        });
      }
    }));
  }

  const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const options = (items, label, picked = '') => `<option value="">Pilih...</option>` + items.map(item => `<option value="${esc(item.id)}" ${String(item.id) === String(picked) ? 'selected' : ''}>${esc(label(item))}</option>`).join('');
  const select = (index, name, items, label, picked = '', cls = '') => `<select class="${cls}" name="lots[${index}][${name}]" data-field="${name}" required>${options(items,label,picked)}</select>`;
  const supplierValue = element => {
    const value = element.tomselect?.getValue();
    const selectedValue = Array.isArray(value) ? value.find(Boolean) : value;
    return String(selectedValue || element.value || '');
  };
  const input = (index, name, type, value, extra = '') => `<input name="lots[${index}][${name}]" data-field="${name}" type="${type}" value="${esc(value ?? '')}" ${extra} required>`;
  const supplierDropdown = (picked = '', division = '') => `<div class="supplier-entry"><select class="sheet-supplier" aria-label="Supplier"><option value="">Pilih supplier...</option>${suppliers.filter(s => String(s.division_id) === String(division)).map(s => `<option value="${esc(s.id)}" data-code="${esc(s.code)}" ${String(s.id)===String(picked)?'selected':''}>${esc(s.code)} · ${esc(s.name)}</option>`).join('')}</select><button type="button" class="supplier-remove" title="Hapus supplier" aria-label="Hapus supplier">×</button></div>`;

  function addRow(value = {}) {
    if (tbody.rows.length >= 50) return;
    const index = serial++;
    const selected = Array.isArray(value.supplier_ids) && value.supplier_ids.length ? value.supplier_ids : [''];
    const row = document.createElement('tr');
    row.dataset.index = String(index);
    row.innerHTML = `
      <td class="sheet-sticky sheet-number"></td>
      <td>${select(index,'po_id',jobOrders,po=>po.po_no,value.po_id,'cell-po')}</td>
      <td>${input(index,'production_date','date',value.production_date || root.dataset.today,'class="cell-date"')}</td>
      <td>${select(index,'product_division_id',divisions,d=>d.name,value.product_division_id)}</td>
      <td>${select(index,'product_id',products,p=>p.code,value.product_id)}</td>
      <td><input type="text" inputmode="numeric" pattern="[0-9]{3}" maxlength="3" autocomplete="off" class="cell-queue" data-field="month_queue" name="lots[${index}][month_queue]" data-auto="${value.month_queue ? '0' : '1'}" value="${esc(formatQueue(value.month_queue ?? ''))}" placeholder="001" required><small class="queue-status">Memeriksa...</small></td>
      <td class="sheet-supplier-cell">
        <div class="supplier-layout" style="display:grid;grid-template-columns:minmax(0,1fr) max-content;align-items:end;gap:6px;">
          <div class="supplier-entries" style="display:flex;flex-direction:column;gap:6px;min-width:0;">
            ${selected.slice(0,20).map(id => supplierDropdown(id, value.product_division_id)).join('')}
          </div>
          <button type="button" class="supplier-add" style="width:max-content;white-space:nowrap;margin:0;align-self:end;">+ Supplier</button>
        </div>
        <small class="supplier-hint">Pilih divisi terlebih dahulu untuk melihat supplier.</small>
      </td>
      <td>${input(index,'material_lot','text',value.material_lot ?? '001','inputmode="numeric" pattern="[0-9]+" maxlength="20" class="cell-lot"')}</td>
      <td>${input(index,'year_material','number',value.year_material || root.dataset.year,'min="2000" max="2100" class="cell-year"')}</td>
      <td><output class="sheet-output material-code">—</output></td>
      <td><output class="sheet-output production-code">—</output></td>
      <td><div class="quantity-input-group">${input(index,'quantity','number',value.quantity ?? '',`min="${value.quantity_unit === 'g' ? '5' : '0.01'}" step="any" placeholder="0.00" class="cell-quantity"`)}${select(index,'quantity_unit',quantityUnits,unit=>unit.name,value.quantity_unit || 'kg','cell-quantity-unit')}</div></td>
      <td>${select(index,'customer_id',customers,c=>c.name,value.customer_id,'cell-customer')}</td>
      <td><button type="button" class="sheet-delete" aria-label="Hapus baris">×</button></td>`;
    tbody.appendChild(row);
    enhance(row);
    updateRow(row);
    recount();
  }

  function recount() {
    [...tbody.rows].forEach((r,i) => { r.querySelector('.sheet-number').textContent = i+1; });
    document.getElementById('sheetRowCount').textContent = `${tbody.rows.length} baris`;
    addButton.disabled = tbody.rows.length >= 50;
  }

  function updateRow(row) {
    const field = name => row.querySelector(`[data-field="${name}"]`)?.value || '';
    const division = field('product_division_id');
    row.querySelector('.supplier-hint').hidden = Boolean(division);
    const dropdowns = [...row.querySelectorAll('.sheet-supplier')];
    const chosen = [];
    dropdowns.forEach((sel, i) => {
      sel.setAttribute('aria-label', `Supplier ${i+1}`);
      const supplierId = supplierValue(sel);
      if (supplierId) {
        const supplier = suppliers.find(item => String(item.id) === String(supplierId));
        if (supplier) chosen.push({id:supplierId,code:supplier.code});
      }
      sel.closest('.supplier-entry').querySelector('.supplier-remove').disabled = dropdowns.length === 1;
    });
    const duplicates = chosen.some((item,i) => chosen.findIndex(x=>x.id===item.id)!==i);
    row.classList.toggle('sheet-invalid', duplicates);
    const supplierPart = chosen.length >= 3 ? 'MIX' : (chosen.map(s=>s.code).join('.') || 'SUPPLIER');
    const date = /^(\d{4})-(\d{2})-(\d{2})$/.exec(field('production_date'));
    const mm = date?.[2] || 'MM';
    const yy = date?.[1]?.slice(-2) || 'YY';
    const productCode = products.find(p=>String(p.id)===field('product_id'))?.code || 'PRODUCT';
    const lot = field('material_lot');
    const manual = /^\d+$/.test(lot) ? lot.padStart(3,'0') : '???';
    const materialYear = /^\d{4}$/.test(field('year_material')) ? field('year_material').slice(-2) : 'YY';
    row.querySelector('.material-code').textContent = `${manual}/${supplierPart}/${mm}/${materialYear}`;
    row.querySelector('.production-code').textContent = `${productCode}/${field('month_queue') ? formatQueue(field('month_queue')) : '###'}/${supplierPart}/${mm}/${yy}`;
    // One supplier_ids[] for each selected supplier; submission order is visual order.
    row.querySelectorAll('.supplier-hidden').forEach(hidden=>hidden.remove());
    chosen.forEach((supplier,i) => {
      const hidden = document.createElement('input');
      hidden.type = 'hidden'; hidden.className = 'supplier-hidden';
      hidden.name = `lots[${row.dataset.index}][supplier_ids][${i}]`;
      hidden.value = supplier.id;
      row.appendChild(hidden);
    });
    row.querySelector('.supplier-add').disabled = dropdowns.length >= 20;
  }

  tbody.addEventListener('change', e => {
    const row = e.target.closest('tr'); if (!row) return;
    if (e.target.matches('[data-field="quantity_unit"]')) {
      row.querySelector('[data-field="quantity"]').min = e.target.value === 'g' ? '5' : '0.01';
    }
    updateRow(row);
    if (e.target.matches('[data-field="production_date"]')) {
      row.querySelector('[data-field="month_queue"]').dataset.auto = '1';
      refreshQueuePreviews();
    }
  });
  tbody.addEventListener('input', e => {
    const row=e.target.closest('tr'); if (!row) return;
    if (e.target.matches('[data-field="month_queue"]')) {
      e.target.dataset.auto = '0';
      // Avoid an API call on every keypress. Validate after editing is finished.
      e.target.classList.remove('queue-available', 'queue-taken');
      e.target.classList.add('queue-conflict');
      const status = e.target.closest('td').querySelector('.queue-status');
      if (status) { status.textContent = 'Belum diperiksa'; status.classList.add('error'); }
      updateRow(row);
    } else updateRow(row);
  });
  tbody.addEventListener('change', e => {
    if (e.target.matches('[data-field="month_queue"]')) {
      e.target.value = formatQueue(e.target.value);
      refreshQueuePreviews();
    }
  });
  tbody.addEventListener('focusout', e => {
    if (e.target.matches('[data-field="month_queue"]')) {
      e.target.value = formatQueue(e.target.value);
      refreshQueuePreviews();
    }
  });
  tbody.addEventListener('click', e => {
    const row = e.target.closest('tr'); if (!row) return;
    if (e.target.closest('.supplier-add')) {
      const entries = row.querySelector('.supplier-entries');
      if (entries.children.length >= 20) return;
      entries.insertAdjacentHTML('beforeend', supplierDropdown('', row.querySelector('[data-field="product_division_id"]').value));
      enhance(entries.lastElementChild);
      updateRow(row); entries.lastElementChild.querySelector('select').tomselect?.focus();
    } else if (e.target.closest('.supplier-remove')) {
      if (row.querySelectorAll('.supplier-entry').length <= 1) return;
      const entry = e.target.closest('.supplier-entry'); entry.querySelector('select').tomselect?.destroy(); entry.remove(); updateRow(row);
    } else if (e.target.closest('.sheet-delete')) {
      row.querySelectorAll('select').forEach(el => el.tomselect?.destroy()); row.remove(); if (!tbody.rows.length) addRow(); recount(); refreshQueuePreviews();
    }
  });
  addButton?.addEventListener('click', () => { addRow(); refreshQueuePreviews(); tbody.lastElementChild?.querySelector('[data-field="po_id"]')?.tomselect?.focus(); });
  form?.addEventListener('submit', e => {
    [...tbody.rows].forEach(updateRow);
    const queuedValues = new Set();
    const bad = [...tbody.rows].find(row => {
      const supplierValues = [...row.querySelectorAll('.sheet-supplier')].map(supplierValue);
      const chosenSuppliers = supplierValues.filter(Boolean);
      const queue = row.querySelector('.cell-queue');
      const queueValue = queueNumber(queue.value);
      const division = row.querySelector('[data-field="product_division_id"]').value;
      const productionDate = row.querySelector('[data-field="production_date"]').value;
      const queueKey = `${division}:${productionDate.slice(0,7)}:${queueValue}`;
      const duplicateQueue = queuedValues.has(queueKey);
      const validQueue = Number.isInteger(queueValue) && queueValue >= 1 && queueValue <= 999;
      if (validQueue) queuedValues.add(queueKey);
      return row.classList.contains('sheet-invalid') || !chosenSuppliers.length
        || !validQueue || duplicateQueue;
    });
    if (bad) {
      e.preventDefault(); bad.scrollIntoView({behavior:'smooth',block:'center'});
      const rowNumber = [...tbody.rows].indexOf(bad) + 1;
      const supplierSelects = [...bad.querySelectorAll('.sheet-supplier')];
      const supplierValues = supplierSelects.map(supplierValue);
      const chosenSuppliers = supplierValues.filter(Boolean);
      const supplierInvalid = bad.classList.contains('sheet-invalid') || !chosenSuppliers.length;
      const supplierMessage = !chosenSuppliers.length
        ? 'Pilih minimal satu supplier.'
        : bad.classList.contains('sheet-invalid')
          ? 'Supplier tidak boleh dipilih lebih dari satu kali.'
          : '';
      alert(supplierInvalid
        ? `Baris ${rowNumber}: ${supplierMessage}`
        : `Baris ${rowNumber}: nomor antrean harus 001–999 dan tidak boleh duplikat di divisi/bulan yang sama.`);
      return;
    }
    // Laravel validation handles arrays with sequential keys after deleted rows.
    [...tbody.rows].forEach((row,i) => row.querySelectorAll('[name^="lots["]').forEach(el => {
      el.name = el.name.replace(/^lots\[\d+\]/,`lots[${i}]`);
    }));
  });
  if (Array.isArray(restored) && restored.length) restored.slice(0,50).forEach(addRow); 
  else addRow();
  refreshQueuePreviews();
}
