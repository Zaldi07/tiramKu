const paketState = { rows: [], q: '' };

function renderPaketTable() {
  const tb = document.getElementById('paketTableBody');
  if (!tb) return;

  const rows = paketState.rows.filter(p => !paketState.q || p.nama_paket.toLowerCase().includes(paketState.q));

  if (!rows.length) {
    tb.innerHTML = tableMessageRow(6, 'Belum ada paket langganan.', 'package');
    refreshIcons();
    return;
  }

  tb.innerHTML = rows.map(p => {
    const canDelete = Number(p.jml_transaksi) === 0;
    return `
      <tr class="hover:bg-slate-50/70">
        <td class="py-3.5 px-4">
          <p class="font-semibold text-slate-900">${escapeHtml(p.nama_paket)}</p>
          <p class="text-xs text-slate-500 tabular-nums">${p.jml_transaksi} total transaksi</p>
        </td>
        <td class="py-3.5 px-4 text-right font-semibold text-slate-900 tabular-nums">${formatRupiah(p.harga_bulanan)}</td>
        <td class="py-3.5 px-4 text-right tabular-nums text-slate-700">${p.maks_ruang} ruang</td>
        <td class="py-3.5 px-4 text-right tabular-nums text-slate-700">${p.maks_perangkat} unit</td>
        <td class="py-3.5 px-4 text-right tabular-nums">${pill(`${p.jml_pelanggan} mitra`, Number(p.jml_pelanggan) > 0 ? 'emerald' : 'slate')}</td>
        <td class="py-3.5 px-4 text-right whitespace-nowrap">
          <div class="inline-flex gap-1.5">
            <button type="button" onclick='openPaketDrawer(${jsonAttr(p)})' class="w-20 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</button>
            ${canDelete ? `<button type="button" onclick="deletePaket(${p.id_paket}, '${escapeHtml(p.nama_paket)}')" class="w-20 h-8 inline-flex items-center justify-center rounded-lg border border-red-200 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>` : ''}
          </div>
        </td>
      </tr>
    `;
  }).join('');
  refreshIcons();
}

function openPaketDrawer(p = null) {
  const html = `
    <form onsubmit="submitPaket(event)" class="space-y-4">
      <input type="hidden" name="id_paket" value="${p ? p.id_paket : 0}" />
      <div>
        <label for="fNamaPaket" class="block text-xs font-semibold text-slate-700 mb-1">Nama Paket</label>
        <input id="fNamaPaket" type="text" name="nama_paket" required value="${p ? escapeHtml(p.nama_paket) : ''}" placeholder="Contoh: Pro Agritech" class="w-full h-10" />
      </div>
      <div>
        <label for="fHarga" class="block text-xs font-semibold text-slate-700 mb-1">Harga Bulanan (Rp)</label>
        <input id="fHarga" type="number" name="harga_bulanan" required min="1000" step="1000" value="${p ? p.harga_bulanan : 150000}" class="w-full h-10 tabular-nums" />
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label for="fMaksRuang" class="block text-xs font-semibold text-slate-700 mb-1">Maks. Ruang</label>
          <input id="fMaksRuang" type="number" name="maks_ruang" required min="1" value="${p ? p.maks_ruang : 1}" class="w-full h-10 tabular-nums" />
        </div>
        <div>
          <label for="fMaksPerangkat" class="block text-xs font-semibold text-slate-700 mb-1">Maks. TiramHub</label>
          <input id="fMaksPerangkat" type="number" name="maks_perangkat" required min="1" value="${p ? p.maks_perangkat : 1}" class="w-full h-10 tabular-nums" />
        </div>
      </div>
      <div class="pt-3 border-t border-slate-200 flex gap-2">
        <button type="button" onclick="closeDrawer()" class="h-10 px-4 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
        <button type="submit" class="flex-1 h-10 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">Simpan Paket</button>
      </div>
    </form>
  `;
  openDrawer(p ? 'Edit Paket' : 'Tambah Paket', html);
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
    loadPaketPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function deletePaket(idPaket, nama) {
  if (!confirm(`Hapus paket "${nama}"?`)) return;
  try {
    const res = await apiFetch('../api/admin_tenant.php', {
      method: 'POST',
      body: { action: 'delete_paket', id_paket: idPaket }
    });
    showToast(res.message);
    loadPaketPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function loadPaketPage() {
  const tb = document.getElementById('paketTableBody');
  if (!tb) return;
  if (!paketState.rows.length) tb.innerHTML = tableSkeletonRows(6, 3);

  try {
    const res = await apiFetch('../api/admin_tenant.php');
    paketState.rows = res.data.paket || [];
    renderPaketTable();
  } catch (err) {
    tb.innerHTML = tableMessageRow(6, err.message, 'alert-triangle');
    refreshIcons();
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (!document.getElementById('paketTableBody')) return;
  bindGlobalSearch(q => { paketState.q = q; renderPaketTable(); });
  loadPaketPage();
});
