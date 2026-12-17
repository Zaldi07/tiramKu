let panenBatches = [];
const panenState = { rows: [], stats: null, grade: 'all', batchId: 'all', q: '' };

function updatePanenSummaryCards() {
  let totalKg = 0;
  let aKg = 0;
  let bKg = 0;
  let cKg = 0;
  let bePct = 0;

  if (panenState.batchId === 'all' && panenState.stats) {
    const st = panenState.stats;
    totalKg = Number(st.total_kg) || 0;
    aKg = Number(st.A_kg) || 0;
    bKg = Number(st.B_kg) || 0;
    cKg = Number(st.C_kg) || 0;
    bePct = Number(st.be_pct) || 0;
  } else {
    const batchRows = panenState.rows.filter(p => String(p.id_batch) === String(panenState.batchId));
    for (const p of batchRows) {
      const kg = Number(p.berat_bersih_kg) || 0;
      totalKg += kg;
      if (p.grade_kualitas === 'A') aKg += kg;
      else if (p.grade_kualitas === 'B') bKg += kg;
      else if (p.grade_kualitas === 'C') cKg += kg;
    }
    totalKg = Math.round(totalKg * 100) / 100;
    aKg = Math.round(aKg * 100) / 100;
    bKg = Math.round(bKg * 100) / 100;
    cKg = Math.round(cKg * 100) / 100;

    const batchInfo = panenBatches.find(b => String(b.id_batch) === String(panenState.batchId)) || batchRows[0];
    const jmlBaglog = Number(batchInfo?.jumlah_baglog) || 0;
    bePct = jmlBaglog > 0 ? Math.round((totalKg / (jmlBaglog * 0.25)) * 1000) / 10 : 0;
  }

  const aPct = totalKg > 0 ? Math.round((aKg / totalKg) * 100) : 0;
  const bPct = totalKg > 0 ? Math.round((bKg / totalKg) * 100) : 0;
  const cPct = totalKg > 0 ? Math.max(0, 100 - aPct - bPct) : 0;

  document.getElementById('stTotalKg').textContent = `${totalKg} kg`;
  document.getElementById('stGradeA').textContent = `${aKg} kg (${aPct}%)`;
  document.getElementById('stGradeB').textContent = `${bKg} kg (${bPct}%)`;
  document.getElementById('stGradeC').textContent = `${cKg} kg (${cPct}%)`;
  document.getElementById('stBePct').textContent = `${bePct}%`;
}

function populateBatchFilter() {
  const sel = document.getElementById('panenBatchFilter');
  if (!sel) return;

  // Gabungkan batch aktif dan batch yang sudah punya riwayat panen
  const batchMap = new Map();
  for (const b of panenBatches) {
    batchMap.set(String(b.id_batch), `${b.kode_batch} — ${b.nama_ruang}`);
  }
  for (const p of panenState.rows) {
    if (!batchMap.has(String(p.id_batch))) {
      batchMap.set(String(p.id_batch), `${p.kode_batch} — ${p.nama_ruang}`);
    }
  }

  const prev = panenState.batchId;
  sel.innerHTML = '<option value="all">Semua Kloter Baglog</option>' +
    Array.from(batchMap.entries()).map(([id, label]) => `<option value="${id}">${escapeHtml(label)}</option>`).join('');
  sel.value = batchMap.has(prev) ? prev : 'all';
  panenState.batchId = sel.value;
}

function renderPanenTable() {
  const tb = document.getElementById('panenTableBody');
  if (!tb) return;

  const list = panenState.rows.filter(p => {
    if (panenState.batchId !== 'all' && String(p.id_batch) !== String(panenState.batchId)) return false;
    if (panenState.grade !== 'all' && p.grade_kualitas !== panenState.grade) return false;
    if (!panenState.q) return true;
    return [p.kode_batch, p.nama_ruang, p.catatan, p.tanggal_panen].join(' ').toLowerCase().includes(panenState.q);
  });

  if (!list.length) {
    tb.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada catatan panen yang sesuai.</td></tr>';
    return;
  }

  tb.innerHTML = list.map(p => {
    const gBadge = p.grade_kualitas === 'A'
      ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">Grade A</span>'
      : (p.grade_kualitas === 'B'
        ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-700">Grade B</span>'
        : '<span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-600">Grade C</span>');
    return `
      <tr class="hover:bg-slate-50/70">
        <td class="py-3.5 px-4 text-xs text-slate-600 tabular-nums">${escapeHtml(p.tanggal_panen)}</td>
        <td class="py-3.5 px-4">
          <p class="font-bold text-slate-900 tabular-nums">${escapeHtml(p.kode_batch)}</p>
          <p class="text-xs text-slate-500">${escapeHtml(p.nama_ruang)}</p>
        </td>
        <td class="py-3.5 px-4 text-right font-bold text-slate-900 tabular-nums">${Number(p.berat_bersih_kg).toFixed(2)} kg</td>
        <td class="py-3.5 px-4">${gBadge}</td>
        <td class="py-3.5 px-4 text-xs text-slate-600">${escapeHtml(p.catatan)}</td>
        <td class="py-3.5 px-4 text-right whitespace-nowrap">
          <div class="inline-flex gap-1.5">
            <button type="button" onclick='openPanenDrawer(${jsonAttr(p)})' class="w-20 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</button>
            <button type="button" onclick="deletePanen(${p.id_panen})" class="w-20 h-8 inline-flex items-center justify-center rounded-lg border border-red-200 bg-white text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
          </div>
        </td>
      </tr>
    `;
  }).join('');
}

async function loadPanenPage() {
  const tb = document.getElementById('panenTableBody');
  if (!tb) return;

  try {
    const res = await apiFetch('../api/panen.php');
    panenState.rows = res.data.panen || [];
    panenState.stats = res.data.stats || null;
    panenBatches = res.data.batches || [];

    populateBatchFilter();
    updatePanenSummaryCards();
    renderPanenTable();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function openPanenDrawer(p = null) {
  const today = new Date().toISOString().slice(0, 10);
  const html = `
    <form onsubmit="submitPanen(event)" class="space-y-4">
      <input type="hidden" name="id_panen" value="${p ? p.id_panen : 0}" />
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Batch Baglog</label>
        <select name="id_batch" required class="w-full h-10">
          ${panenBatches.map(b => `<option value="${b.id_batch}" ${p && Number(p.id_batch) === Number(b.id_batch) ? 'selected' : ''}>${escapeHtml(b.kode_batch)} — ${escapeHtml(b.nama_ruang)}</option>`).join('')}
        </select>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Panen</label>
          <input type="date" name="tanggal_panen" required value="${p ? escapeHtml(p.tanggal_panen) : today}" class="w-full h-10" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Berat Bersih (kg)</label>
          <input type="number" step="0.01" min="0.1" name="berat_bersih_kg" required value="${p ? Number(p.berat_bersih_kg) : ''}" placeholder="12.50" class="w-full h-10 tabular-nums" />
        </div>
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Grade Kualitas</label>
        <select name="grade_kualitas" class="w-full h-10">
          <option value="A" ${p && p.grade_kualitas === 'A' ? 'selected' : ''}>Grade A — Tudung Super</option>
          <option value="B" ${p && p.grade_kualitas === 'B' ? 'selected' : ''}>Grade B — Standar Pasar</option>
          <option value="C" ${p && p.grade_kualitas === 'C' ? 'selected' : ''}>Grade C — Sortir / Olahan</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
        <textarea name="catatan" rows="2" placeholder="Kondisi jamur, waktu petik..." class="w-full">${p ? escapeHtml(p.catatan) : ''}</textarea>
      </div>
      <div class="pt-3 border-t border-slate-200 grid grid-cols-2 gap-2">
        <button type="button" onclick="closeDrawer()" class="w-full h-10 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
        <button type="submit" class="w-full h-10 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">${p ? 'Simpan Perubahan' : 'Simpan Catatan'}</button>
      </div>
    </form>
  `;
  openDrawer(p ? 'Edit Catatan Panen' : 'Catat Hasil Panen Baru', html);
}

async function submitPanen(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  const idPanen = Number(fd.get('id_panen'));
  try {
    const res = await apiFetch('../api/panen.php', {
      method: 'POST',
      body: {
        action: idPanen > 0 ? 'update' : 'create',
        id_panen: idPanen,
        id_batch: Number(fd.get('id_batch')),
        tanggal_panen: fd.get('tanggal_panen'),
        berat_bersih_kg: Number(fd.get('berat_bersih_kg')),
        grade_kualitas: fd.get('grade_kualitas'),
        catatan: fd.get('catatan'),
      }
    });
    showToast(res.message);
    closeDrawer();
    loadPanenPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function deletePanen(id) {
  if (!confirm('Hapus catatan panen ini?')) return;
  try {
    const res = await apiFetch('../api/panen.php', {
      method: 'POST',
      body: { action: 'delete', id_panen: id }
    });
    showToast(res.message);
    loadPanenPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (!document.getElementById('panenTableBody')) return;

  const seg = document.getElementById('panenFilter');
  seg?.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-value]');
    if (!btn) return;
    panenState.grade = btn.dataset.value;
    setSegmented(seg, panenState.grade);
    renderPanenTable();
  });

  document.getElementById('panenBatchFilter')?.addEventListener('change', (e) => {
    panenState.batchId = e.target.value;
    updatePanenSummaryCards();
    renderPanenTable();
  });

  document.getElementById('panenSearchInput')?.addEventListener('input', debounce((e) => {
    panenState.q = e.target.value.trim().toLowerCase();
    renderPanenTable();
  }, 200));

  loadPanenPage();
});
