<?php
$currentFile = basename($_SERVER['PHP_SELF']);
$role        = $_SESSION['role'] ?? 'petani';
$idTenant    = (int) ($_SESSION['id_tenant'] ?? 0);

$pendingBadge = ($role === 'admin') ? get_pending_verifikasi_count($conn) : 0;
$h7Badge      = ($role === 'petani') ? get_h7_baglog_count($conn, $idTenant) : 0;

$primaryMenu = ($role === 'admin')
    ? [
        ['href' => 'dashboard.php', 'label' => 'Dashboard',        'icon' => 'layout-dashboard', 'badge' => 0],
        ['href' => 'aktivasi.php',  'label' => 'Verifikasi & ACC', 'icon' => 'user-check',       'badge' => $pendingBadge],
        ['href' => 'perangkat.php', 'label' => 'Unit TiramHub',    'icon' => 'cpu',              'badge' => 0],
    ]
    : [
        ['href' => 'dashboard.php', 'label' => 'Dashboard',        'icon' => 'layout-dashboard', 'badge' => 0],
        ['href' => 'ruang.php',     'label' => 'Ruang & Iklim',    'icon' => 'thermometer',      'badge' => 0],
        ['href' => 'baglog.php',    'label' => 'Data Baglog',      'icon' => 'layers',           'badge' => $h7Badge],
        ['href' => 'panen.php',     'label' => 'Catatan Panen',    'icon' => 'sprout',           'badge' => 0],
        ['href' => 'perangkat.php', 'label' => 'TiramHub Saya',    'icon' => 'cpu',              'badge' => 0],
    ];
?>
<div id="mobileSidebarOverlay" class="fixed inset-0 bg-slate-900/40 z-30 hidden lg:hidden" onclick="toggleMobileSidebar(false)"></div>

<aside id="appSidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex flex-col justify-between transition-all duration-200 -translate-x-full lg:translate-x-0">
  <div class="flex flex-col flex-1 min-h-0">
    <div id="sidebarHeader" class="h-16 px-3 border-b border-slate-200 flex items-center justify-between shrink-0">
      <a href="dashboard.php" class="sidebar-text flex items-center gap-2.5 overflow-hidden">
        <div class="w-8 h-8 rounded-lg bg-brand flex items-center justify-center text-white shrink-0">
          <i data-lucide="sprout" class="w-4 h-4"></i>
        </div>
        <span class="text-base font-bold tracking-tight text-slate-900 whitespace-nowrap">TiramKu</span>
      </a>
      <button type="button" onclick="toggleSidebarCollapse()" title="Perkecil / Perluas Sidebar" class="hidden lg:flex w-8 h-8 rounded-md bg-slate-50 border border-slate-200 items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition shrink-0">
        <i data-lucide="panel-left" class="w-5 h-4"></i>
      </button>
    </div>

    <div class="flex-1 overflow-y-auto py-4 flex flex-col justify-between">
      <nav class="space-y-1">
        <p class="sidebar-text px-4 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
          <?= $role === 'admin' ? 'Manajemen SaaS' : 'Operasional Kebun' ?>
        </p>
        <?php foreach ($primaryMenu as $item):
            $isActive = ($currentFile === $item['href']);
            $itemClass = $isActive
                ? 'border-l-[3px] border-emerald-600 bg-emerald-50/70 text-emerald-700 font-semibold'
                : 'border-l-[3px] border-transparent text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium';
        ?>
        <a href="<?= $item['href'] ?>" title="<?= htmlspecialchars($item['label']) ?>" class="flex items-center justify-between px-4 py-2.5 text-sm transition <?= $itemClass ?>">
          <span class="flex items-center gap-3 min-w-0">
            <i data-lucide="<?= htmlspecialchars($item['icon']) ?>" class="w-[18px] h-[18px] shrink-0"></i>
            <span class="sidebar-text truncate"><?= htmlspecialchars($item['label']) ?></span>
          </span>
          <?php if ($item['badge'] > 0): ?>
            <span class="sidebar-text inline-flex items-center justify-center px-2 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-100 text-emerald-700 tabular-nums"><?= (int) $item['badge'] ?></span>
          <?php endif; ?>
        </a>
        <?php endforeach; ?>
      </nav>

      <nav class="pt-4 mt-4 border-t border-slate-100 space-y-1">
        <p class="sidebar-text px-4 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Akun &amp; Sistem</p>
        <?php
            $isSettings = ($currentFile === 'pengaturan.php');
            $settingsClass = $isSettings
                ? 'border-l-[3px] border-emerald-600 bg-emerald-50/70 text-emerald-700 font-semibold'
                : 'border-l-[3px] border-transparent text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium';
        ?>
        <a href="pengaturan.php" title="Pengaturan" class="flex items-center gap-3 px-4 py-2.5 text-sm transition <?= $settingsClass ?>">
          <i data-lucide="settings" class="w-[18px] h-[18px] shrink-0"></i>
          <span class="sidebar-text truncate">Pengaturan</span>
        </a>
        <a href="logout.php" title="Keluar" class="flex items-center gap-3 px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50/60 border-l-[3px] border-transparent transition">
          <i data-lucide="log-out" class="w-[18px] h-[18px] shrink-0"></i>
          <span class="sidebar-text truncate">Keluar</span>
        </a>
      </nav>
    </div>
  </div>

  <div class="sidebar-banner p-4 border-t border-slate-100">
    <div class="rounded-xl p-3.5 text-white bg-gradient-to-br from-emerald-900 to-emerald-800">
      <?php if ($role === 'admin'): ?>
        <div class="flex items-center gap-2 text-xs font-semibold text-emerald-100">
          <i data-lucide="radio" class="w-4 h-4 shrink-0"></i>
          <span>Telemetry Endpoint</span>
        </div>
        <p class="text-[11px] text-emerald-100/80 mt-1 leading-relaxed">Interval sinkronisasi 3 detik, batas watchdog 15 detik.</p>
        <button type="button" onclick="copyEndpointUrl()" class="mt-2.5 w-full py-1.5 px-3 rounded-lg bg-white/10 hover:bg-white/20 text-xs font-semibold text-white flex items-center justify-center gap-1.5 transition">
          <i data-lucide="copy" class="w-3.5 h-3.5"></i>
          <span>Salin URL API</span>
        </button>
      <?php else: ?>
        <div class="flex items-center justify-between text-xs font-semibold text-emerald-100">
          <span><?= htmlspecialchars($ACTIVE_QUOTA['nama_paket'] ?? 'Paket Aktif') ?></span>
          <i data-lucide="shield-check" class="w-4 h-4 shrink-0"></i>
        </div>
        <p class="text-[11px] text-emerald-100/80 mt-1 leading-relaxed tabular-nums">
          Berlaku s/d <?= htmlspecialchars($ACTIVE_QUOTA['tgl_berakhir'] ?? '-') ?><br />
          Kuota: <?= (int) ($ACTIVE_QUOTA['maks_ruang'] ?? 1) ?> Ruang · <?= (int) ($ACTIVE_QUOTA['maks_perangkat'] ?? 1) ?> TiramHub
        </p>
      <?php endif; ?>
    </div>
  </div>
</aside>
