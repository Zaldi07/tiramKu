<?php
// Halaman simulator virtual ESP32 (TiramHub) untuk demo / presentasi tanpa hardware fisik
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Simulator ESP32 (TiramHub) — TiramKu</title>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['"Inter"', 'system-ui', 'sans-serif'] },
          colors: {
            canvas: '#F8FAFC',
            brand: { DEFAULT: '#16A34A', hover: '#15803D', light: '#DCFCE7', dark: '#064E3B' },
          },
        },
      },
    };
  </script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="stylesheet" href="../assets/css/custom.css?v=<?= filemtime(__DIR__ . '/../assets/css/custom.css') ?>" />
</head>
<body class="bg-canvas text-slate-900 font-sans antialiased min-h-screen py-6 px-4 sm:px-6">
  <main class="max-w-2xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-2.5">
        <span class="w-9 h-9 rounded-lg bg-brand flex items-center justify-center text-white shrink-0">
          <i data-lucide="cpu" class="w-5 h-5"></i>
        </span>
        <div>
          <h1 class="text-xl font-bold text-slate-900">Simulator ESP32 (TiramHub)</h1>
          <p class="text-xs text-slate-500">Kirim data DHT22 virtual ke <code class="font-mono text-slate-700">/api/iot_telemetry.php</code> tiap 3 detik.</p>
        </div>
      </div>
      <a href="dashboard.php" class="h-9 px-3.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1.5 transition">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span>Ke Dashboard</span>
      </a>
    </div>

    <!-- Kredensial Perangkat -->
    <section class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
      <div class="flex items-center justify-between">
        <h2 class="text-sm font-bold text-slate-900">Identitas Perangkat</h2>
        <span id="simStatusBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">Berhenti</span>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
        <div>
          <label for="simSn" class="block text-xs font-semibold text-slate-700 mb-1.5">Serial Number</label>
          <input id="simSn" type="text" value="ESP32-TIRAM-01" class="w-full h-10 font-mono text-xs uppercase" />
        </div>
        <div>
          <label for="simKey" class="block text-xs font-semibold text-slate-700 mb-1.5">API Key</label>
          <input id="simKey" type="text" value="tk_live_98a7b6c5d4e3f2a10987654321fedcba" class="w-full h-10 font-mono text-xs" />
        </div>
      </div>
    </section>

    <!-- Kontrol Sensor DHT22 Virtual -->
    <section class="bg-white rounded-xl border border-slate-200 p-5 space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-bold text-slate-900">Sensor DHT22 Virtual</h2>
        <div class="flex flex-wrap gap-1.5">
          <button type="button" onclick="applyPreset(26.0, 85.0)" class="h-7 px-2.5 rounded-md border border-slate-200 bg-slate-50 hover:bg-slate-100 text-xs font-semibold text-slate-700">Ideal (26°C · 85%)</button>
          <button type="button" onclick="applyPreset(31.5, 74.0)" class="h-7 px-2.5 rounded-md border border-amber-200 bg-amber-50 hover:bg-amber-100 text-xs font-semibold text-amber-800">Panas &amp; Kering</button>
          <button type="button" onclick="applyPreset(22.5, 93.0)" class="h-7 px-2.5 rounded-md border border-sky-200 bg-sky-50 hover:bg-sky-100 text-xs font-semibold text-sky-800">Dingin &amp; Lembap</button>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
          <div class="flex items-center justify-between">
            <label for="simSuhuRange" class="text-xs font-semibold text-slate-700">Suhu Ruang</label>
            <span id="simSuhuVal" class="text-lg font-bold text-slate-900 tabular-nums">26.5°C</span>
          </div>
          <input id="simSuhuRange" type="range" min="18" max="38" step="0.5" value="26.5" class="w-full accent-emerald-600 cursor-pointer" oninput="syncSlider('suhu')" />
          <div class="flex justify-between text-[11px] text-slate-400 tabular-nums"><span>18°C</span><span>Target 24–28°C</span><span>38°C</span></div>
        </div>

        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2.5">
          <div class="flex items-center justify-between">
            <label for="simLembapRange" class="text-xs font-semibold text-slate-700">Kelembapan</label>
            <span id="simLembapVal" class="text-lg font-bold text-slate-900 tabular-nums">84.0%</span>
          </div>
          <input id="simLembapRange" type="range" min="50" max="99" step="0.5" value="84.0" class="w-full accent-emerald-600 cursor-pointer" oninput="syncSlider('lembap')" />
          <div class="flex justify-between text-[11px] text-slate-400 tabular-nums"><span>50%</span><span>Target 80–90%</span><span>99%</span></div>
        </div>
      </div>

      <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer select-none">
        <input id="simJitter" type="checkbox" checked class="w-4 h-4 rounded" />
        <span>Tambahkan variasi acak kecil (±0.3) agar grafik terlihat hidup</span>
      </label>

      <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
        <button type="button" id="simToggleBtn" onclick="toggleSimulation()" class="flex-1 h-10 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 transition">
          <i data-lucide="play" class="w-4 h-4"></i>
          <span>Mulai Simulasi Otomatis (3 dtk)</span>
        </button>
        <button type="button" onclick="sendTelemetryOnce()" class="h-10 px-4 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 inline-flex items-center justify-center gap-1.5 transition">
          <i data-lucide="send" class="w-4 h-4"></i>
          <span>Kirim Sekali</span>
        </button>
      </div>
    </section>

    <!-- Status Relay Balasan dari Server -->
    <section class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center justify-between">
        <div>
          <p class="text-xs text-slate-500">Relay Pengabut (GPIO 26)</p>
          <p id="relayMistText" class="text-base font-bold text-slate-900 mt-0.5 tabular-nums">OFF</p>
        </div>
        <span id="relayMistBadge" class="w-20 h-7 inline-flex items-center justify-center rounded-full text-xs font-semibold bg-slate-100 text-slate-600">OFF</span>
      </div>
      <div class="bg-white rounded-xl border border-slate-200 p-4 flex items-center justify-between">
        <div>
          <p class="text-xs text-slate-500">Relay Kipas (GPIO 27)</p>
          <p id="relayKipasText" class="text-base font-bold text-slate-900 mt-0.5 tabular-nums">OFF</p>
        </div>
        <span id="relayKipasBadge" class="w-20 h-7 inline-flex items-center justify-center rounded-full text-xs font-semibold bg-slate-100 text-slate-600">OFF</span>
      </div>
    </section>

    <!-- Log Pengiriman -->
    <section class="bg-white rounded-xl border border-slate-200 p-4 space-y-2">
      <div class="flex items-center justify-between">
        <h2 class="text-xs font-bold text-slate-700">Log Telemetri</h2>
        <button type="button" onclick="document.getElementById('simLog').innerHTML = ''" class="text-xs font-semibold text-slate-500 hover:text-slate-900">Bersihkan</button>
      </div>
      <div id="simLog" class="output-terminal h-40 overflow-y-auto space-y-1">
        <p class="text-slate-400">Siap mengirim telemetri ke server...</p>
      </div>
    </section>
  </main>

  <script>
    let simTimer = null;

    function syncSlider(type) {
      if (type === 'suhu') {
        const v = Number(document.getElementById('simSuhuRange').value).toFixed(1);
        document.getElementById('simSuhuVal').textContent = `${v}°C`;
      } else {
        const v = Number(document.getElementById('simLembapRange').value).toFixed(1);
        document.getElementById('simLembapVal').textContent = `${v}%`;
      }
    }

    function applyPreset(suhu, lembap) {
      document.getElementById('simSuhuRange').value = suhu;
      document.getElementById('simLembapRange').value = lembap;
      syncSlider('suhu');
      syncSlider('lembap');
      sendTelemetryOnce();
    }

    function appendLog(msg, isErr = false) {
      const box = document.getElementById('simLog');
      const time = new Date().toLocaleTimeString('id-ID', { hour12: false });
      const line = document.createElement('p');
      line.className = isErr ? 'text-red-400' : 'text-emerald-300';
      line.textContent = `[${time}] ${msg}`;
      box.prepend(line);
      while (box.children.length > 30) box.lastChild.remove();
    }

    function setRelayUI(prefix, isOn) {
      const txt = document.getElementById(`${prefix}Text`);
      const badge = document.getElementById(`${prefix}Badge`);
      txt.textContent = isOn ? 'ON' : 'OFF';
      badge.textContent = isOn ? 'ON' : 'OFF';
      badge.className = isOn
        ? 'w-20 h-7 inline-flex items-center justify-center rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700'
        : 'w-20 h-7 inline-flex items-center justify-center rounded-full text-xs font-semibold bg-slate-100 text-slate-600';
    }

    async function sendTelemetryOnce() {
      const sn = document.getElementById('simSn').value.trim();
      const key = document.getElementById('simKey').value.trim();
      let suhu = Number(document.getElementById('simSuhuRange').value);
      let lembap = Number(document.getElementById('simLembapRange').value);

      if (document.getElementById('simJitter').checked) {
        suhu = Math.round((suhu + (Math.random() - 0.5) * 0.6) * 10) / 10;
        lembap = Math.round((lembap + (Math.random() - 0.5) * 0.6) * 10) / 10;
      }

      try {
        const body = new URLSearchParams({ serial_number: sn, api_key: key, suhu: suhu.toFixed(1), kelembapan: lembap.toFixed(1) });
        const res = await fetch('../api/iot_telemetry.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body
        });
        const text = (await res.text()).trim();
        if (!res.ok || text.startsWith('ERR_')) {
          appendLog(`Gagal (${res.status}): ${text}`, true);
          return;
        }
        const [mistBit, kipasBit] = text.split(',').map(Number);
        setRelayUI('relayMist', mistBit === 1);
        setRelayUI('relayKipas', kipasBit === 1);
        appendLog(`POST Suhu=${suhu.toFixed(1)}°C, Lembap=${lembap.toFixed(1)}% -> Balasan: ${text} (Mist=${mistBit ? 'ON' : 'OFF'}, Kipas=${kipasBit ? 'ON' : 'OFF'})`);
      } catch (err) {
        appendLog(`Koneksi gagal: ${err.message}`, true);
      }
    }

    function toggleSimulation() {
      const btn = document.getElementById('simToggleBtn');
      const badge = document.getElementById('simStatusBadge');
      if (simTimer) {
        clearInterval(simTimer);
        simTimer = null;
        btn.innerHTML = '<i data-lucide="play" class="w-4 h-4"></i><span>Mulai Simulasi Otomatis (3 dtk)</span>';
        btn.className = 'flex-1 h-10 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 transition';
        badge.textContent = 'Berhenti';
        badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700';
      } else {
        sendTelemetryOnce();
        simTimer = setInterval(sendTelemetryOnce, 3000);
        btn.innerHTML = '<i data-lucide="square" class="w-4 h-4"></i><span>Hentikan Simulasi</span>';
        btn.className = 'flex-1 h-10 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-bold inline-flex items-center justify-center gap-1.5 transition';
        badge.textContent = 'Berjalan';
        badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700';
      }
      if (window.lucide) window.lucide.createIcons();
    }

    document.addEventListener('DOMContentLoaded', () => {
      if (window.lucide) window.lucide.createIcons();
    });
  </script>
</body>
</html>
