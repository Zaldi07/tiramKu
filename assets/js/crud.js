/**
 * Shared CRUD & Right Slide-Over Drawer Actions (Admin & Petani)
 */

// ============================================================================
// ADMIN: Pratinjau Bukti Transfer & Verifikasi ACC / Tolak
// ============================================================================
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
          <button onclick="verifikasiTenant(${item.id_langganan}, 'tolak')" class="px-4 py-2.5 rounded-lg border border-red-200 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-bold">Tolak</button>
          <button onclick="verifikasiTenant(${item.id_langganan}, 'acc')" class="flex-1 py-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">✓ Konfirmasi Lunas (ACC &amp; Buat Ruang)</button>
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
    const res = await apiFetch('../api/admin_tenant.php', { method: 'POST', body: { action, id_langganan: idLangganan } });
    showToast(res.message);
    closeDrawer();
    if (typeof window.pollDashboard === 'function') window.pollDashboard();
    if (typeof window.loadAktivasiPage === 'function') window.loadAktivasiPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

// ============================================================================
// ADMIN: Drawer Provisioning Perangkat ESP32 Baru
// ============================================================================
async function openProvisioningDrawer() {
  try {
    const res = await apiFetch('../api/perangkat.php');
    const rooms = res.data.rooms || [];
    const autoKey = 'tk_live_' + Array.from(crypto.getRandomValues(new Uint8Array(16))).map(b => b.toString(16).padStart(2, '0')).join('');

    const html = `
      <form onsubmit="submitTambahPerangkat(event)" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Mitra &amp; Ruang Budidaya</label>
          <select name="id_ruang" required class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm focus:border-emerald-500 focus:bg-white outline-none">
            <option value="">-- Pilih Ruang Mitra Aktif --</option>
            ${rooms.map(r => `<option value="${r.id_ruang}">${escapeHtml(r.nama_usaha)} — ${escapeHtml(r.nama_ruang)} (Kuota: ${r.used_devices}/${r.maks_perangkat})</option>`).join('')}
          </select>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Serial Number ESP32 (UNIQUE)</label>
          <input type="text" name="serial_number" required placeholder="ESP32-TIRAM-02" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm uppercase focus:border-emerald-500 focus:bg-white outline-none" />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">API Key (Auto-Generated)</label>
          <div class="flex gap-2">
            <input type="text" id="provApiKeyInput" name="api_key" value="${autoKey}" readonly class="flex-1 h-10 px-3 rounded-lg bg-emerald-50 border border-emerald-300 text-xs font-mono text-emerald-800" />
            <button type="button" onclick="copyText(document.getElementById('provApiKeyInput').value, 'API Key')" class="px-3 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Salin</button>
          </div>
        </div>

        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1 text-xs">
          <p class="font-bold text-slate-800">Paket Hardware Bawaan (1 Transaksi DB):</p>
          <p class="text-emerald-700">☑ Sensor DHT22 (GPIO 4) · Telemetry POST 3 detik</p>
          <p class="text-emerald-700">☑ Relay Pengabut / Mist (GPIO 26)</p>
          <p class="text-emerald-700">☑ Relay Kipas Sirkulasi (GPIO 27)</p>
        </div>

        <div class="pt-3 border-t border-slate-200 flex gap-2">
          <button type="button" onclick="closeDrawer()" class="px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-600">Batal</button>
          <button type="submit" class="flex-1 py-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">Simpan &amp; Provisioning ESP32</button>
        </div>
      </form>
    `;
    openDrawer('Daftarkan Perangkat ESP32 Baru', html, 'Provisioning hardware & paket aktuator bawaan');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function submitTambahPerangkat(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  try {
    const res = await apiFetch('../api/perangkat.php', {
      method: 'POST',
      body: {
        action: 'tambah_perangkat',
        id_ruang: Number(fd.get('id_ruang')),
        serial_number: fd.get('serial_number'),
        api_key: fd.get('api_key'),
      },
    });
    showToast(res.message);
    closeDrawer();
    if (typeof window.pollDashboard === 'function') window.pollDashboard();
    if (typeof window.loadPerangkatPage === 'function') window.loadPerangkatPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

// ============================================================================
// PETANI: Drawer Pindah Ruang Perangkat IoT (Tervalidasi id_tenant)
// ============================================================================
function openPindahRuangDrawer(device, rooms) {
  const html = `
    <form onsubmit="submitPindahRuang(event)" class="space-y-4">
      <input type="hidden" name="id_perangkat" value="${device.id_perangkat}" />
      <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
        <p class="text-slate-500">Perangkat ESP32</p>
        <p class="text-sm font-bold text-slate-900 tabular-nums">${escapeHtml(device.serial_number)}</p>
        <p class="text-slate-500">Lokasi saat ini: <strong>${escapeHtml(device.nama_ruang)}</strong></p>
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pindahkan ke Ruang Kumbung</label>
        <select name="id_ruang_tujuan" required class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm focus:border-emerald-500 focus:bg-white outline-none">
          ${rooms.map(r => `<option value="${r.id_ruang}" ${r.id_ruang == device.id_ruang ? 'selected' : ''}>${escapeHtml(r.nama_ruang)}</option>`).join('')}
        </select>
      </div>
      <div class="pt-3 border-t border-slate-200 flex gap-2">
        <button type="button" onclick="closeDrawer()" class="px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-600">Batal</button>
        <button type="submit" class="flex-1 py-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">Simpan Relokasi Ruang</button>
      </div>
    </form>
  `;
  openDrawer('Pindah Ruang Perangkat IoT', html, 'Relokasi perangkat antar kumbung milik Anda');
}

async function submitPindahRuang(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  try {
    const res = await apiFetch('../api/perangkat.php', {
      method: 'POST',
      body: {
        action: 'pindah_ruang',
        id_perangkat: Number(fd.get('id_perangkat')),
        id_ruang_tujuan: Number(fd.get('id_ruang_tujuan')),
      },
    });
    showToast(res.message);
    closeDrawer();
    if (typeof window.loadPerangkatPage === 'function') window.loadPerangkatPage();
    if (typeof window.loadRuangPage === 'function') window.loadRuangPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}
