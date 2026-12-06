<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('admin');
$pageTitle = 'Verifikasi — TiramKu Admin';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main id="mainContent" class="flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7 max-w-[1440px] w-full mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Verifikasi Pembayaran</h1>
        <p class="text-xs text-slate-500 mt-0.5">Periksa bukti transfer pendaftar baru. ACC mengaktifkan akun, membuat 1 ruang awal, dan 1 unit TiramHub.</p>
      </div>
      <a href="paket.php" class="h-9 px-3.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1.5 transition">
        <i data-lucide="package" class="w-4 h-4 text-slate-500"></i>
        <span>Kelola Paket</span>
      </a>
    </div>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div id="trxFilter" class="inline-flex p-1 gap-1 bg-slate-100 border border-slate-200 rounded-lg overflow-x-auto max-w-full" role="group" aria-label="Filter status">
          <button type="button" data-value="menunggu" aria-pressed="true" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition bg-white text-slate-900 shadow-sm">Menunggu <span id="cntMenunggu" class="tabular-nums text-amber-700 ml-0.5"></span></button>
          <button type="button" data-value="lunas" aria-pressed="false" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition text-slate-600 hover:text-slate-900">Lunas</button>
          <button type="button" data-value="expired" aria-pressed="false" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition text-slate-600 hover:text-slate-900">Ditolak/Expired</button>
          <button type="button" data-value="all" aria-pressed="false" class="h-7 px-3 rounded-md text-xs font-semibold whitespace-nowrap transition text-slate-600 hover:text-slate-900">Semua</button>
        </div>

        <div class="relative w-full lg:w-72 shrink-0">
          <label for="trxSearchInput" class="sr-only">Cari transaksi</label>
          <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
          <input id="trxSearchInput" type="search" placeholder="Cari invoice, mitra, pemilik..."
            class="w-full h-9 pl-9 pr-3 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 placeholder:text-slate-400" />
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm min-w-[740px]">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
            <tr>
              <th class="py-3 px-4">Invoice &amp; Masa Aktif</th>
              <th class="py-3 px-4">Mitra Kebun &amp; Pemilik</th>
              <th class="py-3 px-4">Paket &amp; Nominal</th>
              <th class="py-3 px-4">Status</th>
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody id="trxTableBody" class="divide-y divide-slate-100"></tbody>
        </table>
      </div>
    </section>
  </main>
</div>

<?php
require_once __DIR__ . '/../includes/drawer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
<script src="../assets/js/aktivasi.js?v=<?= filemtime(__DIR__ . '/../assets/js/aktivasi.js') ?>"></script>
