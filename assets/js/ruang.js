let allMyRooms = [];

async function loadRuangPage() {
  const grid = document.getElementById('ruangCardsGrid');
  if (!grid) return;

  try {
    const res = await apiFetch('../api/ruang.php');
    allMyRooms = res.data.ruang || [];
    const q = res.data.quota;
    const quotaEl = document.getElementById('ruangQuotaText');
    if (quotaEl && q) {
      quotaEl.textContent = `Paket ${q.nama_paket} · Terpakai ${q.used} dari maksimal ${q.max} ruang budidaya.`;
    }

    if (!allMyRooms.length) {
      grid.innerHTML = '<div class="col-span-2 bg-white p-8 rounded-xl border border-slate-200 text-center text-sm text-slate-400">Belum ada ruang budidaya.</div>';
      return;
    }

    grid.innerHTML = allMyRooms.map(r => {
      const isAuto = (r.mode_sistem || 'otomatis') === 'otomatis';
      return `
        <div class="bg-white rounded-xl border border-slate-200 shadow-card p-5 space-y-4">
          <div class="flex items-start justify-between gap-2">
            <div>
              <h2 class="text-base font-bold text-slate-900">${escapeHtml(r.nama_ruang)}</h2>
              <p class="text-xs text-slate-500 tabular-nums">Kapasitas ${Number(r.kapasitas_baglog).toLocaleString('id-ID')} baglog · Luas ${r.luas_m2} m²</p>
            </div>
            <div class="flex gap-1.5">
              <button type="button" onclick='openRuangDrawer(${JSON.stringify(r).replace(/'/g, "&#39;")})' class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</button>
              <button type="button" onclick="deleteRuang(${r.id_ruang}, '${escapeHtml(r.nama_ruang)}')" class="px-2.5 py-1.5 rounded-lg border border-red-200 bg-white text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
            </div>
          </div>

          <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-3 gap-2 text-xs tabular-nums">
            <div><p class="text-slate-500">Mode</p><p class="font-bold text-emerald-700 uppercase mt-0.5">${escapeHtml(r.mode_sistem || 'otomatis')}</p></div>
            <div><p class="text-slate-500">Ambang Suhu</p><p class="font-bold text-slate-900 mt-0.5">${r.suhu_min}–${r.suhu_max}°C</p></div>
            <div><p class="text-slate-500">Ambang Lembap</p><p class="font-bold text-slate-900 mt-0.5">${r.lembab_min}–${r.lembab_max}%</p></div>
          </div>

          <div class="flex items-center justify-between pt-1">
            <span class="text-xs font-semibold text-slate-600">Kontrol Mode Iklim:</span>
            <div class="inline-flex rounded-lg bg-slate-100 p-0.5 border border-slate-200">
              <button type="button" onclick="changeRuangMode(${r.id_ruang}, 'otomatis')" class="px-3 py-1 rounded-md text-xs font-semibold ${isAuto ? 'bg-brand text-white' : 'text-slate-600'}">Otomatis</button>
              <button type="button" onclick="changeRuangMode(${r.id_ruang}, 'manual')" class="px-3 py-1 rounded-md text-xs font-semibold ${!isAuto ? 'bg-brand text-white' : 'text-slate-600'}">Manual</button>
            </div>
          </div>

          <div class="border-t border-slate-100 pt-3 space-y-2">
            <p class="text-xs font-bold text-slate-700">Unit TiramHub &amp; Aktuator Terpasang:</p>
            ${(r.perangkat || []).length ? r.perangkat.map(d => `
              <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/70 space-y-2">
                <div class="flex items-center justify-between">
                  <span class="text-xs font-bold text-slate-900 tabular-nums">${escapeHtml(d.serial_number)} · <span class="${d.status_koneksi === 'online' ? 'text-emerald-600' : 'text-red-600'}">${d.status_koneksi.toUpperCase()}</span></span>
                  <button type="button" onclick='openPindahRuangDrawer(${JSON.stringify({ ...d, id_ruang: r.id_ruang, nama_ruang: r.nama_ruang }).replace(/'/g, "&#39;")}, allMyRooms)' class="text-[11px] font-semibold text-emerald-700 hover:underline inline-flex items-center gap-1">
                    <span>Pindah Ruang</span>
                    <i data-lucide="arrow-right" class="w-3 h-3"></i>
                  </button>
                </div>
                <div class="flex flex-wrap gap-2">
                  ${(d.aktuator || []).map(a => `
                    <button type="button" ${isAuto ? 'disabled' : ''} onclick="toggleRuangAktuator(${a.id_aktuator}, '${a.status === 'ON' ? 'OFF' : 'ON'}')"
                      class="px-3 py-1.5 rounded-lg text-xs font-semibold border transition ${isAuto ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed' : (a.status === 'ON' ? 'bg-brand text-white border-brand' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50')}">
                      ${escapeHtml(a.jenis.toUpperCase())}: ${a.status} ${isAuto ? '(Terkunci)' : ''}
                    </button>
                  `).join('')}
                </div>
              </div>
            `).join('') : '<p class="text-xs text-slate-400">Belum ada unit TiramHub di ruang ini.</p>'}
          </div>
        </div>
      `;
    }).join('');
    refreshIcons();
  } catch (err) {
    showToast(err.message, 'error');
  }
}
window.loadRuangPage = loadRuangPage;

function openRuangDrawer(r = null) {
  const inputClass = "w-full h-10 !px-3.5 rounded-lg bg-slate-100 border border-slate-200 text-sm text-slate-800 placeholder:text-slate-400 focus:bg-white focus:border-brand focus:outline-none transition";
  const html = `
    <form onsubmit="submitRuang(event)" class="space-y-4">
      <input type="hidden" name="id_ruang" value="${r ? r.id_ruang : 0}" />
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Ruang Kumbung</label>
        <input type="text" name="nama_ruang" required value="${r ? escapeHtml(r.nama_ruang) : ''}" placeholder="Kumbung Produksi A2" class="w-full h-10" />
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Kapasitas Baglog</label>
          <input type="number" name="kapasitas_baglog" required min="1" value="${r ? r.kapasitas_baglog : 500}" class="w-full h-10 tabular-nums" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Luas (m²)</label>
          <input type="number" step="0.1" name="luas_m2" required min="1" value="${r ? r.luas_m2 : 36}" class="w-full h-10 tabular-nums" />
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Suhu Min (°C)</label>
          <input type="number" step="0.1" name="suhu_min" required value="${r ? r.suhu_min : 24.0}" class="w-full h-10 tabular-nums" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Suhu Max (°C)</label>
          <input type="number" step="0.1" name="suhu_max" required value="${r ? r.suhu_max : 28.0}" class="w-full h-10 tabular-nums" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Kelembapan Min (%)</label>
          <input type="number" step="0.1" name="lembab_min" required value="${r ? r.lembab_min : 80.0}" class="w-full h-10 tabular-nums" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Kelembapan Max (%)</label>
          <input type="number" step="0.1" name="lembab_max" required value="${r ? r.lembab_max : 90.0}" class="w-full h-10 tabular-nums" />
        </div>
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan</label>
        <textarea name="keterangan" rows="2" class="w-full">${r ? escapeHtml(r.keterangan) : ''}</textarea>
      </div>
      <div class="pt-3 border-t border-slate-200 flex gap-2">
        <button type="button" onclick="closeDrawer()" class="px-4 py-2.5 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600">Batal</button>
        <button type="submit" class="flex-1 py-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">Simpan Ruang</button>
      </div>
    </form>
  `;
  openDrawer(r ? 'Edit Ruang & Ambang Iklim' : 'Tambah Ruang Budidaya', html);
}

async function submitRuang(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  const id = Number(fd.get('id_ruang'));
  try {
    const res = await apiFetch('../api/ruang.php', {
      method: 'POST',
      body: {
        action: id > 0 ? 'update' : 'create',
        id_ruang: id,
        nama_ruang: fd.get('nama_ruang'),
        kapasitas_baglog: Number(fd.get('kapasitas_baglog')),
        luas_m2: Number(fd.get('luas_m2')),
        suhu_min: Number(fd.get('suhu_min')),
        suhu_max: Number(fd.get('suhu_max')),
        lembab_min: Number(fd.get('lembab_min')),
        lembab_max: Number(fd.get('lembab_max')),
        keterangan: fd.get('keterangan'),
      }
    });
    showToast(res.message);
    closeDrawer();
    loadRuangPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function deleteRuang(id, nama) {
  if (!confirm(`Hapus ruang "${nama}"?`)) return;
  try {
    const res = await apiFetch('../api/ruang.php', {
      method: 'POST',
      body: { action: 'delete', id_ruang: id }
    });
    showToast(res.message);
    loadRuangPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function changeRuangMode(idRuang, mode) {
  try {
    const res = await apiFetch('../api/aktuator.php', {
      method: 'POST',
      body: { action: 'set_mode', id_ruang: idRuang, mode_sistem: mode }
    });
    showToast(res.message);
    loadRuangPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function toggleRuangAktuator(idAktuator, status) {
  try {
    const res = await apiFetch('../api/aktuator.php', {
      method: 'POST',
      body: { action: 'toggle', id_aktuator: idAktuator, status }
    });
    showToast(res.message);
    loadRuangPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('ruangCardsGrid')) {
    loadRuangPage();
  }
});
