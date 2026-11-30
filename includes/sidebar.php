<?php
// Sidebar kiri (otomatis menyesuaikan menu Admin vs Petani, bisa di-collapse jadi 72px)
$currentFile = basename($_SERVER['PHP_SELF']);
$role        = $_SESSION['role'] ?? 'petani';
$idTenant    = (int) ($_SESSION['id_tenant'] ?? 0);

$pendingBadge = ($role === 'admin') ? get_pending_verifikasi_count($conn) : 0;
$h7Badge      = ($role === 'petani') ? get_h7_baglog_count($conn, $idTenant) : 0;

$adminMenu = [
    ['href' => 'dashboard.php', 'label' => 'Dashboard',          'icon' => 'grid',     'badge' => 0],
    ['href' => 'aktivasi.php',  'label' => 'Verifikasi & ACC',   'icon' => 'user-chk', 'badge' => $pendingBadge],
    ['href' => 'perangkat.php', 'label' => 'Perangkat ESP32',    'icon' => 'cpu',      'badge' => 0],
    ['href' => 'pengaturan.php','label' => 'Pengaturan',         'icon' => 'sliders',  'badge' => 0],
];

$petaniMenu = [
    ['href' => 'dashboard.php', 'label' => 'Dashboard',          'icon' => 'grid',     'badge' => 0],
    ['href' => 'ruang.php',     'label' => 'Ruang & Iklim',      'icon' => 'activity', 'badge' => 0],
    ['href' => 'baglog.php',    'label' => 'Data Baglog',        'icon' => 'layers',   'badge' => $h7Badge],
    ['href' => 'panen.php',     'label' => 'Catatan Panen',      'icon' => 'bar',      'badge' => 0],
    ['href' => 'perangkat.php', 'label' => 'Perangkat Saya',     'icon' => 'cpu',      'badge' => 0],
    ['href' => 'pengaturan.php','label' => 'Pengaturan',         'icon' => 'sliders',  'badge' => 0],
];

$navItems = ($role === 'admin') ? $adminMenu : $petaniMenu;

function render_nav_icon(string $name): string
{
    $icons = [
        'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'user-chk' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="16 11 18 13 22 9"/>',
        'cpu'      => '<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/>',
        'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'layers'   => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'bar'      => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'sliders'  => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
    ];
    $path = $icons[$name] ?? $icons['grid'];
    return '<svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $path . '</svg>';
}
?>
<!-- Mobile Backdrop -->
<div id="mobileSidebarOverlay" class="fixed inset-0 bg-slate-900/40 z-30 hidden lg:hidden" onclick="toggleMobileSidebar(false)"></div>

<aside id="appSidebar" class="sidebar-shell fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex flex-col justify-between transition-all duration-200 -translate-x-full lg:translate-x-0">
  <div>
    <!-- Header Sidebar (h-16 menyatu dengan Top Utility Bar) -->
    <div class="h-16 px-5 border-b border-slate-200 flex items-center justify-between">
      <a href="dashboard.php" class="flex items-center gap-2.5 overflow-hidden">
        <div class="w-8 h-8 rounded-lg bg-brand flex items-center justify-center text-white font-bold text-base shrink-0 shadow-sm">T</div>
        <span class="sidebar-text text-[17px] font-bold tracking-tight text-slate-900 whitespace-nowrap">TiramKu</span>
      </a>
      <button type="button" onclick="toggleSidebarCollapse()" title="Tutup / Buka Sidebar" class="hidden lg:flex w-7 h-7 rounded-md bg-slate-50 border border-slate-200 items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/>
        </svg>
      </button>
    </div>

    <!-- Navigasi Utama -->
    <nav class="py-4 space-y-1">
      <p class="sidebar-text px-5 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-400">
        <?= $role === 'admin' ? 'Menu Admin IoT' : 'Operasional Kebun' ?>
      </p>
      <?php foreach ($navItems as $item):
          $isActive = ($currentFile === $item['href']);
          $activeClasses = $isActive
              ? 'border-l-[3px] border-emerald-600 bg-emerald-50/70 text-emerald-600 font-semibold'
              : 'border-l-[3px] border-transparent text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium';
      ?>
      <a href="<?= $item['href'] ?>" title="<?= htmlspecialchars($item['label']) ?>" class="flex items-center justify-between px-5 py-2.5 text-sm transition <?= $activeClasses ?>">
        <span class="flex items-center gap-3 min-w-0">
          <?= render_nav_icon($item['icon']) ?>
          <span class="sidebar-text truncate"><?= htmlspecialchars($item['label']) ?></span>
        </span>
        <?php if ($item['badge'] > 0): ?>
          <span class="sidebar-text inline-flex items-center justify-center px-2 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-100 text-emerald-700 tabular-nums"><?= (int) $item['badge'] ?></span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>

      <div class="pt-3 mt-3 border-t border-slate-100">
        <a href="logout.php" title="Log Out" class="flex items-center gap-3 px-5 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50/60 border-l-[3px] border-transparent transition">
          <svg class="w-[18px] h-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
          </svg>
          <span class="sidebar-text">Log Out</span>
        </a>
      </div>
    </nav>
  </div>

  <!-- Dark Emerald Gradient Status / Package Banner Card -->
  <div class="sidebar-banner p-4">
    <div class="rounded-xl p-4 text-white bg-gradient-to-br from-[#064E3B] via-[#065F46] to-[#047857] shadow-sm">
      <div class="w-7 h-7 rounded-lg bg-white/15 flex items-center justify-center mb-2.5">
        <svg class="w-4 h-4 text-emerald-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>
        </svg>
      </div>
      <?php if ($role === 'admin'): ?>
        <p class="text-sm font-bold leading-snug">Sistem IoT Aktif</p>
        <p class="text-[11px] text-emerald-100/90 mt-1 leading-relaxed">Endpoint ESP32 siap menerima data tiap 3 detik (Watchdog 15s).</p>
        <button type="button" onclick="copyEndpointUrl()" class="mt-3 w-full py-2 px-3 rounded-lg bg-brand hover:bg-brand-hover text-xs font-semibold text-white transition">
          Salin URL Endpoint API
        </button>
      <?php else: ?>
        <p class="text-sm font-bold leading-snug"><?= htmlspecialchars($ACTIVE_QUOTA['nama_paket'] ?? 'Paket Aktif') ?></p>
        <p class="text-[11px] text-emerald-100/90 mt-1 leading-relaxed tabular-nums">
          Aktif s/d <?= htmlspecialchars($ACTIVE_QUOTA['tgl_berakhir'] ?? '-') ?><br />
          Kuota: <?= (int) ($ACTIVE_QUOTA['maks_ruang'] ?? 1) ?> Ruang · <?= (int) ($ACTIVE_QUOTA['maks_perangkat'] ?? 1) ?> ESP32
        </p>
        <a href="ruang.php" class="mt-3 block text-center w-full py-2 px-3 rounded-lg bg-brand hover:bg-brand-hover text-xs font-semibold text-white transition">
          Kelola Ruang &amp; IoT
        </a>
      <?php endif; ?>
    </div>
  </div>
</aside>
