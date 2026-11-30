<?php
require_once __DIR__ . '/../config/session_guard.php';
$role      = $_SESSION['role'];
$pageTitle = ($role === 'admin') ? 'Provisioning Perangkat ESP32 — TiramKu' : 'Perangkat IoT Saya — TiramKu';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main class="flex-1 p-4 lg:p-6 max-w-[1440px] w-full mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900"><?= $role === 'admin' ? 'Provisioning & Monitoring ESP32' : 'Perangkat IoT Kebun Saya' ?></h1>
        <p class="text-xs text-slate-500 mt-0.5">
          <?= $role === 'admin'
            ? 'Daftarkan unit ESP32 baru ke ruang mitra aktif beserta paket aktuator bawaan (GPIO 26 & 27).'
            : 'Pantau status koneksi ESP32 milik kebun Anda atau pindahkan perangkat antar ruang kumbung.' ?>
        </p>
      </div>
      <?php if ($role === 'admin'): ?>
        <button type="button" onclick="openProvisioningDrawer()" class="px-4 py-2 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold shadow-sm transition">+ Daftarkan ESP32 Baru</button>
      <?php endif; ?>
    </div>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
            <tr>
              <th class="py-3 px-4">Serial Number</th>
              <th class="py-3 px-4"><?= $role === 'admin' ? 'Mitra & Ruang' : 'Ruang Kumbung' ?></th>
              <th class="py-3 px-4">API Key &amp; IP</th>
              <th class="py-3 px-4">Status</th>
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody id="perangkatTableBody" class="divide-y divide-slate-100">
            <tr><td colspan="5" class="py-6 text-center text-slate-400">Memuat data perangkat...</td></tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</div>

<?php
require_once __DIR__ . '/../includes/drawer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
<script src="../assets/js/crud.js"></script>
<script>
  let cachedRooms = [];
  async function loadPerangkatPage() {
    try {
      const res = await apiFetch('../api/perangkat.php');
      const list = res.data.perangkat || [];
      cachedRooms = res.data.rooms || [];
      const tb = document.getElementById('perangkatTableBody');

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
              <button onclick="copyText('${escapeHtml(d.api_key)}', 'API Key')" class="ml-1.5 text-emerald-600 font-semibold hover:underline">Salin</button>
              <p class="text-[11px] text-slate-400">${escapeHtml(d.ip_address)}</p>
            </td>
            <td class="py-3.5 px-4">
              ${isOn
                ? '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700"><span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Online</span>'
                : '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600"><span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>Offline</span>'}
            </td>
            <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
              <button onclick='openUsbConfigDrawer(${JSON.stringify(d).replace(/'/g, "&#39;")})' class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Config USB</button>
              ${window.TIRAMKU_ROLE === 'petani'
                ? `<button onclick='openPindahRuangDrawer(${JSON.stringify(d).replace(/'/g, "&#39;")}, cachedRooms)' class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold">Pindah Ruang</button>`
                : `<button onclick="hapusPerangkat(${d.id_perangkat}, '${escapeHtml(d.serial_number)}')" class="px-3 py-1.5 rounded-lg border border-red-200 bg-white hover:bg-red-50 text-red-600 text-xs font-semibold">Hapus</button>`}
            </td>
          </tr>
        `;
      }).join('');
    } catch (err) {
      showToast(err.message, 'error');
    }
  }
  window.loadPerangkatPage = loadPerangkatPage;

  async function hapusPerangkat(id, sn) {
    if (!confirm(`Hapus perangkat ${sn} beserta riwayat sensornya?`)) return;
    try {
      const res = await apiFetch('../api/perangkat.php', { method: 'POST', body: { action: 'hapus_perangkat', id_perangkat: id } });
      showToast(res.message);
      loadPerangkatPage();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  document.addEventListener('DOMContentLoaded', loadPerangkatPage);
</script>
