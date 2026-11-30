<?php
require_once __DIR__ . '/../config/session_guard.php';
require_role('petani');
$pageTitle = 'Data Kloter Baglog — TiramKu';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main class="flex-1 p-4 lg:p-6 max-w-[1440px] w-full mx-auto space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Manajemen Batch Baglog</h1>
        <p class="text-xs text-slate-500 mt-0.5">Pantau progres umur baglog, status produksi, dan peringatan otomatis H-7 mendekati tanggal afkir.</p>
      </div>
      <button type="button" onclick="openBaglogDrawer()" class="px-4 py-2 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-semibold inline-flex items-center gap-1.5 transition">
        <i data-lucide="plus" class="w-4 h-4"></i>
        <span>Tambah Batch Baglog</span>
      </button>
    </div>

    <div id="h7AlertBanner" class="hidden p-4 rounded-xl bg-amber-50 border border-amber-300 text-xs text-amber-900 font-medium"></div>

    <section class="bg-white rounded-xl border border-slate-200 shadow-card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
            <tr>
              <th class="py-3 px-4">Kode Batch &amp; Ruang</th>
              <th class="py-3 px-4 text-right">Jumlah</th>
              <th class="py-3 px-4">Progres Umur</th>
              <th class="py-3 px-4">Tgl Masuk / Afkir</th>
              <th class="py-3 px-4">Status</th>
              <th class="py-3 px-4 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody id="baglogTableBody" class="divide-y divide-slate-100">
            <tr><td colspan="6" class="py-6 text-center text-slate-400">Memuat data baglog...</td></tr>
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
<script src="../assets/js/baglog.js"></script>
