<?php
require_once __DIR__ . '/../config/session_guard.php';
$role      = $_SESSION['role'];
$pageTitle = ($role === 'admin') ? 'Dashboard Admin — TiramKu' : 'Dashboard Petani — TiramKu';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main id="dashboardRoot" class="flex-1 p-4 lg:p-6 max-w-[1440px] w-full mx-auto space-y-6">
    <?php if ($role === 'admin'): ?>
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Dashboard Admin</h1>
          <p class="text-xs text-slate-500 mt-0.5">Ringkasan pendapatan, mitra kebun, verifikasi pembayaran, dan status unit TiramHub.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <a href="aktivasi.php" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1.5 transition">
            <i data-lucide="user-check" class="w-4 h-4"></i>
            <span>Verifikasi</span>
          </a>
          <button type="button" onclick="openProvisioningDrawer()" class="px-4 py-2 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Daftarkan TiramHub</span>
          </button>
        </div>
      </div>

      <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <a href="laporan.php" class="bg-white rounded-xl border border-slate-200 hover:border-slate-300 shadow-card p-5 transition block">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Pendapatan Bulan Ini</span>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
              <i data-lucide="wallet" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-2.5">
            <span id="admKpiPendapatan" class="text-2xl font-bold text-slate-900 tabular-nums">Rp 0</span>
          </div>
          <p id="admKpiPendapatanSub" class="mt-2 text-xs text-slate-500 tabular-nums">0 transaksi lunas bulan ini</p>
        </a>

        <a href="mitra.php" class="bg-white rounded-xl border border-slate-200 hover:border-slate-300 shadow-card p-5 transition block">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Mitra Aktif</span>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
              <i data-lucide="building-2" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-2.5 flex items-baseline gap-2">
            <span id="admKpiMitra" class="text-2xl font-bold text-slate-900 tabular-nums">0</span>
            <span id="admKpiMitraBadge" class="hidden px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700 tabular-nums">0 H-7</span>
          </div>
          <p id="admKpiMitraSub" class="mt-2 text-xs text-slate-500">Tenant kebun berlangganan aktif</p>
        </a>

        <a href="aktivasi.php" class="bg-white rounded-xl border border-slate-200 hover:border-slate-300 shadow-card p-5 transition block">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Menunggu ACC</span>
            <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
              <i data-lucide="clock" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-2.5 flex items-baseline gap-2">
            <span id="admKpiPending" class="text-2xl font-bold text-slate-900 tabular-nums">0</span>
            <span id="admKpiPendingBadge" class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">Aman</span>
          </div>
          <p class="mt-2 text-xs text-slate-500">Perlu verifikasi bukti transfer</p>
        </a>

        <a href="perangkat.php" class="bg-white rounded-xl border border-slate-200 hover:border-slate-300 shadow-card p-5 transition block">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Unit TiramHub</span>
            <span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center">
              <i data-lucide="cpu" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-2.5 flex items-baseline gap-2">
            <span id="admKpiPerangkat" class="text-2xl font-bold text-slate-900 tabular-nums">0 / 0</span>
            <span id="admKpiPerangkatBadge" class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Online</span>
          </div>
          <p id="admKpiPerangkatSub" class="mt-2 text-xs text-slate-500 tabular-nums">0 online · 0 offline</p>
        </a>
      </section>

      <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-sm font-bold text-slate-900">Antrean Aktivasi Mitra Petani (Pending)</h2>
            <p class="text-xs text-slate-500">Klik Lihat Bukti untuk pratinjau transfer di Slide-Over Drawer atau langsung ACC Lunas.</p>
          </div>
          <a href="aktivasi.php" class="text-xs font-semibold text-brand hover:underline inline-flex items-center gap-1">
            <span>Lihat Semua</span>
            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
              <tr>
                <th class="py-3 px-4">Pemilik &amp; Invoice</th>
                <th class="py-3 px-4">Mitra Kebun &amp; Paket</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4 text-right">Aksi Verifikasi</th>
              </tr>
            </thead>
            <tbody id="admPendingTableBody" class="divide-y divide-slate-100">
              <tr><td colspan="4" class="py-6 text-center text-slate-400">Memuat data...</td></tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
          <div>
            <h2 class="text-sm font-bold text-slate-900">Monitoring Kesehatan Unit TiramHub Lintas Mitra</h2>
            <p class="text-xs text-slate-500">Status diperbarui otomatis setiap 3 detik (Heartbeat Watchdog 15 detik).</p>
          </div>
          <button type="button" onclick="openProvisioningDrawer()" class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold inline-flex items-center gap-1 transition">
            <i data-lucide="plus" class="w-3.5 h-3.5"></i>
            <span>Provisioning TiramHub</span>
          </button>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
              <tr>
                <th class="py-3 px-4">Serial Number</th>
                <th class="py-3 px-4">Mitra &amp; Ruang</th>
                <th class="py-3 px-4">API Key &amp; IP</th>
                <th class="py-3 px-4">Status</th>
                <th class="py-3 px-4 text-right">Terakhir Ping</th>
              </tr>
            </thead>
            <tbody id="admEspTableBody" class="divide-y divide-slate-100">
              <tr><td colspan="5" class="py-6 text-center text-slate-400">Memuat data...</td></tr>
            </tbody>
          </table>
        </div>
      </section>

    <?php else: ?>
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl font-bold text-slate-900">Dashboard Petani</h1>
          <p class="text-xs text-slate-500 mt-0.5"><?= htmlspecialchars($CURRENT_USER['nama_usaha']) ?> · Pemantauan Real-Time DHT22</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <select id="petaniRuangFilter" onchange="onChangeDashboardRuang(this.value)" class="h-9 pl-3 pr-8 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer transition"></select>
          <button type="button" onclick="openQuickActuatorDrawer()" class="h-9 px-3.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1.5 transition">
            <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5"></i>
            <span>Kontrol Alat</span>
          </button>
          <a href="../api/panen.php?action=export_csv" class="h-9 px-4 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
            <i data-lucide="download" class="w-3.5 h-3.5"></i>
            <span>Ekspor CSV</span>
          </a>
        </div>
      </div>

      <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-card p-5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Suhu Ruang</span>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
              <i data-lucide="thermometer" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-2.5 flex items-baseline gap-2">
            <span id="petKpiSuhu" class="text-3xl font-bold text-slate-900 tabular-nums">0.0°C</span>
            <span id="petKpiSuhuPill" class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">Ideal</span>
          </div>
          <p id="petKpiSuhuSub" class="mt-2 text-xs text-slate-500 tabular-nums">Target 24.0–28.0°C · DHT22</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-card p-5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Kelembapan</span>
            <span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center">
              <i data-lucide="droplets" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-2.5 flex items-baseline gap-2">
            <span id="petKpiLembap" class="text-3xl font-bold text-slate-900 tabular-nums">0.0%</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">DHT22</span>
          </div>
          <p id="petKpiLembapSub" class="mt-2 text-xs text-slate-500 tabular-nums">Target 80.0–90.0%</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-card p-5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Baglog Produktif</span>
            <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
              <i data-lucide="layers" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-2.5 flex items-baseline gap-2">
            <span id="petKpiBaglog" class="text-3xl font-bold text-slate-900 tabular-nums">0</span>
            <span id="petKpiBaglogPill" class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">Aman</span>
          </div>
          <p class="mt-2 text-xs text-slate-500">Pantau kloter mendekati H-7 afkir</p>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-card p-5">
          <div class="flex items-center justify-between">
            <span class="text-xs font-medium text-slate-500">Panen Bulan Ini</span>
            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
              <i data-lucide="scale" class="w-4 h-4"></i>
            </span>
          </div>
          <div class="mt-2.5 flex items-baseline gap-2">
            <span id="petKpiPanen" class="text-3xl font-bold text-slate-900 tabular-nums">0.0 kg</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">Bulan Ini</span>
          </div>
          <p id="petKpiPanenSub" class="mt-2 text-xs text-slate-500 tabular-nums">Biological Efficiency (BE) 0%</p>
        </div>
      </section>

      <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-8 space-y-5">
          <div class="bg-white rounded-xl border border-slate-200 shadow-card p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
              <div>
                <h2 class="text-sm font-bold text-slate-900">Tren Iklim Kumbung (Sensor DHT22)</h2>
                <p class="text-xs text-slate-500">Suhu terkini: <strong id="petBigTempVal" class="text-slate-900 tabular-nums">0.0°C</strong> · Polling otomatis 3 detik</p>
              </div>
              <button type="button" onclick="openQuickActuatorDrawer()" class="text-xs font-semibold text-brand hover:underline inline-flex items-center gap-1">
                <span>Ubah Mode / Kontrol</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
              </button>
            </div>

            <div class="h-56">
              <canvas id="climateLineChart"></canvas>
            </div>

            <div class="mt-5 p-3 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 sm:grid-cols-3 gap-3">
              <div class="bg-white rounded-lg border border-slate-200 border-t-[3px] border-t-emerald-500 p-3.5">
                <p class="text-[11px] font-medium text-slate-500">Mode Sistem</p>
                <p id="subModeVal" class="text-base font-bold text-slate-900 mt-1">OTOMATIS</p>
                <p class="text-[11px] text-emerald-600 font-semibold mt-0.5">konfigurasi_iklim</p>
              </div>
              <div class="bg-white rounded-lg border border-slate-200 border-t-[3px] border-t-sky-500 p-3.5">
                <p class="text-[11px] font-medium text-slate-500">Pengabut (Mist)</p>
                <p id="subMistVal" class="text-base font-bold text-slate-900 mt-1 tabular-nums">OFF</p>
                <p class="text-[11px] text-sky-600 font-semibold mt-0.5">Relay GPIO 26</p>
              </div>
              <div class="bg-white rounded-lg border border-slate-200 border-t-[3px] border-t-amber-500 p-3.5">
                <p class="text-[11px] font-medium text-slate-500">Kipas Sirkulasi</p>
                <p id="subKipasVal" class="text-base font-bold text-slate-900 mt-1 tabular-nums">OFF</p>
                <p class="text-[11px] text-amber-600 font-semibold mt-0.5">Relay GPIO 27</p>
              </div>
            </div>
          </div>

          <div class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
              <h2 class="text-sm font-bold text-slate-900">Daftar Kloter Baglog &amp; Status Masa Afkir</h2>
              <a href="baglog.php" class="text-xs font-semibold text-brand hover:underline inline-flex items-center gap-1">
                <span>Kelola Baglog</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
              </a>
            </div>
            <div class="overflow-x-auto">
              <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
                  <tr>
                    <th class="py-3 px-4">Kode Batch</th>
                    <th class="py-3 px-4">Ruang</th>
                    <th class="py-3 px-4 text-right">Jumlah</th>
                    <th class="py-3 px-4 text-right">Estimasi Akhir</th>
                    <th class="py-3 px-4 text-right">Status</th>
                  </tr>
                </thead>
                <tbody id="petBaglogTableBody" class="divide-y divide-slate-100">
                  <tr><td colspan="5" class="py-6 text-center text-slate-400">Memuat data baglog...</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="lg:col-span-4 space-y-5">
          <div class="bg-white rounded-xl border border-slate-200 shadow-card p-5">
            <div class="flex items-center justify-between mb-3">
              <h2 class="text-sm font-bold text-slate-900">Durasi Nyala Aktuator / Hari</h2>
              <span class="text-[11px] font-semibold text-emerald-600">7 Hari</span>
            </div>
            <div class="h-44">
              <canvas id="actuatorBarChart"></canvas>
            </div>
          </div>

          <div class="bg-white rounded-xl border border-slate-200 shadow-card p-5 text-center">
            <div class="flex items-center justify-between mb-2 text-left">
              <h2 class="text-sm font-bold text-slate-900">Rasio Kualitas Panen Grade A</h2>
              <a href="panen.php" class="text-xs font-semibold text-brand hover:underline">Detail</a>
            </div>
            <div class="relative pt-2">
              <canvas id="segmentedGaugeCanvas" width="220" height="120" class="w-full max-w-[230px] mx-auto"></canvas>
              <div class="-mt-11">
                <p id="gaugePctText" class="text-3xl font-bold text-slate-900 tabular-nums">0%</p>
                <p id="gaugeSubText" class="text-xs text-slate-500 mt-1 tabular-nums">Memuat statistik panen...</p>
              </div>
            </div>
            <div id="gradeBreakdownSummary" class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-around text-xs tabular-nums"></div>
            <a href="panen.php" class="mt-4 inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
              <span>Lihat Detail Panen</span>
              <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
          </div>
        </div>
      </section>
    <?php endif; ?>
  </main>
</div>

<?php
require_once __DIR__ . '/../includes/drawer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
<?php if ($role === 'admin'): ?>
  <script src="../assets/js/aktivasi.js?v=<?= filemtime(__DIR__ . '/../assets/js/aktivasi.js') ?>"></script>
  <script src="../assets/js/perangkat.js?v=<?= filemtime(__DIR__ . '/../assets/js/perangkat.js') ?>"></script>
  <script src="../assets/js/dashboard-admin.js?v=<?= filemtime(__DIR__ . '/../assets/js/dashboard-admin.js') ?>"></script>
<?php else: ?>
  <script src="../assets/js/dashboard-petani.js?v=<?= filemtime(__DIR__ . '/../assets/js/dashboard-petani.js') ?>"></script>
<?php endif; ?>
