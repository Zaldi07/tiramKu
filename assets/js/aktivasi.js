function openBuktiDrawer(item) {
  const imgUrl = item.bukti_transfer && item.bukti_transfer !== '-'
    ? `../assets/uploads/bukti/${encodeURIComponent(item.bukti_transfer)}`
    : '';

  const html = `
    <div class="space-y-4">
      <dl class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2 text-sm">
        <div class="flex justify-between gap-3"><dt class="text-slate-500">Kode Invoice</dt><dd class="font-semibold tabular-nums text-right">${escapeHtml(item.kode_invoice)}</dd></div>
        <div class="flex justify-between gap-3"><dt class="text-slate-500">Mitra Kebun</dt><dd class="font-semibold text-right">${escapeHtml(item.nama_usaha)}</dd></div>
        <div class="flex justify-between gap-3"><dt class="text-slate-500">Pemilik</dt><dd class="text-right">${escapeHtml(item.nama_lengkap || '-')}<br><span class="text-xs text-slate-500 tabular-nums">${escapeHtml(item.no_hp || '-')}</span></dd></div>
        <div class="flex justify-between gap-3"><dt class="text-slate-500">Paket</dt><dd class="font-semibold text-emerald-700 text-right">${escapeHtml(item.nama_paket)}</dd></div>
        <div class="flex justify-between gap-3"><dt class="text-slate-500">Total Bayar</dt><dd class="font-bold text-slate-900 tabular-nums text-right">${formatRupiah(item.total_bayar)}</dd></div>
      </dl>

      <div>
        <p class="text-xs font-semibold text-slate-600 mb-2">Bukti Transfer</p>
        ${imgUrl ? `
          <a href="${imgUrl}" target="_blank" rel="noopener" class="block rounded-xl border border-slate-200 overflow-hidden bg-slate-100 min-h-[180px] flex items-center justify-center">
            <img src="${imgUrl}" alt="Bukti transfer ${escapeHtml(item.kode_invoice)}" class="max-h-80 object-contain"
              onerror="this.outerHTML='<div class=\\'p-6 text-center text-xs text-slate-500\\'>File <strong>${escapeHtml(item.bukti_transfer)}</strong> tidak ditemukan di assets/uploads/bukti/.</div>'" />
          </a>
          <p class="text-[11px] text-slate-500 mt-1.5">Klik gambar untuk membuka ukuran penuh.</p>
        ` : `<p class="text-sm text-slate-500 p-4 rounded-xl border border-dashed border-slate-300 text-center">Tidak ada lampiran bukti transfer.</p>`}
      </div>

      ${item.status_bayar === 'menunggu' ? `
        <div class="pt-4 border-t border-slate-200 flex flex-col-reverse sm:flex-row gap-2">
          <button type="button" onclick="verifikasiTenant(${item.id_langganan}, 'tolak')" class="h-10 px-4 rounded-lg border border-red-200 bg-white hover:bg-red-50 text-red-600 text-xs font-bold">Tolak</button>
          <button type="button" onclick="verifikasiTenant(${item.id_langganan}, 'acc')" class="flex-1 h-10 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold flex items-center justify-center gap-1.5">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
            <span>Konfirmasi Lunas &amp; Aktifkan</span>
          </button>
        </div>
      ` : ''}
    </div>
  `;
  openDrawer('Verifikasi Bukti Transfer', html, `Invoice ${item.kode_invoice}`);
}

async function verifikasiTenant(idLangganan, action) {
  const label = action === 'acc'
    ? 'Konfirmasi pembayaran lunas dan aktifkan mitra ini? Ruang awal dan 1 unit TiramHub akan dibuat otomatis.'
    : 'Tolak pendaftaran ini? Akun mitra akan dinonaktifkan.';
  if (!confirm(label)) return;
  try {
    const res = await apiFetch('../api/admin_tenant.php', {
      method: 'POST',
      body: { action, id_langganan: idLangganan }
    });
    showToast(res.message);
    closeDrawer();
    if (typeof window.pollDashboard === 'function') window.pollDashboard();
    if (typeof window.loadAktivasiPage === 'function') window.loadAktivasiPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

const aktivasiState = { rows: [], filter: 'menunggu', q: '', loadedOnce: false };

function renderAktivasiTable() {
  const tb = document.getElementById('trxTableBody');
  if (!tb) return;

  const cnt = aktivasiState.rows.filter(r => r.status_bayar === 'menunggu').length;
  const cntEl = document.getElementById('cntMenunggu');
  if (cntEl) cntEl.textContent = cnt ? `(${cnt})` : '';

  const rows = aktivasiState.rows.filter(t => {
    if (aktivasiState.filter !== 'all' && t.status_bayar !== aktivasiState.filter) return false;
    if (!aktivasiState.q) return true;
    return [t.kode_invoice, t.nama_usaha, t.nama_lengkap, t.username].join(' ').toLowerCase().includes(aktivasiState.q);
  });

  if (!rows.length) {
    const msg = aktivasiState.filter === 'menunggu' ? 'Tidak ada pembayaran yang menunggu verifikasi.' : 'Tidak ada transaksi yang cocok.';
    tb.innerHTML = tableMessageRow(5, msg, aktivasiState.filter === 'menunggu' ? 'check-circle-2' : 'search-x');
    refreshIcons();
    return;
  }

  tb.innerHTML = rows.map(t => {
    const badge = t.status_bayar === 'lunas'
      ? pill('Lunas', 'emerald', 'w-24')
      : (t.status_bayar === 'menunggu' ? pill('Menunggu', 'amber', 'w-24') : pill('Expired', 'red', 'w-24'));
    return `
      <tr class="hover:bg-slate-50/70">
        <td class="py-3.5 px-4">
          <p class="font-semibold text-slate-900 tabular-nums">${escapeHtml(t.kode_invoice)}</p>
          <p class="text-xs text-slate-500 tabular-nums">${formatTanggal(t.tgl_mulai)} – ${formatTanggal(t.tgl_berakhir)}</p>
        </td>
        <td class="py-3.5 px-4">
          <p class="font-semibold text-slate-800">${escapeHtml(t.nama_usaha)}</p>
          <p class="text-xs text-slate-500">${escapeHtml(t.nama_lengkap || '-')} · @${escapeHtml(t.username || '-')}</p>
        </td>
        <td class="py-3.5 px-4 tabular-nums">
          <p class="font-medium text-slate-800">${escapeHtml(t.nama_paket)}</p>
          <p class="text-xs text-slate-600 font-semibold">${formatRupiah(t.total_bayar)}</p>
        </td>
        <td class="py-3.5 px-4">${badge}</td>
        <td class="py-3.5 px-4 text-right whitespace-nowrap">
          <div class="inline-flex gap-1.5">
            <button type="button" onclick='openBuktiDrawer(${jsonAttr(t)})' class="w-24 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Lihat Bukti</button>
            ${t.status_bayar === 'menunggu' ? `<button type="button" onclick="verifikasiTenant(${t.id_langganan}, 'acc')" class="w-24 h-8 inline-flex items-center justify-center rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold">ACC</button>` : ''}
          </div>
        </td>
      </tr>
    `;
  }).join('');
  refreshIcons();
}

async function loadAktivasiPage() {
  const tb = document.getElementById('trxTableBody');
  if (!tb) return;
  if (!aktivasiState.rows.length) tb.innerHTML = tableSkeletonRows(5);

  try {
    const res = await apiFetch('../api/admin_tenant.php');
    aktivasiState.rows = res.data.transaksi || [];
    if (aktivasiState.filter === 'menunggu' && !aktivasiState.rows.some(r => r.status_bayar === 'menunggu') && !aktivasiState.loadedOnce) {
      aktivasiState.filter = 'all';
      setSegmented(document.getElementById('trxFilter'), 'all');
    }
    aktivasiState.loadedOnce = true;
    renderAktivasiTable();
  } catch (err) {
    tb.innerHTML = tableMessageRow(5, err.message, 'alert-triangle');
    refreshIcons();
  }
}
window.loadAktivasiPage = loadAktivasiPage;

document.addEventListener('DOMContentLoaded', () => {
  if (!document.getElementById('trxTableBody')) return;

  const seg = document.getElementById('trxFilter');
  seg?.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-value]');
    if (!btn) return;
    aktivasiState.filter = btn.dataset.value;
    setSegmented(seg, aktivasiState.filter);
    renderAktivasiTable();
  });

  document.getElementById('trxSearchInput')?.addEventListener('input', debounce((e) => {
    aktivasiState.q = e.target.value.trim().toLowerCase();
    renderAktivasiTable();
  }, 200));
  loadAktivasiPage();
});
