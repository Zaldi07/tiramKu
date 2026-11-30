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
            : 'Pantau status koneksi ESP32 milik kebun Anda, kirim konfigurasi WiFi via USB, atau pindahkan perangkat antar ruang.' ?>
        </p>
      </div>
      <?php if ($role === 'admin'): ?>
        <button type="button" onclick="openProvisioningDrawer()" class="px-4 py-2 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
          <i data-lucide="plus" class="w-4 h-4"></i>
          <span>Daftarkan ESP32 Baru</span>
        </button>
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
<script src="../assets/js/perangkat.js"></script>
