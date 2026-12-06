<?php
$currentFile = basename($_SERVER['PHP_SELF']);
$role        = $_SESSION['role'] ?? 'petani';
$idTenant    = (int) ($_SESSION['id_tenant'] ?? 0);

if ($role === 'admin') {
    $menuSections = [
        [
            'label' => 'Utama',
            'items' => [
                ['href' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
            ],
        ],
        [
            'label' => 'Manajemen',
            'items' => [
                ['href' => 'aktivasi.php', 'label' => 'Verifikasi', 'icon' => 'user-check', 'badge' => get_pending_verifikasi_count($conn),     'tone' => 'amber', 'hint' => 'menunggu verifikasi'],
                ['href' => 'mitra.php',    'label' => 'Mitra',      'icon' => 'building-2', 'badge' => get_expiring_subscription_count($conn), 'tone' => 'amber', 'hint' => 'langganan habis ≤ 7 hari'],
                ['href' => 'paket.php',    'label' => 'Paket',      'icon' => 'package'],
            ],
        ],
        [
            'label' => 'Perangkat',
            'items' => [
                ['href' => 'perangkat.php', 'label' => 'TiramHub', 'icon' => 'cpu', 'badge' => get_offline_device_count($conn), 'tone' => 'red', 'hint' => 'perangkat offline'],
            ],
        ],
        [
            'label' => 'Laporan',
            'items' => [
                ['href' => 'laporan.php', 'label' => 'Laporan', 'icon' => 'bar-chart-3'],
            ],
        ],
    ];
} else {
    $menuSections = [
        [
            'label' => 'Operasional Kebun',
            'items' => [
                ['href' => 'dashboard.php', 'label' => 'Dashboard',     'icon' => 'layout-dashboard'],
                ['href' => 'ruang.php',     'label' => 'Ruang & Iklim', 'icon' => 'thermometer'],
                ['href' => 'baglog.php',    'label' => 'Data Baglog',   'icon' => 'layers', 'badge' => get_h7_baglog_count($conn, $idTenant), 'tone' => 'amber', 'hint' => 'baglog mendekati afkir'],
                ['href' => 'panen.php',     'label' => 'Catatan Panen', 'icon' => 'sprout'],
                ['href' => 'perangkat.php', 'label' => 'TiramHub Saya', 'icon' => 'cpu'],
            ],
        ],
    ];
}

$badgeTones = [
    'amber'   => ['pill' => 'bg-amber-100 text-amber-800',     'dot' => 'bg-amber-500'],
    'red'     => ['pill' => 'bg-red-100 text-red-700',         'dot' => 'bg-red-500'],
    'emerald' => ['pill' => 'bg-emerald-100 text-emerald-800', 'dot' => 'bg-emerald-500'],
];

function sidebar_link_class(bool $active): string
{
    return $active
        ? 'sidebar-link is-active bg-emerald-50 text-emerald-800 font-semibold'
        : 'sidebar-link text-slate-600 hover:bg-slate-100 hover:text-slate-900 font-medium';
}
?>
<div id="mobileSidebarOverlay" class="fixed inset-0 z-30 bg-slate-900/45 transition-opacity duration-200 lg:hidden" onclick="toggleMobileSidebar(false)" aria-hidden="true"></div>

<<<<<<< HEAD
<aside id="appSidebar" aria-label="Navigasi utama"
  class="fixed inset-y-0 left-0 z-40 w-72 max-w-[85vw] lg:w-64 bg-white border-r border-slate-200 flex flex-col transition-[transform,width] duration-200 ease-out">
=======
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
>>>>>>> 547bb008373d907f8af2151b96b32db4cdfef6e9

  <div class="sidebar-header h-16 px-4 border-b border-slate-200 flex items-center justify-between gap-2 shrink-0">
    <a href="dashboard.php" class="flex items-center gap-2.5 min-w-0 rounded-lg">
      <span class="w-8 h-8 rounded-lg bg-brand flex items-center justify-center text-white shrink-0">
        <i data-lucide="sprout" class="w-4 h-4"></i>
      </span>
      <span class="sidebar-text leading-tight min-w-0">
        <span class="block text-[15px] font-bold tracking-tight text-slate-900">TiramKu</span>
        <span class="block text-[11px] font-medium text-slate-500 truncate"><?= $role === 'admin' ? 'Konsol Admin' : 'Kebun Pintar' ?></span>
      </span>
    </a>
    <button type="button" onclick="toggleMobileSidebar(false)" aria-label="Tutup menu"
      class="lg:hidden w-9 h-9 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition shrink-0">
      <i data-lucide="x" class="w-5 h-5"></i>
    </button>
  </div>

  <nav class="flex-1 min-h-0 overflow-y-auto overscroll-contain py-3 px-3" aria-label="Menu">
    <?php foreach ($menuSections as $sIdx => $section): ?>
      <div class="sidebar-section <?= $sIdx > 0 ? 'mt-4' : '' ?>">
        <p class="sidebar-section-label px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400"><?= htmlspecialchars($section['label']) ?></p>
        <ul class="space-y-0.5">
          <?php foreach ($section['items'] as $item):
            $isActive = ($currentFile === $item['href']);
            $badge    = (int) ($item['badge'] ?? 0);
            $tone     = $badgeTones[$item['tone'] ?? 'emerald'];
            $tooltip  = $item['label'] . ($badge > 0 ? " · {$badge} " . ($item['hint'] ?? '') : '');
          ?>
            <li>
              <a href="<?= $item['href'] ?>" title="<?= htmlspecialchars($tooltip) ?>" <?= $isActive ? 'aria-current="page"' : '' ?>
                class="<?= sidebar_link_class($isActive) ?> relative flex items-center gap-3 h-10 px-3 rounded-lg text-sm transition-colors">
                <span class="relative shrink-0">
                  <i data-lucide="<?= htmlspecialchars($item['icon']) ?>" class="w-[18px] h-[18px] <?= $isActive ? 'text-emerald-600' : 'text-slate-400' ?>"></i>
                  <?php if ($badge > 0): ?>
                    <span class="sidebar-dot absolute -top-1 -right-1 w-2 h-2 rounded-full ring-2 ring-white <?= $tone['dot'] ?>"></span>
                  <?php endif; ?>
                </span>
                <span class="sidebar-text flex-1 truncate"><?= htmlspecialchars($item['label']) ?></span>
                <?php if ($badge > 0): ?>
                  <span class="sidebar-text min-w-[22px] h-5 px-1.5 inline-flex items-center justify-center rounded-full text-[11px] font-semibold tabular-nums <?= $tone['pill'] ?>"><?= $badge ?></span>
                <?php endif; ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
  </nav>

  <div class="shrink-0 border-t border-slate-200 p-3 space-y-2">
    <div class="sidebar-banner rounded-xl p-3.5 bg-slate-50 border border-slate-200">
      <?php if ($role === 'admin'): ?>
        <div class="flex items-center gap-2 text-xs font-semibold text-slate-800">
          <i data-lucide="radio" class="w-4 h-4 text-emerald-600 shrink-0"></i>
          <span>Endpoint Telemetri</span>
        </div>
        <p class="text-[11px] text-slate-500 mt-1 leading-relaxed">Sinkron 3 detik · watchdog 15 detik.</p>
        <button type="button" onclick="copyEndpointUrl()" class="mt-2.5 w-full h-8 rounded-lg bg-white border border-slate-200 hover:border-slate-300 hover:bg-slate-100 text-xs font-semibold text-slate-700 flex items-center justify-center gap-1.5 transition">
          <i data-lucide="copy" class="w-3.5 h-3.5"></i>
          <span>Salin URL API</span>
        </button>
      <?php else: ?>
        <div class="flex items-center justify-between gap-2 text-xs font-semibold text-slate-800">
          <span class="truncate"><?= htmlspecialchars($ACTIVE_QUOTA['nama_paket'] ?? 'Paket Aktif') ?></span>
          <i data-lucide="shield-check" class="w-4 h-4 text-emerald-600 shrink-0"></i>
        </div>
        <p class="text-[11px] text-slate-500 mt-1 leading-relaxed tabular-nums">
          Berlaku s/d <?= htmlspecialchars($ACTIVE_QUOTA['tgl_berakhir'] ?? '-') ?><br />
          Kuota <?= (int) ($ACTIVE_QUOTA['maks_ruang'] ?? 1) ?> ruang · <?= (int) ($ACTIVE_QUOTA['maks_perangkat'] ?? 1) ?> TiramHub
        </p>
      <?php endif; ?>
    </div>

    <ul class="space-y-0.5">
      <li>
        <a href="pengaturan.php" title="Pengaturan" <?= $currentFile === 'pengaturan.php' ? 'aria-current="page"' : '' ?>
          class="<?= sidebar_link_class($currentFile === 'pengaturan.php') ?> flex items-center gap-3 h-10 px-3 rounded-lg text-sm transition-colors">
          <i data-lucide="settings" class="w-[18px] h-[18px] shrink-0 <?= $currentFile === 'pengaturan.php' ? 'text-emerald-600' : 'text-slate-400' ?>"></i>
          <span class="sidebar-text truncate">Pengaturan</span>
        </a>
      </li>
      <li>
        <a href="logout.php" title="Keluar" class="sidebar-link flex items-center gap-3 h-10 px-3 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50 transition-colors">
          <i data-lucide="log-out" class="w-[18px] h-[18px] shrink-0"></i>
          <span class="sidebar-text truncate">Keluar</span>
        </a>
      </li>
    </ul>
  </div>
</aside>
