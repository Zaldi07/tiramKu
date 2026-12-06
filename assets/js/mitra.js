const mitraState = { rows: [], paket: [], filter: 'all', q: '' };

function quotaBar(used, max) {
  const u = Number(used) || 0;
  const m = Number(max) || 0;
  const pct = m > 0 ? Math.min(100, Math.round((u / m) * 100)) : 0;
  const tone = m && u >= m ? 'bg-amber-500' : 'bg-emerald-500';
  return `
    <div class="flex items-center gap-2">
      <div class="w-16 h-1.5 rounded-full bg-slate-200 overflow-hidden"><div class="h-full ${tone}" style="width:${pct}%"></div></div>
      <span class="text-xs tabular-nums text-slate-600">${u}/${m || '–'}</span>
    </div>`;
}

function statusAkunPill(status) {
  if (status === 'aktif') return pill('Aktif', 'emerald', true);
  if (status === 'pending') return pill('Pending', 'amber', true);
  return pill('Nonaktif', 'slate', true);
}

function renderMitraTable() {
  const tb = document.getElementById('mitraTableBody');
  if (!tb) return;

  const aktifCount = mitraState.rows.filter(r => r.status_akun === 'aktif').length;
  const expCount = mitraState.rows.filter(r => r.status_akun === 'aktif' && r.sisa_hari !== null && Number(r.sisa_hari) <= 7).length;
  document.getElementById('mitraStatTotal').textContent = mitraState.rows.length;
  document.getElementById('mitraStatAktif').textContent = aktifCount;
  document.getElementById('mitraStatExpiring').textContent = expCount;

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
    tb.innerHTML = tableMessageRow(6, 'Tidak ada data mitra yang sesuai filter.', 'building-2');
    refreshIcons();
    return;
  }

  tb.innerHTML = rows.map(m => {
    const sisa = sisaHariLabel(m.sisa_hari);
    const isAktif = m.status_akun === 'aktif';
    return `
      <tr class="hover:bg-slate-50/70">
        <td class="py-3.5 px-4">
          <p class="font-semibold text-slate-900">${escapeHtml(m.nama_usaha)}</p>
          <p class="text-xs text-slate-500">${escapeHtml(m.nama_lengkap || '-')} · ${escapeHtml(m.no_hp || '-')}</p>
        </td>
        <td class="py-3.5 px-4">
          <p class="font-medium text-slate-800">${escapeHtml(m.nama_paket || 'Belum ada paket')}</p>
          <div class="mt-0.5 flex items-center gap-1.5">
            ${pill(sisa.text, sisa.tone)}
            ${m.tgl_berakhir ? `<span class="text-[11px] text-slate-400 tabular-nums">s/d ${formatTanggal(m.tgl_berakhir)}</span>` : ''}
          </div>
        </td>
        <td class="py-3.5 px-4">${quotaBar(m.jml_ruang, m.maks_ruang)}</td>
        <td class="py-3.5 px-4">${quotaBar(m.jml_perangkat, m.maks_perangkat)}</td>
        <td class="py-3.5 px-4">${statusAkunPill(m.status_akun)}</td>
        <td class="py-3.5 px-4 text-right whitespace-nowrap">
          <div class="inline-flex gap-1.5">
            <button type="button" onclick='openMitraDetail(${jsonAttr(m)})' class="h-8 px-2.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Detail</button>
            <button type="button" onclick='openPerpanjangDrawer(${jsonAttr(m)})' class="h-8 px-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold">Perpanjang</button>
            ${m.status_akun !== 'pending' ? `
              <button type="button" onclick="toggleMitraStatus(${m.id_tenant}, '${escapeHtml(m.nama_usaha)}', ${!isAktif})"
                class="h-8 px-2.5 rounded-lg border text-xs font-semibold ${isAktif ? 'border-red-200 text-red-600 hover:bg-red-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50'}">
                ${isAktif ? 'Nonaktifkan' : 'Aktifkan'}
              </button>` : ''}
          </div>
        </td>
      </tr>
    `;
  }).join('');
  refreshIcons();
}

async function openMitraDetail(m) {
  openDrawer(m.nama_usaha, '<div class="space-y-3"><div class="skeleton h-20 w-full"></div><div class="skeleton h-28 w-full"></div></div>', `${m.nama_lengkap || '-'} · @${m.username || '-'}`);

  try {
    const res = await apiFetch(`../api/admin_tenant.php?view=mitra_detail&id_tenant=${m.id_tenant}`);
    const { ruang = [], perangkat = [], riwayat = [] } = res.data;

    const ruangHtml = ruang.length
      ? ruang.map(r => `
          <div class="p-3 rounded-lg border border-slate-200 flex items-center justify-between text-xs">
            <div>
              <p class="font-semibold text-slate-900">${escapeHtml(r.nama_ruang)}</p>
              <p class="text-slate-500 tabular-nums">${r.kapasitas_baglog} baglog · ${r.luas_m2} m² · ${r.jml_perangkat} TiramHub</p>
            </div>
            ${pill((r.mode_sistem || 'otomatis').toUpperCase(), r.mode_sistem === 'manual' ? 'amber' : 'emerald')}
          </div>`).join('')
      : '<p class="text-xs text-slate-400">Belum ada ruang terdaftar.</p>';

    const deviceHtml = perangkat.length
      ? perangkat.map(d => `
          <div class="p-3 rounded-lg border border-slate-200 flex items-center justify-between text-xs">
            <div>
              <p class="font-semibold text-slate-900 tabular-nums">${escapeHtml(d.serial_number)}</p>
              <p class="text-slate-500">${escapeHtml(d.nama_ruang)} · ${escapeHtml(d.ip_address)}</p>
            </div>
            ${pill(d.status_koneksi === 'online' ? 'Online' : 'Offline', d.status_koneksi === 'online' ? 'emerald' : 'red', true)}
          </div>`).join('')
      : '<p class="text-xs text-slate-400">Belum ada TiramHub terdaftar.</p>';

    const riwayatHtml = riwayat.length
      ? riwayat.map(l => `
          <div class="py-2 flex items-center justify-between text-xs border-b border-slate-100 last:border-0">
            <div>
              <p class="font-semibold text-slate-800 tabular-nums">${escapeHtml(l.kode_invoice)} · ${escapeHtml(l.nama_paket)}</p>
              <p class="text-slate-500 tabular-nums">${formatTanggal(l.tgl_mulai)} – ${formatTanggal(l.tgl_berakhir)}</p>
            </div>
            <div class="text-right tabular-nums">
              <p class="font-semibold text-slate-900">${formatRupiah(l.total_bayar)}</p>
              ${pill(l.status_bayar, l.status_bayar === 'lunas' ? 'emerald' : (l.status_bayar === 'menunggu' ? 'amber' : 'red'))}
            </div>
          </div>`).join('')
      : '<p class="text-xs text-slate-400">Belum ada riwayat invoice.</p>';

    document.getElementById('drawerBody').innerHTML = `
      <dl class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
        <div class="flex justify-between gap-3"><dt class="text-slate-500">Alamat Kebun</dt><dd class="text-right text-slate-800 font-medium">${escapeHtml(m.alamat_kebun || '-')}</dd></div>
        <div class="flex justify-between gap-3"><dt class="text-slate-500">WhatsApp / HP</dt><dd class="tabular-nums font-medium text-slate-800">${escapeHtml(m.no_hp || '-')}</dd></div>
        <div class="flex justify-between gap-3"><dt class="text-slate-500">Status Akun</dt><dd>${statusAkunPill(m.status_akun)}</dd></div>
      </dl>

      <div class="space-y-2">
        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Ruang Budidaya (${ruang.length})</h3>
        <div class="space-y-2">${ruangHtml}</div>
      </div>

      <div class="space-y-2">
        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Unit TiramHub (${perangkat.length})</h3>
        <div class="space-y-2">${deviceHtml}</div>
      </div>

      <div class="space-y-1">
        <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Riwayat Langganan</h3>
        <div>${riwayatHtml}</div>
      </div>
    `;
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
      <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-sm">
        <p class="font-semibold text-slate-900">${escapeHtml(m.nama_usaha)}</p>
        <p class="text-xs text-slate-500 mt-0.5 tabular-nums">Masa aktif saat ini: ${m.tgl_berakhir ? formatTanggal(m.tgl_berakhir) : 'belum ada paket lunas'}</p>
      </div>
      <div>
        <label for="ppPaket" class="block text-xs font-semibold text-slate-700 mb-1">Paket Langganan</label>
        <select id="ppPaket" name="id_paket" class="w-full h-10">
          ${paketList.map(p => `<option value="${p.id_paket}" data-harga="${p.harga_bulanan}" ${Number(p.id_paket) === currentPaket ? 'selected' : ''}>${escapeHtml(p.nama_paket)} · ${formatRupiah(p.harga_bulanan)}/bln</option>`).join('')}
        </select>
      </div>
      <div>
        <span class="block text-xs font-semibold text-slate-700 mb-1">Durasi</span>
        <div id="ppDurasi" class="seg-group w-full" role="group" aria-label="Durasi perpanjangan">
          ${[1, 3, 6, 12].map(b => `<button type="button" class="seg-btn flex-1" data-value="${b}" aria-pressed="${b === 1}">${b} bln</button>`).join('')}
        </div>
      </div>
      <dl class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50/60 text-sm space-y-1.5">
        <div class="flex justify-between"><dt class="text-slate-600">Mulai</dt><dd id="ppMulai" class="font-semibold tabular-nums">-</dd></div>
        <div class="flex justify-between"><dt class="text-slate-600">Berakhir</dt><dd id="ppAkhir" class="font-semibold tabular-nums">-</dd></div>
        <div class="flex justify-between pt-1.5 border-t border-emerald-200"><dt class="text-slate-700 font-semibold">Total</dt><dd id="ppTotal" class="font-bold text-emerald-800 tabular-nums">-</dd></div>
      </dl>
      <p class="text-[11px] text-slate-500">Invoice baru langsung dicatat <strong>lunas</strong> dan akun mitra diaktifkan.</p>
      <div class="pt-3 border-t border-slate-200 flex gap-2">
        <button type="button" onclick="closeDrawer()" class="h-10 px-4 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
        <button type="submit" class="flex-1 h-10 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">Simpan Perpanjangan</button>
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
    const btn = e.target.closest('.seg-btn');
    if (!btn) return;
    bulan = Number(btn.dataset.value);
    setSegmented(seg, btn.dataset.value);
    recalc();
  });
  form.id_paket.addEventListener('change', recalc);
  recalc();

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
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
    }
  });
}

async function toggleMitraStatus(idTenant, namaUsaha, makeActive) {
  const msg = makeActive
    ? `Aktifkan kembali akun ${namaUsaha}?`
    : `Nonaktifkan akun ${namaUsaha}? Petani tidak bisa login sampai diaktifkan lagi.`;
  if (!confirm(msg)) return;
  try {
    const res = await apiFetch('../api/admin_tenant.php', {
      method: 'POST',
      body: { action: 'toggle_tenant_status', id_tenant: idTenant, status_akun: makeActive ? 'aktif' : 'nonaktif' }
    });
    showToast(res.message);
    loadMitraPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function loadMitraPage() {
  const tb = document.getElementById('mitraTableBody');
  if (!tb) return;
  if (!mitraState.rows.length) tb.innerHTML = tableSkeletonRows(6);

  try {
    const res = await apiFetch('../api/admin_tenant.php');
    mitraState.rows = res.data.tenants || [];
    mitraState.paket = res.data.paket || [];
    renderMitraTable();
  } catch (err) {
    tb.innerHTML = tableMessageRow(6, err.message, 'alert-triangle');
    refreshIcons();
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (!document.getElementById('mitraTableBody')) return;

  const seg = document.getElementById('mitraFilter');
  seg?.addEventListener('click', (e) => {
    const btn = e.target.closest('.seg-btn');
    if (!btn) return;
    mitraState.filter = btn.dataset.value;
    setSegmented(seg, mitraState.filter);
    renderMitraTable();
  });

  bindGlobalSearch(q => { mitraState.q = q; renderMitraTable(); });
  loadMitraPage();
});
