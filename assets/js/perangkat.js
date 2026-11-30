let cachedRooms = [];

async function openProvisioningDrawer() {
  try {
    const res = await apiFetch('../api/perangkat.php');
    const rooms = res.data.rooms || [];
    const autoKey = 'tk_live_' + Array.from(crypto.getRandomValues(new Uint8Array(16)))
      .map(b => b.toString(16).padStart(2, '0'))
      .join('');

    const html = `
      <form onsubmit="submitTambahPerangkat(event)" class="space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pilih Mitra &amp; Ruang Budidaya</label>
          <select name="id_ruang" required class="w-full h-10">
            <option value="">-- Pilih Ruang Mitra Aktif --</option>
            ${rooms.map(r => `<option value="${r.id_ruang}">${escapeHtml(r.nama_usaha)} — ${escapeHtml(r.nama_ruang)} (Kuota: ${r.used_devices}/${r.maks_perangkat})</option>`).join('')}
          </select>
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">Serial Number ESP32 (UNIQUE)</label>
          <input type="text" name="serial_number" required placeholder="ESP32-TIRAM-02" class="w-full h-10 uppercase" />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1.5">API Key (Auto-Generated)</label>
          <div class="flex gap-2">
            <input type="text" id="provApiKeyInput" name="api_key" value="${autoKey}" readonly class="flex-1 h-10 font-mono text-xs" />
            <button type="button" onclick="copyText(document.getElementById('provApiKeyInput').value, 'API Key')" class="px-3 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50">Salin</button>
          </div>
        </div>

        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5 text-xs">
          <p class="font-bold text-slate-800">Konfigurasi Pin Bawaan:</p>
          <p class="text-emerald-700 flex items-center gap-1.5"><i data-lucide="thermometer" class="w-3.5 h-3.5"></i> Sensor DHT22 (GPIO 4) · Telemetry 3 detik</p>
          <p class="text-emerald-700 flex items-center gap-1.5"><i data-lucide="cloud-rain" class="w-3.5 h-3.5"></i> Relay Pengabut / Mist (GPIO 26)</p>
          <p class="text-emerald-700 flex items-center gap-1.5"><i data-lucide="fan" class="w-3.5 h-3.5"></i> Relay Kipas Sirkulasi (GPIO 27)</p>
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

// Provisioning konfigurasi WiFi & API Key langsung ke NVS ESP32 lewat Web Serial API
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
        <p class="text-slate-500">Target Perangkat</p>
        <p class="text-sm font-bold text-slate-900 tabular-nums">${escapeHtml(device.serial_number)}</p>
        <p class="font-mono text-[11px] text-emerald-700 break-all">${escapeHtml(device.api_key)}</p>
      </div>

      <input type="hidden" name="serial_number" value="${escapeHtml(device.serial_number)}" />
      <input type="hidden" name="api_key" value="${escapeHtml(device.api_key)}" />

      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama WiFi (SSID)</label>
        <input type="text" name="ssid" required placeholder="Contoh: WiFi_Kumbung_Utara" class="w-full h-10" />
      </div>

      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Password WiFi</label>
        <input type="password" name="pass" placeholder="Kosongkan jika WiFi tanpa password" class="w-full h-10" />
      </div>

      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">URL Server Telemetry</label>
        <input type="url" name="server_url" value="${escapeHtml(defaultApiUrl)}" required class="w-full h-10 text-xs font-mono" />
        <p class="text-[11px] text-slate-400 mt-1">Ganti <code>localhost</code> dengan IPv4 PC server (misal <code>192.168.1.10</code>) agar ESP32 bisa terhubung lewat WiFi.</p>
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
  openDrawer('Kirim Config ESP32 via USB', html, 'Web Serial Provisioning (115200 baud)');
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
    appendLog('Pilih port COM ESP32 pada popup browser...');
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

    appendLog('Mengirim konfigurasi WiFi & API Key...');
    for (const cmd of commands) {
      await writer.write(encoder.encode(cmd + '\n'));
      await sleep(70);
    }

    appendLog('Menunggu konfirmasi penyimpanan dari ESP32...');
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
      appendLog('OK_SAVED — Config tersimpan di NVS, ESP32 sedang restart.');
      showToast('Config berhasil dikirim ke ESP32 via USB.');
    } else {
      appendLog('Config terkirim. Pastikan firmware mendukung provisioning serial.');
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

    if (!list.length) {
      tb.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-slate-400">Belum ada perangkat ESP32 terdaftar.</td></tr>';
      return;
    }

    tb.innerHTML = list.map(d => {
      const isOn = d.status_koneksi === 'online';
      return `
        <tr class="${isOn ? 'hover:bg-slate-50/70' : 'bg-red-50/40'}">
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
              : `<button type="button" onclick="hapusPerangkat(${d.id_perangkat}, '${escapeHtml(d.serial_number)}')" class="px-3 py-1.5 rounded-lg border border-red-200 bg-white hover:bg-red-50 text-red-600 text-xs font-semibold">Hapus</button>`}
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
  if (!confirm(`Hapus perangkat ${sn} beserta riwayat sensornya?`)) return;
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
