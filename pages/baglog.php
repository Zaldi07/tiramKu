<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('petani');
$pageTitle = 'Data Kloter Baglog — TiramKu';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main class="flex-1 p-4 lg:p-6 max-w-[1440px] w-full mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Manajemen Batch Baglog</h1>
        <p class="text-xs text-slate-500 mt-0.5">Pantau progres umur baglog, status produksi, dan peringatan otomatis H-7 mendekati tanggal afkir.</p>
      </div>
      <button type="button" onclick="openBaglogDrawer()" class="px-4 py-2 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold shadow-sm transition">+ Tambah Batch Baglog</button>
    </div>

    <div id="h7AlertBanner" class="hidden p-4 rounded-xl bg-amber-50 border border-amber-300 text-xs text-amber-900 font-medium"></div>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
            <tr>
              <th class="py-3 px-4">Kode Batch &amp; Ruang</th>
              <th class="py-3 px-4 text-right">Jumlah</th>
              <th class="py-3 px-4">Progres Umur</th>
              <th class="py-3 px-4">Tgl Masuk / Afkir</th>
              <th class="py-3 px-4">Status</th>
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody id="baglogTableBody" class="divide-y divide-slate-100">
            <tr><td colspan="6" class="py-6 text-center text-slate-400">Memuat data baglog...</td></tr>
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
  let baglogRooms = [];
  async function loadBaglogPage() {
    try {
      const res = await apiFetch('../api/baglog.php');
      const list = res.data.baglog || [];
      baglogRooms = res.data.rooms || [];

      const h7Items = list.filter(b => b.is_h7_warning);
      const banner = document.getElementById('h7AlertBanner');
      if (h7Items.length) {
        banner.innerHTML = `<strong>⚠ Peringatan Otomatis H-7 Afkir:</strong> ${h7Items.map(x => `${escapeHtml(x.kode_batch)} (${escapeHtml(x.nama_ruang)} — sisa ${Math.max(0, x.sisa_hari)} hari)`).join(', ')}.`;
        banner.classList.remove('hidden');
      } else {
        banner.classList.add('hidden');
      }

      const tb = document.getElementById('baglogTableBody');
      if (!list.length) {
        tb.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-slate-400">Belum ada batch baglog.</td></tr>';
        return;
      }

      tb.innerHTML = list.map(b => {
        const barColor = b.is_h7_warning ? 'bg-amber-500' : (b.status_batch === 'produktif' ? 'bg-emerald-600' : 'bg-sky-500');
        const badge = b.is_h7_warning
          ? `<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">⚠ H-${Math.max(0, b.sisa_hari)} Afkir</span>`
          : (b.status_batch === 'produktif'
            ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Produktif</span>'
            : (b.status_batch === 'inkubasi'
              ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-700">Inkubasi</span>'
              : '<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600">Afkir</span>'));

        return `
          <tr class="${b.is_h7_warning ? 'bg-amber-50/40' : 'hover:bg-slate-50/70'}">
            <td class="py-3.5 px-4">
              <p class="font-bold text-slate-900 tabular-nums">${escapeHtml(b.kode_batch)}</p>
              <p class="text-xs text-slate-500">${escapeHtml(b.nama_ruang)}</p>
            </td>
            <td class="py-3.5 px-4 text-right font-semibold tabular-nums">${Number(b.jumlah_baglog).toLocaleString('id-ID')}</td>
            <td class="py-3.5 px-4 w-48">
              <div class="flex justify-between text-[11px] text-slate-500 mb-1 tabular-nums"><span>Hari ${b.umur_hari}/${b.total_hari}</span><span>${b.progress_pct}%</span></div>
              <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden"><div class="h-full ${barColor} rounded-full" style="width:${b.progress_pct}%"></div></div>
            </td>
            <td class="py-3.5 px-4 text-xs text-slate-600 tabular-nums">${escapeHtml(b.tanggal_masuk)} → <strong class="${b.is_h7_warning ? 'text-amber-700' : 'text-slate-800'}">${escapeHtml(b.estimasi_akhir)}</strong></td>
            <td class="py-3.5 px-4">${badge}</td>
            <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
              <button onclick='openBaglogDrawer(${JSON.stringify(b).replace(/'/g, "&#39;")})' class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</button>
              <button onclick="deleteBaglog(${b.id_batch}, '${escapeHtml(b.kode_batch)}')" class="px-2.5 py-1.5 rounded-lg border border-red-200 bg-white text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
            </td>
          </tr>
        `;
      }).join('');
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  function openBaglogDrawer(b = null) {
    const today = new Date().toISOString().slice(0, 10);
    const defaultEnd = new Date(Date.now() + 120 * 86400000).toISOString().slice(0, 10);
    const html = `
      <form onsubmit="submitBaglog(event)" class="space-y-4">
        <input type="hidden" name="id_batch" value="${b ? b.id_batch : 0}" />
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Ruang Budidaya</label>
          <select name="id_ruang" required class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm">
            ${baglogRooms.map(r => `<option value="${r.id_ruang}" ${b && b.id_ruang == r.id_ruang ? 'selected' : ''}>${escapeHtml(r.nama_ruang)}</option>`).join('')}
          </select>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Batch (UNIQUE)</label>
            <input type="text" name="kode_batch" required value="${b ? escapeHtml(b.kode_batch) : 'BCH-' + new Date().getFullYear() + '-'}" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm uppercase" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Baglog</label>
            <input type="number" name="jumlah_baglog" required min="1" value="${b ? b.jumlah_baglog : 500}" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm tabular-nums" />
          </div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal Masuk</label>
            <input type="date" name="tanggal_masuk" required value="${b ? b.tanggal_masuk : today}" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Estimasi Akhir (Afkir)</label>
            <input type="date" name="estimasi_akhir" required value="${b ? b.estimasi_akhir : defaultEnd}" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm" />
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Status Batch</label>
          <select name="status_batch" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm">
            <option value="inkubasi" ${b && b.status_batch === 'inkubasi' ? 'selected' : ''}>Inkubasi</option>
            <option value="produktif" ${!b || b.status_batch === 'produktif' ? 'selected' : ''}>Produktif</option>
            <option value="afkir" ${b && b.status_batch === 'afkir' ? 'selected' : ''}>Afkir</option>
          </select>
        </div>
        <div class="pt-3 border-t border-slate-200 flex gap-2">
          <button type="button" onclick="closeDrawer()" class="px-4 py-2.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
          <button type="submit" class="flex-1 py-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">Simpan Batch</button>
        </div>
      </form>
    `;
    openDrawer(b ? 'Edit Batch Baglog' : 'Tambah Batch Baglog', html);
  }

  async function submitBaglog(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    const id = Number(fd.get('id_batch'));
    try {
      const res = await apiFetch('../api/baglog.php', {
        method: 'POST',
        body: {
          action: id > 0 ? 'update' : 'create',
          id_batch: id,
          id_ruang: Number(fd.get('id_ruang')),
          kode_batch: fd.get('kode_batch'),
          jumlah_baglog: Number(fd.get('jumlah_baglog')),
          tanggal_masuk: fd.get('tanggal_masuk'),
          estimasi_akhir: fd.get('estimasi_akhir'),
          status_batch: fd.get('status_batch'),
        }
      });
      showToast(res.message);
      closeDrawer();
      loadBaglogPage();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async function deleteBaglog(id, kode) {
    if (!confirm(`Hapus batch baglog ${kode}?`)) return;
    try {
      const res = await apiFetch('../api/baglog.php', { method: 'POST', body: { action: 'delete', id_batch: id } });
      showToast(res.message);
      loadBaglogPage();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  document.addEventListener('DOMContentLoaded', loadBaglogPage);
</script>
