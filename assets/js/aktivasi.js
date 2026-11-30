function openBuktiDrawer(item) {
  const imgUrl = item.bukti_transfer && item.bukti_transfer !== '-'
    ? `../assets/uploads/bukti/${encodeURIComponent(item.bukti_transfer)}`
    : '';

  const html = `
    <div class="space-y-4">
      <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 text-sm">
        <div class="flex justify-between"><span class="text-slate-500">Kode Invoice</span><strong class="tabular-nums">${escapeHtml(item.kode_invoice)}</strong></div>
        <div class="flex justify-between"><span class="text-slate-500">Mitra Kebun</span><strong>${escapeHtml(item.nama_usaha)}</strong></div>
        <div class="flex justify-between"><span class="text-slate-500">Pemilik</span><span>${escapeHtml(item.nama_lengkap || '-')} (${escapeHtml(item.no_hp || '-')})</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Paket</span><span class="font-semibold text-emerald-700">${escapeHtml(item.nama_paket)}</span></div>
        <div class="flex justify-between"><span class="text-slate-500">Total Bayar</span><strong class="text-emerald-700 tabular-nums">${formatRupiah(item.total_bayar)}</strong></div>
      </div>

      <div>
        <p class="text-xs font-semibold text-slate-600 mb-2">Pratinjau Bukti Transfer</p>
        ${imgUrl ? `
          <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-100 min-h-[180px] flex items-center justify-center">
            <img src="${imgUrl}" alt="Bukti Transfer" class="max-h-72 object-contain"
              onerror="this.outerHTML='<div class=\\'p-6 text-center text-xs text-slate-500\\'>File gambar <strong>${escapeHtml(item.bukti_transfer)}</strong> belum tersedia di folder assets/uploads/bukti/.</div>'" />
          </div>
        ` : `<p class="text-xs text-slate-400">Tidak ada lampiran bukti transfer.</p>`}
      </div>

      ${item.status_bayar === 'menunggu' ? `
        <div class="pt-3 border-t border-slate-200 flex gap-2">
          <button type="button" onclick="verifikasiTenant(${item.id_langganan}, 'tolak')" class="px-4 py-2.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold">Tolak</button>
          <button type="button" onclick="verifikasiTenant(${item.id_langganan}, 'acc')" class="flex-1 py-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold flex items-center justify-center gap-1.5">
            <i data-lucide="check-circle-2" class="w-4 h-4"></i>
            <span>Konfirmasi Lunas (ACC &amp; Buat Ruang)</span>
          </button>
        </div>
      ` : ''}
    </div>
  `;
  openDrawer('Verifikasi Bukti Transfer', html, `Invoice ${item.kode_invoice}`);
}

async function verifikasiTenant(idLangganan, action) {
  const label = action === 'acc' ? 'Konfirmasi Lunas dan aktifkan mitra ini?' : 'Tolak pendaftaran mitra ini?';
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

async function loadAktivasiPage() {
  const tb = document.getElementById('trxTableBody');
  if (!tb) return;

  try {
    const res = await apiFetch('../api/admin_tenant.php');
    const trxs = res.data.transaksi || [];

    tb.innerHTML = trxs.map(t => {
      const badge = t.status_bayar === 'lunas'
        ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Lunas</span>'
        : (t.status_bayar === 'menunggu'
          ? '<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">Menunggu</span>'
          : '<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600">Expired</span>');
      return `
        <tr class="hover:bg-slate-50/70">
          <td class="py-3.5 px-4">
            <p class="font-bold text-slate-900 tabular-nums">${escapeHtml(t.kode_invoice)}</p>
            <p class="text-xs text-slate-400 tabular-nums">${escapeHtml(t.tgl_mulai)} s/d ${escapeHtml(t.tgl_berakhir)}</p>
          </td>
          <td class="py-3.5 px-4">
            <p class="font-semibold text-slate-800">${escapeHtml(t.nama_usaha)}</p>
            <p class="text-xs text-slate-500">${escapeHtml(t.nama_lengkap || '-')} (@${escapeHtml(t.username || '-')})</p>
          </td>
          <td class="py-3.5 px-4 tabular-nums">
            <p class="font-semibold text-slate-800">${escapeHtml(t.nama_paket)}</p>
            <p class="text-xs text-emerald-700 font-bold">${formatRupiah(t.total_bayar)}</p>
          </td>
          <td class="py-3.5 px-4">${badge}</td>
          <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
            <button type="button" onclick='openBuktiDrawer(${JSON.stringify(t).replace(/'/g, "&#39;")})' class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Lihat Bukti</button>
            ${t.status_bayar === 'menunggu' ? `<button type="button" onclick="verifikasiTenant(${t.id_langganan}, 'acc')" class="px-3 py-1.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold">ACC</button>` : ''}
          </td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada transaksi.</td></tr>';

    const pGrid = document.getElementById('paketGrid');
    if (pGrid) {
      pGrid.innerHTML = (res.data.paket || []).map(p => `
        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between">
              <h3 class="font-bold text-slate-900">${escapeHtml(p.nama_paket)}</h3>
              <span class="text-xs font-bold text-emerald-700 tabular-nums">${formatRupiah(p.harga_bulanan)}/bln</span>
            </div>
            <p class="text-xs text-slate-500 mt-2 tabular-nums">Kuota: <strong>${p.maks_ruang}</strong> Ruang · <strong>${p.maks_perangkat}</strong> TiramHub</p>
          </div>
          <button type="button" onclick='openPaketDrawer(${JSON.stringify(p).replace(/'/g, "&#39;")})' class="mt-4 w-full py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-100">Edit Paket</button>
        </div>
      `).join('');
    }
    refreshIcons();
  } catch (err) {
    showToast(err.message, 'error');
  }
}
window.loadAktivasiPage = loadAktivasiPage;

function openPaketDrawer(p = null) {
  const html = `
    <form onsubmit="submitPaket(event)" class="space-y-4">
      <input type="hidden" name="id_paket" value="${p ? p.id_paket : 0}" />
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Paket</label>
        <input type="text" name="nama_paket" required value="${p ? escapeHtml(p.nama_paket) : ''}" class="w-full h-10" />
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Harga Bulanan (Rp)</label>
        <input type="number" name="harga_bulanan" required min="1000" value="${p ? p.harga_bulanan : 150000}" class="w-full h-10 tabular-nums" />
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Maks Ruang</label>
          <input type="number" name="maks_ruang" required min="1" value="${p ? p.maks_ruang : 1}" class="w-full h-10 tabular-nums" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Maks Perangkat</label>
          <input type="number" name="maks_perangkat" required min="1" value="${p ? p.maks_perangkat : 1}" class="w-full h-10 tabular-nums" />
        </div>
      </div>
      <div class="pt-3 border-t border-slate-200 flex gap-2">
        <button type="button" onclick="closeDrawer()" class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
        <button type="submit" class="flex-1 py-2 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">Simpan Paket</button>
      </div>
    </form>
  `;
  openDrawer(p ? 'Edit Paket Langganan' : 'Tambah Paket Langganan', html);
}

async function submitPaket(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  try {
    const res = await apiFetch('../api/admin_tenant.php', {
      method: 'POST',
      body: {
        action: 'save_paket',
        id_paket: Number(fd.get('id_paket')),
        nama_paket: fd.get('nama_paket'),
        harga_bulanan: Number(fd.get('harga_bulanan')),
        maks_ruang: Number(fd.get('maks_ruang')),
        maks_perangkat: Number(fd.get('maks_perangkat')),
      }
    });
    showToast(res.message);
    closeDrawer();
    loadAktivasiPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('trxTableBody')) {
    loadAktivasiPage();
  }
});
