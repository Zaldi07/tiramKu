<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('admin');
$pageTitle = 'Verifikasi & Aktivasi Mitra — TiramKu Admin';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main class="flex-1 p-4 lg:p-6 max-w-[1440px] w-full mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Verifikasi Pembayaran &amp; Aktivasi Mitra</h1>
        <p class="text-xs text-slate-500 mt-0.5">Pratinjau bukti transfer, konfirmasi lunas (ACC + auto-create ruang awal), dan kelola paket langganan.</p>
      </div>
      <button type="button" onclick="openPaketDrawer()" class="px-4 py-2 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Tambah Paket</span>
      </button>
    </div>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="px-5 py-4 border-b border-slate-200">
        <h2 class="text-sm font-bold text-slate-900">Daftar Transaksi Langganan Tenant</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
            <tr>
              <th class="py-3 px-4">Invoice &amp; Masa Aktif</th>
              <th class="py-3 px-4">Mitra Kebun &amp; Pemilik</th>
              <th class="py-3 px-4">Paket &amp; Nominal</th>
              <th class="py-3 px-4">Status Bayar</th>
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody id="trxTableBody" class="divide-y divide-slate-100">
            <tr><td colspan="5" class="py-6 text-center text-slate-400">Memuat data...</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card p-5">
      <h2 class="text-sm font-bold text-slate-900 mb-4">Master Paket Langganan</h2>
      <div id="paketGrid" class="grid grid-cols-1 md:grid-cols-3 gap-4"></div>
    </section>
  </main>
</div>

<?php
require_once __DIR__ . '/../includes/drawer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
<script src="../assets/js/aktivasi.js"></script>
