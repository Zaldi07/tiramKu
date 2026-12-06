<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('admin');
$pageTitle = 'Mitra — TiramKu Admin';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main id="mainContent" class="flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7 max-w-[1440px] w-full mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Data Mitra</h1>
        <p class="text-xs text-slate-500 mt-0.5">Pantau akun kebun, paket, masa aktif langganan, serta pemakaian kuota ruang dan TiramHub.</p>
      </div>
      <a href="aktivasi.php" class="h-9 px-3.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1.5 transition">
        <i data-lucide="user-check" class="w-4 h-4 text-slate-500"></i>
        <span>Antrean Verifikasi</span>
      </a>
    </div>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div id="mitraFilter" class="inline-flex p-1 gap-1 bg-slate-100 border border-slate-200 rounded-lg overflow-x-auto max-w-full" role="group" aria-label="Filter status mitra">
          <button type="button" data-value="all" aria-pressed="true" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition bg-white text-slate-900 shadow-sm">Semua <span class="cnt text-slate-400 font-medium tabular-nums ml-0.5"></span></button>
          <button type="button" data-value="aktif" aria-pressed="false" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition text-slate-600 hover:text-slate-900">Aktif <span class="cnt text-slate-400 font-medium tabular-nums ml-0.5"></span></button>
          <button type="button" data-value="expiring" aria-pressed="false" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition text-slate-600 hover:text-slate-900">Hampir Habis <span class="cnt text-amber-700 font-semibold tabular-nums ml-0.5"></span></button>
          <button type="button" data-value="pending" aria-pressed="false" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition text-slate-600 hover:text-slate-900">Pending <span class="cnt text-slate-400 font-medium tabular-nums ml-0.5"></span></button>
          <button type="button" data-value="nonaktif" aria-pressed="false" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition text-slate-600 hover:text-slate-900">Nonaktif <span class="cnt text-slate-400 font-medium tabular-nums ml-0.5"></span></button>
        </div>

        <div class="relative w-full lg:w-72 shrink-0">
          <label for="mitraSearchInput" class="sr-only">Cari mitra</label>
          <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input id="mitraSearchInput" type="search" placeholder="Cari usaha, pemilik, no. HP..."
            class="w-full h-9 pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 placeholder:text-slate-400" />
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm min-w-[960px]">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
            <tr>
              <th class="py-3 px-4">Mitra &amp; Pemilik</th>
              <th class="py-3 px-4">Paket</th>
              <th class="py-3 px-4">Masa Aktif</th>
              <th class="py-3 px-4">Kuota Ruang</th>
              <th class="py-3 px-4">Kuota TiramHub</th>
              <th class="py-3 px-4">Status</th>
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody id="mitraTableBody" class="divide-y divide-slate-100"></tbody>
        </table>
      </div>
    </section>
  </main>
</div>

<?php
require_once __DIR__ . '/../includes/drawer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
<script src="../assets/js/mitra.js?v=<?= filemtime(__DIR__ . '/../assets/js/mitra.js') ?>"></script>
