<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('admin');
$pageTitle = 'Laporan — TiramKu Admin';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main id="mainContent" class="flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7 max-w-[1440px] w-full mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Laporan Pendapatan</h1>
        <p class="text-sm text-slate-500 mt-1">Ringkasan pendapatan bulanan, distribusi paket aktif, dan riwayat invoice.</p>
      </div>
      <a href="../api/admin_tenant.php?view=laporan&export=csv" class="h-9 px-4 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold inline-flex items-center gap-1.5 transition self-start sm:self-auto">
        <i data-lucide="download" class="w-4 h-4"></i>
        <span>Ekspor CSV</span>
      </a>
    </div>

    <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="bg-white rounded-xl border border-slate-200 shadow-card p-4 sm:p-5">
        <p class="text-xs font-medium text-slate-500">Pendapatan Bulan Ini</p>
        <p id="lapBulanIni" class="text-xl sm:text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">Rp 0</p>
      </div>
      <div class="bg-white rounded-xl border border-slate-200 shadow-card p-4 sm:p-5">
        <p class="text-xs font-medium text-slate-500">Estimasi MRR Aktif</p>
        <p id="lapMrr" class="text-xl sm:text-2xl font-bold text-emerald-700 mt-1.5 tabular-nums">Rp 0</p>
      </div>
      <div class="bg-white rounded-xl border border-slate-200 shadow-card p-4 sm:p-5">
        <p class="text-xs font-medium text-slate-500">Rata-rata / Mitra</p>
        <p id="lapArpu" class="text-xl sm:text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">Rp 0</p>
      </div>
      <div class="bg-white rounded-xl border border-slate-200 shadow-card p-4 sm:p-5">
        <p class="text-xs font-medium text-slate-500">Total Tahun Ini</p>
        <p id="lapTahunIni" class="text-xl sm:text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">Rp 0</p>
      </div>
    </section>

    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
      <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 shadow-card p-5">
        <div class="flex items-center justify-between mb-4">
          <h2 class="text-sm font-bold text-slate-900">Pendapatan 12 Bulan Terakhir</h2>
          <span class="text-xs text-slate-500">Transaksi Lunas</span>
        </div>
        <div class="h-64">
          <canvas id="revenueChart"></canvas>
        </div>
      </div>

      <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-card p-5 flex flex-col">
        <h2 class="text-sm font-bold text-slate-900 mb-4">Distribusi Paket Aktif</h2>
        <div id="distribusiList" class="space-y-3 flex-1">
          <div class="skeleton h-12 w-full"></div>
          <div class="skeleton h-12 w-full"></div>
        </div>
      </div>
    </section>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200">
        <h2 class="text-sm font-bold text-slate-900">Riwayat Invoice Terbaru</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="data-table w-full text-left text-sm min-w-[680px]">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500 border-b border-slate-200">
            <tr>
              <th class="py-3 px-4">Invoice</th>
              <th class="py-3 px-4">Mitra</th>
              <th class="py-3 px-4">Paket</th>
              <th class="py-3 px-4">Periode</th>
              <th class="py-3 px-4 text-right">Nominal</th>
              <th class="py-3 px-4 text-right">Status</th>
            </tr>
          </thead>
          <tbody id="laporanTableBody" class="divide-y divide-slate-100"></tbody>
        </table>
      </div>
    </section>
  </main>
</div>

<?php
require_once __DIR__ . '/../includes/drawer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
<script src="../assets/js/laporan.js"></script>
