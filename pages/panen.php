<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('petani');
$pageTitle = 'Catatan Panen & Laporan — TiramKu';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main class="flex-1 p-4 lg:p-6 max-w-[1440px] w-full mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Catatan Panen &amp; Biological Efficiency</h1>
        <p class="text-xs text-slate-500 mt-0.5">Catat hasil panen harian per kloter baglog, pantau rasio Grade A/B/C, dan ekspor laporan CSV.</p>
      </div>
      <div class="flex gap-2.5">
        <a href="../api/panen.php?action=export_csv" class="px-3.5 py-2 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1.5 transition">
          <i data-lucide="download" class="w-3.5 h-3.5"></i>
          <span>Ekspor CSV</span>
        </a>
        <button type="button" onclick="openPanenDrawer()" class="px-4 py-2 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
          <i data-lucide="plus" class="w-4 h-4"></i>
          <span>Catat Panen Baru</span>
        </button>
      </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
      <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs font-bold text-slate-500">Total Panen</p>
        <p id="stTotalKg" class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">0 kg</p>
      </div>
      <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs font-bold text-slate-500">Grade A (Super)</p>
        <p id="stGradeA" class="text-2xl font-bold text-emerald-600 mt-1 tabular-nums">0 kg (0%)</p>
      </div>
      <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs font-bold text-slate-500">Grade B</p>
        <p id="stGradeB" class="text-2xl font-bold text-amber-600 mt-1 tabular-nums">0 kg (0%)</p>
      </div>
      <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs font-bold text-slate-500">Grade C</p>
        <p id="stGradeC" class="text-2xl font-bold text-red-600 mt-1 tabular-nums">0 kg (0%)</p>
      </div>
      <div class="col-span-2 md:col-span-1 bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs font-bold text-slate-500">Biological Efficiency</p>
        <p id="stBePct" class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">0%</p>
      </div>
    </div>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div id="panenFilter" class="inline-flex p-1 gap-1 bg-slate-100 border border-slate-200 rounded-lg overflow-x-auto max-w-full" role="group" aria-label="Filter grade panen">
          <button type="button" data-value="all" aria-pressed="true" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition bg-white text-slate-900 shadow-sm">Semua</button>
          <button type="button" data-value="A" aria-pressed="false" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition text-slate-600 hover:text-slate-900">Grade A</button>
          <button type="button" data-value="B" aria-pressed="false" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition text-slate-600 hover:text-slate-900">Grade B</button>
          <button type="button" data-value="C" aria-pressed="false" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition text-slate-600 hover:text-slate-900">Grade C</button>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5 w-full lg:w-auto">
          <select id="panenBatchFilter" class="h-9 text-xs font-semibold text-slate-700 w-full sm:w-52">
            <option value="all">Semua Kloter Baglog</option>
          </select>

          <div class="relative w-full sm:w-64 shrink-0">
            <label for="panenSearchInput" class="sr-only">Cari catatan panen</label>
            <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input id="panenSearchInput" type="search" placeholder="Cari batch, ruang, catatan..."
              class="w-full h-9 pl-9 pr-3 text-sm" />
          </div>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
            <tr>
              <th class="py-3 px-4">Tanggal</th>
              <th class="py-3 px-4">Batch &amp; Ruang</th>
              <th class="py-3 px-4 text-right">Berat (kg)</th>
              <th class="py-3 px-4">Grade</th>
              <th class="py-3 px-4">Catatan</th>
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody id="panenTableBody" class="divide-y divide-slate-100">
            <tr><td colspan="6" class="py-6 text-center text-slate-400">Memuat data panen...</td></tr>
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
<script src="../assets/js/panen.js?v=<?= filemtime(__DIR__ . '/../assets/js/panen.js') ?>"></script>
