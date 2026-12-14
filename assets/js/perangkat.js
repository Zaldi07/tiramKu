let cachedRooms = [];

function onChangeProvMitra(idTenant) {
  const ruangSelect = document.getElementById('provRuangSelect');
  const quotaHint = document.getElementById('provMitraQuotaHint');
  if (!ruangSelect) return;

  const tid = Number(idTenant);
  const filtered = cachedRooms.filter(r => Number(r.id_tenant) === tid);

  if (!tid || !filtered.length) {
    ruangSelect.innerHTML = '<option value="">-- Pilih mitra terlebih dahulu --</option>';
    ruangSelect.disabled = true;
    if (quotaHint) quotaHint.classList.add('hidden');
    return;
  }

  ruangSelect.disabled = false;
  ruangSelect.innerHTML = (filtered.length > 1 ? '<option value="">-- Pilih Ruang Kumbung --</option>' : '') +
    filtered.map(r => `<option value="${r.id_ruang}">${escapeHtml(r.nama_ruang)}</option>`).join('');

  if (quotaHint) {
    const info = filtered[0];
    const used = Number(info.used_devices) || 0;
    const max = Number(info.maks_perangkat) || 1;
    const isFull = used >= max;
    quotaHint.textContent = isFull
      ? `Kuota TiramHub ${info.nama_usaha} sudah penuh (${used}/${max} unit).`
      : `Kuota TiramHub ${info.nama_usaha}: ${used} / ${max} unit terpakai.`;
    quotaHint.className = `mt-1.5 text-xs ${isFull ? 'text-amber-700 font-semibold' : 'text-slate-500'}`;
    quotaHint.classList.remove('hidden');
  }
}

async function openProvisioningDrawer() {
  try {
    const res = await apiFetch('../api/perangkat.php');
    const rooms = res.data.rooms || [];
    cachedRooms = rooms;
    const quota = res.data.quota || null;
    const isPetani = window.TIRAMKU_ROLE === 'petani';
    const nextNum = String((res.data.perangkat?.length || 0) + 1).padStart(2, '0');
    const suggestedSn = `THUB-${nextNum}`;
    const autoKey = 'tk_live_' + Array.from(crypto.getRandomValues(new Uint8Array(16)))
      .map(b => b.toString(16).padStart(2, '0'))
      .join('');

    // Daftar mitra unik untuk dropdown Admin
    const mitraMap = new Map();
    for (const r of rooms) {
      if (!mitraMap.has(r.id_tenant)) {
        mitraMap.set(r.id_tenant, {
          id_tenant: r.id_tenant,
          nama_usaha: r.nama_usaha,
          used_devices: Number(r.used_devices) || 0,
          maks_perangkat: Number(r.maks_perangkat) || 1,
        });
      }
    }
    const mitraList = Array.from(mitraMap.values());

    const locationFieldsHtml = isPetani
      ? `
        <div>
          <label for="provRuangSelect" class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Ruang Kumbung</label>
          <select id="provRuangSelect" name="id_ruang" required class="w-full h-10">
            <option value="">-- Pilih Ruang Budidaya --</option>
            ${rooms.map(r => `<option value="${r.id_ruang}">${escapeHtml(r.nama_ruang)}</option>`).join('')}
          </select>
        </div>
      `
      : `
        <div>
          <label for="provMitraSelect" class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Mitra Kebun</label>
          <select id="provMitraSelect" required class="w-full h-10" onchange="onChangeProvMitra(this.value)">
            <option value="">-- Pilih Mitra Kebun --</option>
            ${mitraList.map(m => `<option value="${m.id_tenant}">${escapeHtml(m.nama_usaha)} (${m.used_devices}/${m.maks_perangkat} unit${m.used_devices >= m.maks_perangkat ? ' · Penuh' : ''})</option>`).join('')}
          </select>
          <p id="provMitraQuotaHint" class="hidden mt-1.5 text-xs text-slate-500"></p>
        </div>

        <div>
          <label for="provRuangSelect" class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Ruang Kumbung</label>
          <select id="provRuangSelect" name="id_ruang" required disabled class="w-full h-10">
            <option value="">-- Pilih mitra terlebih dahulu --</option>
          </select>
        </div>
      `;

    const html = `
      <form onsubmit="submitTambahPerangkat(event)" class="space-y-4">
        ${isPetani && quota ? `
          <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 flex items-center justify-between text-xs">
            <div>
              <p class="font-bold text-emerald-900">Kuota Perangkat (${escapeHtml(quota.nama_paket)})</p>
              <p class="text-emerald-700 mt-0.5">Hak aktivasi sesuai paket langganan aktif Anda.</p>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-white border border-emerald-200 font-bold text-emerald-800 tabular-nums">${quota.used} / ${quota.max} Unit</span>
          </div>
        ` : ''}

        ${locationFieldsHtml}

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Serial Number TiramHub (UNIQUE)</label>
          <input type="text" name="serial_number" required value="${suggestedSn}" placeholder="THUB-01" class="w-full h-10 uppercase font-mono" />
          <p class="text-[11px] text-slate-400 mt-1">Kode unik pada boks TiramHub (contoh: <code>THUB-01</code> atau <code>ESP32-TIRAM-01</code>).</p>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">API Key (Auto-Generated)</label>
          <div class="flex gap-2">
            <input type="text" id="provApiKeyInput" name="api_key" value="${autoKey}" readonly class="flex-1 h-10 font-mono text-xs" />
            <button type="button" onclick="copyText(document.getElementById('provApiKeyInput').value, 'API Key')" class="px-3 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Salin</button>
          </div>
        </div>

        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 text-xs">
          <p class="font-bold text-slate-800">Modul Bawaan TiramHub:</p>
          <p class="text-emerald-700 flex items-center gap-1.5"><i data-lucide="thermometer" class="w-3.5 h-3.5"></i> Sensor Iklim DHT22 (GPIO 4) · Sync 3 detik</p>
          <p class="text-emerald-700 flex items-center gap-1.5"><i data-lucide="cloud-rain" class="w-3.5 h-3.5"></i> Relay Pengabut / Mist (GPIO 26)</p>
          <p class="text-emerald-700 flex items-center gap-1.5"><i data-lucide="fan" class="w-3.5 h-3.5"></i> Relay Kipas Sirkulasi (GPIO 27)</p>
        </div>

        <div class="pt-3 border-t border-slate-200 flex gap-2">
          <button type="button" onclick="closeDrawer()" class="px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-600">Batal</button>
          <button type="submit" class="flex-1 py-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">${isPetani ? 'Aktifkan Unit TiramHub' : 'Simpan & Provisioning TiramHub'}</button>
        </div>
      </form>
    `;
    openDrawer(isPetani ? 'Aktifkan Unit TiramHub Baru' : 'Daftarkan Perangkat TiramHub Baru', html, 'Pusat kendali sensor iklim & aktuator kumbung');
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

function openPindahRuangDrawer(device, rooms) {
  const html = `
    <form onsubmit="submitPindahRuang(event)" class="space-y-4">
      <input type="hidden" name="id_perangkat" value="${device.id_perangkat}" />
      <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
        <p class="text-slate-500">Unit TiramHub</p>
        <p class="text-sm font-bold text-slate-900 tabular-nums">${escapeHtml(device.serial_number)}</p>
        <p class="text-slate-500">Lokasi saat ini: <strong>${escapeHtml(device.nama_ruang)}</strong></p>
      </div>
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pindahkan ke Ruang Kumbung</label>
        <select name="id_ruang_tujuan" required class="w-full h-10">
          ${rooms.map(r => `<option value="${r.id_ruang}" ${r.id_ruang == device.id_ruang ? 'selected' : ''}>${escapeHtml(r.nama_ruang)}</option>`).join('')}
        </select>
      </div>
      <div class="pt-3 border-t border-slate-200 flex gap-2">
        <button type="button" onclick="closeDrawer()" class="px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-600">Batal</button>
        <button type="submit" class="flex-1 py-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold">Simpan Relokasi Ruang</button>
      </div>
    </form>
  `;
  openDrawer('Pindah Ruang TiramHub', html, 'Relokasi unit kontroler antar kumbung milik Anda');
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

// Provisioning konfigurasi WiFi & API Key langsung ke memori NVS TiramHub lewat Web Serial API
function openUsbConfigDrawer(device) {
  const serialSupported = 'serial' in navigator;
  const defaultApiUrl = `${window.location.origin}${window.location.pathname.replace(/\/pages\/.*$/, '/api/iot_telemetry.php')}`;

  const html = `
    <form onsubmit="submitUsbConfig(event)" class="space-y-4">
      ${!serialSupported ? `
        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
          Browser ini belum mendukung <strong>Web Serial API</strong>. Gunakan <strong>Google Chrome / Microsoft Edge</strong> dan akses melalui <code>http://localhost</code> atau <code>https://</code>.
        </div>
      ` : ''}

      <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-1">
        <p class="text-slate-500">Target Unit TiramHub</p>
        <p class="text-sm font-bold text-slate-900 tabular-nums">${escapeHtml(device.serial_number)}</p>
        <p class="font-mono text-[11px] text-emerald-700 break-all">${escapeHtml(device.api_key)}</p>
      </div>

      <input type="hidden" name="serial_number" value="${escapeHtml(device.serial_number)}" />
      <input type="hidden" name="api_key" value="${escapeHtml(device.api_key)}" />

      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama WiFi Kebun (SSID)</label>
        <input type="text" name="ssid" required placeholder="Contoh: WiFi_Kumbung_Utara" class="w-full h-10" />
      </div>

      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password WiFi</label>
        <input type="password" name="pass" placeholder="Kosongkan jika WiFi tanpa password" class="w-full h-10" />
      </div>

      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">URL Server Telemetry</label>
        <input type="url" name="server_url" value="${escapeHtml(defaultApiUrl)}" required class="w-full h-10 text-xs font-mono" />
        <p class="text-[11px] text-slate-400 mt-1">Ganti <code>localhost</code> dengan IPv4 PC server (misal <code>192.168.1.3</code>) agar TiramHub bisa terhubung lewat WiFi.</p>
      </div>

      <div id="usbLogBox" class="hidden output-terminal space-y-1 max-h-36 overflow-y-auto"></div>

      <div class="pt-3 border-t border-slate-200 flex gap-2">
        <button type="button" onclick="closeDrawer()" class="px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-600">Tutup</button>
        <button type="submit" id="btnKirimUsb" ${!serialSupported ? 'disabled' : ''} class="flex-1 py-2.5 rounded-lg bg-brand hover:bg-brand-hover disabled:opacity-50 text-white text-xs font-bold flex items-center justify-center gap-1.5">
          <i data-lucide="usb" class="w-4 h-4"></i>
          <span>Hubungkan USB &amp; Kirim Config</span>
        </button>
      </div>
    </form>
  `;
  openDrawer('Konfigurasi TiramHub via USB', html, 'Web Serial Provisioning (115200 baud)');
}

async function submitUsbConfig(e) {
  e.preventDefault();
  if (!('serial' in navigator)) {
    showToast('Browser tidak mendukung Web Serial API.', 'error');
    return;
  }

  const fd = new FormData(e.target);
  const btn = document.getElementById('btnKirimUsb');
  const logBox = document.getElementById('usbLogBox');
  const appendLog = (msg) => {
    logBox.classList.remove('hidden');
    logBox.innerHTML += `<div>&gt; ${escapeHtml(msg)}</div>`;
    logBox.scrollTop = logBox.scrollHeight;
  };
  logBox.innerHTML = '';

  const sleep = (ms) => new Promise(r => setTimeout(r, ms));
  let port, writer, reader;

  try {
    btn.disabled = true;
    appendLog('Pilih port COM TiramHub pada popup browser...');
    port = await navigator.serial.requestPort();

    appendLog('Membuka koneksi serial (115200 baud)...');
    await port.open({ baudRate: 115200 });

    const encoder = new TextEncoder();
    writer = port.writable.getWriter();

    const commands = [
      `SET_SSID=${fd.get('ssid')}`,
      `SET_PASS=${fd.get('pass') || ''}`,
      `SET_URL=${fd.get('server_url')}`,
      `SET_SN=${fd.get('serial_number')}`,
      `SET_KEY=${fd.get('api_key')}`,
      'SAVE_CFG',
    ];

    appendLog('Mengirim konfigurasi WiFi & API Key ke TiramHub...');
    for (const cmd of commands) {
      await writer.write(encoder.encode(cmd + '\n'));
      await sleep(70);
    }

    appendLog('Menunggu konfirmasi penyimpanan...');
    const decoder = new TextDecoder();
    reader = port.readable.getReader();
    let buffer = '';
    let saved = false;
    const deadline = Date.now() + 3000;

    while (Date.now() < deadline) {
      const result = await Promise.race([
        reader.read(),
        sleep(500).then(() => ({ timeout: true })),
      ]);
      if (result.timeout) continue;
      if (result.done) break;
      buffer += decoder.decode(result.value, { stream: true });
      if (buffer.includes('OK_SAVED')) {
        saved = true;
        break;
      }
    }

    if (saved) {
      appendLog('OK_SAVED — Config tersimpan di NVS, TiramHub sedang restart.');
      showToast('Config berhasil dikirim ke TiramHub via USB.');
    } else {
      appendLog('Config terkirim. Pastikan firmware TiramHub sudah ter-upload.');
      showToast('Config dikirim. Periksa Serial Monitor jika belum terhubung.');
    }
  } catch (err) {
    if (err.name !== 'NotFoundError') {
      appendLog(`Error: ${err.message}`);
      showToast(err.message, 'error');
    }
  } finally {
    try { if (reader) { await reader.cancel(); reader.releaseLock(); } } catch (_) {}
    try { if (writer) { writer.releaseLock(); } } catch (_) {}
    try { if (port) { await port.close(); } } catch (_) {}
    btn.disabled = false;
  }
}

async function loadPerangkatPage() {
  const tb = document.getElementById('perangkatTableBody');
  if (!tb) return;

  try {
    const res = await apiFetch('../api/perangkat.php');
    const list = res.data.perangkat || [];
    cachedRooms = res.data.rooms || [];
    const q = res.data.quota;

    const subEl = document.getElementById('perangkatSubText');
    if (subEl && q) {
      subEl.textContent = `Paket ${q.nama_paket} · Terpakai ${q.used} dari maksimal ${q.max} unit TiramHub.`;
    }

    if (!list.length) {
      tb.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada unit TiramHub terdaftar. Klik tombol di kanan atas untuk mengaktifkan unit baru.</td></tr>';
      return;
    }

    tb.innerHTML = list.map(d => {
      const isOn = d.status_koneksi === 'online';
      return `
        <tr class="bg-white hover:bg-slate-50/70">
          <td class="py-3.5 px-4 font-bold text-slate-900 tabular-nums">${escapeHtml(d.serial_number)}</td>
          <td class="py-3.5 px-4">
            ${d.nama_usaha ? `<p class="font-semibold text-slate-800">${escapeHtml(d.nama_usaha)}</p>` : ''}
            <p class="text-xs text-slate-500">${escapeHtml(d.nama_ruang)}</p>
          </td>
          <td class="py-3.5 px-4 text-xs tabular-nums">
            <span class="font-mono text-slate-700">${escapeHtml(d.api_key.slice(0, 16))}...</span>
            <button type="button" onclick="copyText('${escapeHtml(d.api_key)}', 'API Key')" class="ml-1.5 text-emerald-600 font-semibold hover:underline">Salin</button>
            <p class="text-[11px] text-slate-400">${escapeHtml(d.ip_address)}</p>
          </td>
          <td class="py-3.5 px-4">
            ${isOn
              ? '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700"><span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Online</span>'
              : '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600"><span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>Offline</span>'}
          </td>
          <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
            <button type="button" onclick='openUsbConfigDrawer(${JSON.stringify(d).replace(/'/g, "&#39;")})' class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1">
              <i data-lucide="usb" class="w-3.5 h-3.5"></i>
              <span>Config USB</span>
            </button>
            ${window.TIRAMKU_ROLE === 'petani'
              ? `<button type="button" onclick='openPindahRuangDrawer(${JSON.stringify(d).replace(/'/g, "&#39;")}, cachedRooms)' class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold">Pindah Ruang</button>`
              : ''}
            <button type="button" onclick="hapusPerangkat(${d.id_perangkat}, '${escapeHtml(d.serial_number)}')" class="px-3 py-1.5 rounded-lg border border-red-200 bg-white hover:bg-red-50 text-red-600 text-xs font-semibold">Hapus</button>
          </td>
        </tr>
      `;
    }).join('');
    refreshIcons();
  } catch (err) {
    showToast(err.message, 'error');
  }
}
window.loadPerangkatPage = loadPerangkatPage;

async function hapusPerangkat(id, sn) {
  if (!confirm(`Hapus unit TiramHub ${sn} beserta riwayat sensornya?`)) return;
  try {
    const res = await apiFetch('../api/perangkat.php', {
      method: 'POST',
      body: { action: 'hapus_perangkat', id_perangkat: id }
    });
    showToast(res.message);
    loadPerangkatPage();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('perangkatTableBody')) {
    loadPerangkatPage();
  }
});
