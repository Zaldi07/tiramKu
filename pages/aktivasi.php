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
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Verifikasi Pembayaran</h1>
        <p class="text-sm text-slate-500 mt-1 max-w-2xl">Periksa bukti transfer pendaftar baru. ACC mengaktifkan akun, membuat 1 ruang awal, dan 1 unit TiramHub.</p>
      </div>
      <a href="paket.php" class="h-9 px-3.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 inline-flex items-center gap-1.5 transition self-start sm:self-auto">
        <i data-lucide="package" class="w-4 h-4"></i>
        <span>Kelola Paket</span>
      </a>
    </div>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <h2 class="text-sm font-bold text-slate-900">Transaksi Langganan</h2>
        <div id="trxFilter" class="seg-group overflow-x-auto" role="group" aria-label="Filter status">
          <button type="button" class="seg-btn" data-value="menunggu" aria-pressed="true">Menunggu <span id="cntMenunggu" class="tabular-nums text-amber-700"></span></button>
          <button type="button" class="seg-btn" data-value="lunas" aria-pressed="false">Lunas</button>
          <button type="button" class="seg-btn" data-value="expired" aria-pressed="false">Ditolak/Expired</button>
          <button type="button" class="seg-btn" data-value="all" aria-pressed="false">Semua</button>
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="data-table w-full text-left text-sm min-w-[740px]">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500 border-b border-slate-200">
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
<script src="../assets/js/aktivasi.js"></script>
