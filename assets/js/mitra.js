const mitraState = { rows: [], paket: [], filter: 'all', q: '' };

function statusAkunPill(status) {
  if (status === 'aktif') return pill('Aktif', 'emerald', 'w-24');
  if (status === 'pending') return pill('Pending', 'amber', 'w-24');
  return pill('Nonaktif', 'slate', 'w-24');
}

function paketBadge(namaPaket) {
  if (!namaPaket) return '<span class="text-xs text-slate-400">-</span>';
  const low = namaPaket.toLowerCase();
  if (low.includes('enterprise')) return pill(namaPaket, 'emerald');
  if (low.includes('pro')) return pill(namaPaket, 'sky');
  return pill(namaPaket, 'slate');
}

function masaAktifText(m) {
  if (!m.tgl_berakhir) return '<span class="text-xs text-slate-400">-</span>';
  const sisa = Number(m.sisa_hari);
  const colorCls = sisa < 0
    ? 'text-red-600 font-semibold'
    : (sisa <= 7 ? 'text-amber-700 font-semibold' : 'text-slate-700 font-medium');
  return `<span class="text-xs tabular-nums whitespace-nowrap ${colorCls}">s/d ${formatTanggal(m.tgl_berakhir)}</span>`;
}

function updateFilterCounts() {
  const counts = { all: mitraState.rows.length, aktif: 0, expiring: 0, pending: 0, nonaktif: 0 };
  for (const m of mitraState.rows) {
    if (counts[m.status_akun] !== undefined) counts[m.status_akun]++;
    if (m.status_akun === 'aktif' && m.sisa_hari !== null && Number(m.sisa_hari) <= 7) {
      counts.expiring++;
    }
  }
  document.querySelectorAll('#mitraFilter [data-value]').forEach(btn => {
    const val = btn.dataset.value;
    const span = btn.querySelector('.cnt');
    if (span) span.textContent = counts[val] > 0 ? counts[val] : '';
  });
}

function renderQuotaBar(used, max, fillClass = 'bg-emerald-500') {
  const u = Number(used) || 0;
  const m = Number(max) || 0;
  const pct = m > 0 ? Math.min(100, Math.round((u / m) * 100)) : 0;
  const isFull = m > 0 && u >= m;
  const barTone = isFull ? 'bg-amber-500' : fillClass;

  return `
    <div class="w-28 space-y-1">
      <div class="flex items-center justify-between text-xs tabular-nums">
        <span class="${isFull ? 'font-semibold text-amber-700' : 'font-medium text-slate-700'}">${u} / ${m || '–'}</span>
        <span class="text-[11px] text-slate-400">${m ? `${pct}%` : '–'}</span>
      </div>
      <div class="w-full h-1.5 rounded-full bg-slate-200 overflow-hidden">
        <div class="h-full rounded-full ${barTone} transition-all" style="width:${pct}%"></div>
      </div>
    </div>`;
}

function renderMitraTable() {
  const tb = document.getElementById('mitraTableBody');
  if (!tb) return;

  updateFilterCounts();

  const rows = mitraState.rows.filter(m => {
    if (mitraState.filter === 'expiring') {
      if (!(m.status_akun === 'aktif' && m.sisa_hari !== null && Number(m.sisa_hari) <= 7)) return false;
    } else if (mitraState.filter !== 'all' && m.status_akun !== mitraState.filter) {
      return false;
    }
    if (!mitraState.q) return true;
    return [m.nama_usaha, m.nama_lengkap, m.username, m.no_hp, m.nama_paket].join(' ').toLowerCase().includes(mitraState.q);
  });

  if (!rows.length) {
    tb.innerHTML = tableMessageRow(7, 'Tidak ada data mitra yang sesuai.', 'building-2');
    refreshIcons();
    return;
  }

  tb.innerHTML = rows.map(m => {
    const id = Number(m.id_tenant);
    return `
      <tr class="hover:bg-slate-50/70 transition-colors">
        <td class="py-3.5 px-4">
          <button type="button" data-action="detail" data-id="${id}" class="text-left group">
            <span class="block text-sm font-semibold text-slate-900 group-hover:text-emerald-700 transition-colors">${escapeHtml(m.nama_usaha)}</span>
            <span class="block text-xs text-slate-500 mt-0.5">${escapeHtml(m.nama_lengkap || '-')} · <span class="tabular-nums">${escapeHtml(m.no_hp || '-')}</span></span>
          </button>
        </td>
        <td class="py-3.5 px-4">${paketBadge(m.nama_paket)}</td>
        <td class="py-3.5 px-4">${masaAktifText(m)}</td>
        <td class="py-3.5 px-4">${renderQuotaBar(m.jml_ruang, m.maks_ruang, 'bg-emerald-500')}</td>
        <td class="py-3.5 px-4">${renderQuotaBar(m.jml_perangkat, m.maks_perangkat, 'bg-sky-500')}</td>
        <td class="py-3.5 px-4">${statusAkunPill(m.status_akun)}</td>
        <td class="py-3.5 px-4 text-right whitespace-nowrap">
          <div class="inline-flex items-center gap-1.5">
            <button type="button" data-action="detail" data-id="${id}"
              class="w-24 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 transition">
              Detail
            </button>
            ${m.status_akun === 'pending'
              ? `<a href="aktivasi.php" class="w-24 h-8 inline-flex items-center justify-center rounded-lg bg-amber-50 border border-amber-200 text-amber-800 hover:bg-amber-100 text-xs font-semibold transition">Verifikasi</a>`
              : `<button type="button" data-action="perpanjang" data-id="${id}" class="w-24 h-8 inline-flex items-center justify-center rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold transition">Perpanjang</button>`}
          </div>
        </td>
      </tr>
    `;
  }).join('');
  refreshIcons();
}

async function openMitraDetail(m) {
  openDrawer(
    m.nama_usaha,
    '<div class="space-y-3"><div class="skeleton h-20 w-full"></div><div class="skeleton h-28 w-full"></div></div>',
    `${m.nama_lengkap || '-'} · @${m.username || '-'}`
  );

  try {
    const res = await apiFetch(`../api/admin_tenant.php?view=mitra_detail&id_tenant=${m.id_tenant}`);
    const { ruang = [], perangkat = [], riwayat = [] } = res.data;
    const isAktif = m.status_akun === 'aktif';

    const ruangHtml = ruang.length
      ? `<ul class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">${ruang.map(r => `
          <li class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs bg-white">
            <div class="min-w-0">
              <p class="font-semibold text-slate-900 truncate">${escapeHtml(r.nama_ruang)}</p>
              <p class="text-slate-500 tabular-nums mt-0.5">${r.kapasitas_baglog} baglog · ${r.luas_m2} m² · ${r.jml_perangkat} TiramHub</p>
            </div>
            ${pill((r.mode_sistem || 'otomatis').toUpperCase(), r.mode_sistem === 'manual' ? 'amber' : 'emerald', 'w-24')}
          </li>`).join('')}</ul>`
      : '<p class="text-xs text-slate-500 py-2">Belum ada ruang terdaftar.</p>';

    const deviceHtml = perangkat.length
      ? `<ul class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">${perangkat.map(d => `
          <li class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs bg-white">
            <div class="min-w-0">
              <p class="font-semibold text-slate-900 tabular-nums">${escapeHtml(d.serial_number)}</p>
              <p class="text-slate-500 truncate mt-0.5">${escapeHtml(d.nama_ruang)} · <span class="tabular-nums">${escapeHtml(d.ip_address)}</span></p>
            </div>
            ${pill(d.status_koneksi === 'online' ? 'Online' : 'Offline', d.status_koneksi === 'online' ? 'emerald' : 'red', 'w-24')}
          </li>`).join('')}</ul>`
      : '<p class="text-xs text-slate-500 py-2">Belum ada TiramHub terdaftar.</p>';

    const riwayatHtml = riwayat.length
      ? `<ul class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">${riwayat.map(l => `
          <li class="px-3.5 py-2.5 flex items-center justify-between gap-3 text-xs bg-white">
            <div class="min-w-0">
              <p class="font-semibold text-slate-900 tabular-nums">${escapeHtml(l.kode_invoice)} · ${escapeHtml(l.nama_paket)}</p>
              <p class="text-slate-500 tabular-nums mt-0.5">${formatTanggal(l.tgl_mulai)} – ${formatTanggal(l.tgl_berakhir)}</p>
            </div>
            <div class="text-right tabular-nums shrink-0">
              <p class="font-semibold text-slate-900 mb-0.5">${formatRupiah(l.total_bayar)}</p>
              ${pill(l.status_bayar, l.status_bayar === 'lunas' ? 'emerald' : (l.status_bayar === 'menunggu' ? 'amber' : 'red'), 'w-24')}
            </div>
          </li>`).join('')}</ul>`
      : '<p class="text-xs text-slate-500 py-2">Belum ada riwayat invoice.</p>';

    document.getElementById('drawerBody').innerHTML = `
      <dl class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5 text-xs">
        <div class="flex justify-between gap-4"><dt class="text-slate-500 shrink-0">Alamat Kebun</dt><dd class="text-right text-slate-800 font-medium">${escapeHtml(m.alamat_kebun || '-')}</dd></div>
        <div class="flex justify-between gap-4"><dt class="text-slate-500 shrink-0">WhatsApp / HP</dt><dd class="tabular-nums font-medium text-slate-800">${escapeHtml(m.no_hp || '-')}</dd></div>
        <div class="flex justify-between gap-4 items-center"><dt class="text-slate-500 shrink-0">Paket</dt><dd>${paketBadge(m.nama_paket)}</dd></div>
        <div class="flex justify-between gap-4 items-center"><dt class="text-slate-500 shrink-0">Masa Aktif</dt><dd>${masaAktifText(m)}</dd></div>
        <div class="flex justify-between gap-4 items-center"><dt class="text-slate-500 shrink-0">Status Akun</dt><dd>${statusAkunPill(m.status_akun)}</dd></div>
      </dl>

      <div class="space-y-2">
        <h3 class="text-xs font-semibold text-slate-700">Ruang Budidaya (${ruang.length})</h3>
        ${ruangHtml}
      </div>

      <div class="space-y-2">
        <h3 class="text-xs font-semibold text-slate-700">Unit TiramHub (${perangkat.length})</h3>
        ${deviceHtml}
      </div>

      <div class="space-y-2">
        <h3 class="text-xs font-semibold text-slate-700">Riwayat Langganan</h3>
        ${riwayatHtml}
      </div>

      <div class="pt-4 border-t border-slate-200 grid ${m.status_akun !== 'pending' ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1'} gap-2">
        ${m.status_akun !== 'pending' ? `
          <button type="button" id="drawerToggleStatusBtn"
            class="w-full h-10 rounded-lg border text-xs font-semibold transition ${isAktif ? 'border-red-200 text-red-600 hover:bg-red-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50'}">
            ${isAktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun'}
          </button>` : ''}
        <button type="button" id="drawerPerpanjangBtn" class="w-full h-10 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold transition">
          Perpanjang Langganan
        </button>
      </div>
    `;

    document.getElementById('drawerPerpanjangBtn')?.addEventListener('click', () => openPerpanjangDrawer(m));
    document.getElementById('drawerToggleStatusBtn')?.addEventListener('click', () => toggleMitraStatus(m, !isAktif));
    refreshIcons();
  } catch (err) {
    document.getElementById('drawerBody').innerHTML = `<p class="text-sm text-red-600">${escapeHtml(err.message)}</p>`;
  }
}

function addDays(dateStr, days) {
  const d = new Date(dateStr + 'T00:00:00');
  d.setDate(d.getDate() + days);
  return d.toISOString().slice(0, 10);
}

function todayStr() {
  const d = new Date();
  return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
}

function openPerpanjangDrawer(m) {
  const paketList = mitraState.paket;
  const currentPaket = Number(m.id_paket) || Number(paketList[0]?.id_paket) || 0;

  const html = `
    <form id="perpanjangForm" class="space-y-4">
      <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs">
        <p class="text-sm font-semibold text-slate-900">${escapeHtml(m.nama_usaha)}</p>
        <p class="text-slate-500 mt-0.5 tabular-nums">Masa aktif saat ini: ${m.tgl_berakhir ? `s/d ${formatTanggal(m.tgl_berakhir)}` : '-'}</p>
      </div>
      <div>
        <label for="ppPaket" class="block text-xs font-semibold text-slate-700 mb-1">Paket Langganan</label>
        <select id="ppPaket" name="id_paket" class="w-full h-10 text-sm">
          ${paketList.map(p => `<option value="${p.id_paket}" data-harga="${p.harga_bulanan}" ${Number(p.id_paket) === currentPaket ? 'selected' : ''}>${escapeHtml(p.nama_paket)} · ${formatRupiah(p.harga_bulanan)}/bln</option>`).join('')}
        </select>
      </div>
      <div>
        <span class="block text-xs font-semibold text-slate-700 mb-1">Durasi</span>
        <div id="ppDurasi" class="inline-flex w-full p-1 gap-1 bg-slate-100 border border-slate-200 rounded-lg" role="group" aria-label="Durasi perpanjangan">
          ${[1, 3, 6, 12].map(b => `<button type="button" data-value="${b}" aria-pressed="${b === 1}" class="flex-1 h-7 rounded-md text-xs font-semibold transition ${b === 1 ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900'}">${b} bln</button>`).join('')}
        </div>
      </div>
      <dl class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50/60 text-xs space-y-1.5">
        <div class="flex justify-between"><dt class="text-slate-600">Mulai</dt><dd id="ppMulai" class="font-semibold text-slate-900 tabular-nums">-</dd></div>
        <div class="flex justify-between"><dt class="text-slate-600">Berakhir</dt><dd id="ppAkhir" class="font-semibold text-slate-900 tabular-nums">-</dd></div>
        <div class="flex justify-between pt-1.5 border-t border-emerald-200"><dt class="text-slate-700 font-semibold">Total</dt><dd id="ppTotal" class="text-sm font-bold text-emerald-800 tabular-nums">-</dd></div>
      </dl>
      <p class="text-xs text-slate-500">Invoice baru langsung dicatat <span class="font-semibold text-slate-700">lunas</span> dan akun mitra diaktifkan.</p>
      <div class="pt-3 border-t border-slate-200 grid grid-cols-2 gap-2">
        <button type="button" onclick="closeDrawer()" class="w-full h-10 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
        <button type="submit" class="w-full h-10 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">Simpan</button>
      </div>
    </form>
  `;
  openDrawer('Perpanjang Langganan', html, 'Buat invoice lunas baru');

  let bulan = 1;
  const form = document.getElementById('perpanjangForm');
  const seg = document.getElementById('ppDurasi');

  const recalc = () => {
    const harga = Number(form.id_paket.selectedOptions[0]?.dataset.harga || 0);
    const today = todayStr();
    const mulai = m.tgl_berakhir && m.tgl_berakhir >= today ? addDays(m.tgl_berakhir, 1) : today;
    document.getElementById('ppMulai').textContent = formatTanggal(mulai);
    document.getElementById('ppAkhir').textContent = formatTanggal(addDays(mulai, 30 * bulan));
    document.getElementById('ppTotal').textContent = formatRupiah(harga * bulan);
  };

  seg.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-value]');
    if (!btn) return;
    bulan = Number(btn.dataset.value);
    setSegmented(seg, btn.dataset.value);
    recalc();
  });
  form.id_paket.addEventListener('change', recalc);
  recalc();

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = form.querySelector('[type="submit"]');
    btn.disabled = true;
    try {
      const res = await apiFetch('../api/admin_tenant.php', {
        method: 'POST',
        body: { action: 'perpanjang', id_tenant: Number(m.id_tenant), id_paket: Number(form.id_paket.value), bulan }
      });
      showToast(res.message);
      closeDrawer();
      loadMitraPage();
    } catch (err) {
      showToast(err.message, 'error');
      btn.disabled = false;
    }
  });
}

async function toggleMitraStatus(m, makeActive) {
  const msg = makeActive
    ? `Aktifkan kembali akun ${m.nama_usaha}?`
    : `Nonaktifkan akun ${m.nama_usaha}? Petani tidak bisa login sampai diaktifkan lagi.`;
  if (!confirm(msg)) return;
  try {
    const res = await apiFetch('../api/admin_tenant.php', {
      method: 'POST',
      body: { action: 'toggle_tenant_status', id_tenant: Number(m.id_tenant), status_akun: makeActive ? 'aktif' : 'nonaktif' }
    });
    showToast(res.message);
    closeDrawer();
    loadMitraPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function loadMitraPage() {
  const tb = document.getElementById('mitraTableBody');
  if (!tb) return;
  if (!mitraState.rows.length) tb.innerHTML = tableSkeletonRows(7);

  try {
    const res = await apiFetch('../api/admin_tenant.php');
    mitraState.rows = res.data.tenants || [];
    mitraState.paket = res.data.paket || [];
    renderMitraTable();
  } catch (err) {
    tb.innerHTML = tableMessageRow(7, err.message, 'alert-triangle');
    refreshIcons();
  }
}

document.addEventListener('DOMContentLoaded', () => {
  const tb = document.getElementById('mitraTableBody');
  if (!tb) return;

  const seg = document.getElementById('mitraFilter');
  seg?.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-value]');
    if (!btn) return;
    mitraState.filter = btn.dataset.value;
    setSegmented(seg, mitraState.filter);
    renderMitraTable();
  });

  tb.addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-action]');
    if (!btn) return;
    const m = mitraState.rows.find(r => Number(r.id_tenant) === Number(btn.dataset.id));
    if (!m) return;
    if (btn.dataset.action === 'detail') openMitraDetail(m);
    if (btn.dataset.action === 'perpanjang') openPerpanjangDrawer(m);
  });

  document.getElementById('mitraSearchInput')?.addEventListener('input', debounce((e) => {
    mitraState.q = e.target.value.trim().toLowerCase();
    renderMitraTable();
  }, 200));

  loadMitraPage();
});
