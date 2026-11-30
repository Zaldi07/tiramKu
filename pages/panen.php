<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('petani');
$pageTitle = 'Catatan Panen & Laporan — TiramKu';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main class="flex-1 p-4 lg:p-6 max-w-[1440px] w-full mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Catatan Panen &amp; Biological Efficiency</h1>
        <p class="text-xs text-slate-500 mt-0.5">Catat hasil panen harian per kloter baglog, pantau rasio Grade A/B/C, dan ekspor laporan CSV.</p>
      </div>
      <div class="flex gap-2.5">
        <a href="../api/panen.php?action=export_csv" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">Ekspor CSV</a>
        <button type="button" onclick="openPanenDrawer()" class="px-4 py-2 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold shadow-sm transition">+ Catat Panen Baru</button>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
      <div class="bg-white rounded-xl border border-slate-200 p-4"><p class="text-xs text-slate-500">Total Panen</p><p id="stTotalKg" class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">0 kg</p></div>
      <div class="bg-white rounded-xl border border-slate-200 p-4"><p class="text-xs text-slate-500">Grade A (Super)</p><p id="stGradeA" class="text-2xl font-bold text-emerald-600 mt-1 tabular-nums">0 kg</p></div>
      <div class="bg-white rounded-xl border border-slate-200 p-4"><p class="text-xs text-slate-500">Grade B / C</p><p id="stGradeBC" class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">0 / 0 kg</p></div>
      <div class="bg-white rounded-xl border border-slate-200 p-4"><p class="text-xs text-slate-500">Biological Efficiency</p><p id="stBePct" class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">0%</p></div>
    </div>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
            <tr>
              <th class="py-3 px-4">Tanggal</th>
              <th class="py-3 px-4">Batch &amp; Ruang</th>
              <th class="py-3 px-4 text-right">Berat (kg)</th>
              <th class="py-3 px-4">Grade</th>
              <th class="py-3 px-4">Catatan</th>
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody id="panenTableBody" class="divide-y divide-slate-100">
            <tr><td colspan="6" class="py-6 text-center text-slate-400">Memuat data panen...</td></tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</div>

<?php
require_once __DIR__ . '/../includes/drawer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
<script>
  let panenBatches = [];
  async function loadPanenPage() {
    try {
      const res = await apiFetch('../api/panen.php');
      const list = res.data.panen || [];
      panenBatches = res.data.batches || [];
      const st = res.data.stats;

      document.getElementById('stTotalKg').textContent = `${st.total_kg} kg`;
      document.getElementById('stGradeA').textContent = `${st.A_kg} kg (${st.A_pct}%)`;
      document.getElementById('stGradeBC').textContent = `${st.B_kg} / ${st.C_kg} kg`;
      document.getElementById('stBePct').textContent = `${st.be_pct}%`;

      const tb = document.getElementById('panenTableBody');
      if (!list.length) {
        tb.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada catatan panen.</td></tr>';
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
            <td class="py-3.5 px-4 text-right">
              <button onclick="deletePanen(${p.id_panen})" class="px-2.5 py-1.5 rounded-lg border border-red-200 bg-white text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
            </td>
          </tr>
        `;
      }).join('');
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  function openPanenDrawer() {
    const today = new Date().toISOString().slice(0, 10);
    const html = `
      <form onsubmit="submitPanen(event)" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Pilih Batch Baglog</label>
          <select name="id_batch" required class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm">
            ${panenBatches.map(b => `<option value="${b.id_batch}">${escapeHtml(b.kode_batch)} — ${escapeHtml(b.nama_ruang)}</option>`).join('')}
          </select>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Panen</label>
            <input type="date" name="tanggal_panen" required value="${today}" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Berat Bersih (kg)</label>
            <input type="number" step="0.01" min="0.1" name="berat_bersih_kg" required placeholder="12.50" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm tabular-nums" />
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Grade Kualitas</label>
          <select name="grade_kualitas" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm">
            <option value="A">Grade A — Tudung Super</option>
            <option value="B">Grade B — Standar Pasar</option>
            <option value="C">Grade C — Sortir / Olahan</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan</label>
          <textarea name="catatan" rows="2" placeholder="Kondisi jamur, waktu petik..." class="w-full p-3 rounded-lg bg-slate-50 border border-slate-200 text-sm"></textarea>
        </div>
        <div class="pt-3 border-t border-slate-200 flex gap-2">
          <button type="button" onclick="closeDrawer()" class="px-4 py-2.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
          <button type="submit" class="flex-1 py-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">Simpan Catatan Panen</button>
        </div>
      </form>
    `;
    openDrawer('Catat Hasil Panen Baru', html);
  }

  async function submitPanen(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    try {
      const res = await apiFetch('../api/panen.php', {
        method: 'POST',
        body: {
          action: 'create',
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
      const res = await apiFetch('../api/panen.php', { method: 'POST', body: { action: 'delete', id_panen: id } });
      showToast(res.message);
      loadPanenPage();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  document.addEventListener('DOMContentLoaded', loadPanenPage);
</script>
