<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('petani');
$pageTitle = 'Ruang Budidaya & Konfigurasi Iklim — TiramKu';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main class="flex-1 p-4 lg:p-6 max-w-[1440px] w-full mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Ruang Budidaya &amp; Konfigurasi Iklim</h1>
        <p id="ruangQuotaText" class="text-xs text-slate-500 mt-0.5 tabular-nums">Memuat kuota ruang paket langganan...</p>
      </div>
      <button type="button" onclick="openRuangDrawer()" class="px-4 py-2 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Tambah Ruang Kumbung</span>
      </button>
    </div>

    <div id="ruangCardsGrid" class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <p class="text-sm text-slate-400">Memuat daftar ruang...</p>
    </div>
  </main>
</div>

<?php
require_once __DIR__ . '/../includes/drawer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
<script src="../assets/js/perangkat.js"></script>
<script src="../assets/js/ruang.js"></script>
