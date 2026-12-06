<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('admin');
$pageTitle = 'Paket — TiramKu Admin';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main id="mainContent" class="flex-1 px-4 py-5 sm:px-6 lg:px-8 lg:py-7 max-w-[1440px] w-full mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">Paket Langganan</h1>
        <p class="text-sm text-slate-500 mt-1">Atur harga bulanan dan batas kuota ruang serta unit TiramHub per paket.</p>
      </div>
      <button type="button" onclick="openPaketDrawer()" class="h-9 px-4 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold inline-flex items-center gap-1.5 transition self-start sm:self-auto">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Tambah Paket</span>
      </button>
    </div>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="px-4 sm:px-5 py-3.5 border-b border-slate-200">
        <h2 class="text-sm font-bold text-slate-900">Daftar Paket</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="data-table w-full text-left text-sm min-w-[680px]">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wide text-slate-500 border-b border-slate-200">
            <tr>
              <th class="py-3 px-4">Nama Paket</th>
              <th class="py-3 px-4 text-right">Harga / Bulan</th>
              <th class="py-3 px-4 text-right">Maks. Ruang</th>
              <th class="py-3 px-4 text-right">Maks. TiramHub</th>
              <th class="py-3 px-4 text-right">Mitra Aktif</th>
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody id="paketTableBody" class="divide-y divide-slate-100"></tbody>
        </table>
      </div>
    </section>
  </main>
</div>

<?php
require_once __DIR__ . '/../includes/drawer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
<script src="../assets/js/paket.js"></script>
