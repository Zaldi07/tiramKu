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
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Data Mitra</h1>
        <p class="text-sm text-slate-500 mt-1">Kelola akun mitra kebun, pantau pemakaian kuota, dan perpanjang masa aktif langganan.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 text-xs font-semibold tabular-nums">
        <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700">Total <strong id="mitraStatTotal" class="text-slate-900 ml-1">0</strong></span>
        <span class="px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200/70 text-emerald-800">Aktif <strong id="mitraStatAktif" class="ml-1">0</strong></span>
        <span class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200/70 text-amber-800">H-7 Habis <strong id="mitraStatExpiring" class="ml-1">0</strong></span>
      </div>
    </div>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <h2 class="text-sm font-bold text-slate-900">Daftar Tenant Kebun</h2>
        <div id="mitraFilter" class="seg-group overflow-x-auto" role="group" aria-label="Filter status mitra">
          <button type="button" class="seg-btn" data-value="all" aria-pressed="true">Semua</button>
          <button type="button" class="seg-btn" data-value="aktif" aria-pressed="false">Aktif</button>
          <button type="button" class="seg-btn" data-value="expiring" aria-pressed="false">Hampir Habis</button>
          <button type="button" class="seg-btn" data-value="pending" aria-pressed="false">Pending</button>
          <button type="button" class="seg-btn" data-value="nonaktif" aria-pressed="false">Nonaktif</button>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="data-table w-full text-left text-sm min-w-[840px]">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500 border-b border-slate-200">
            <tr>
              <th class="py-3 px-4">Mitra &amp; Pemilik</th>
              <th class="py-3 px-4">Paket &amp; Masa Aktif</th>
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
<script src="../assets/js/mitra.js"></script>
