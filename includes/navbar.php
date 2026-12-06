<?php
$namaUser   = $CURRENT_USER['nama_lengkap'] ?? 'Pengguna';
$namaDepan  = explode(' ', trim($namaUser))[0] ?: 'Pengguna';
$namaUsaha  = $CURRENT_USER['nama_usaha'] ?? 'TiramKu';
$isAdminNav = ($CURRENT_USER['role'] ?? '') === 'admin';
$roleLabel  = $isAdminNav ? 'Admin Teknisi' : $namaUsaha;
$initial    = strtoupper(substr($namaDepan, 0, 1));
?>
<header class="sticky top-0 z-20 h-16 bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
  <div class="flex items-center gap-2.5 min-w-0">
    <button type="button" id="mobileMenuBtn" onclick="toggleMobileSidebar()" aria-controls="appSidebar" aria-expanded="false" aria-label="Buka menu navigasi"
      class="lg:hidden w-9 h-9 -ml-1 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition shrink-0">
      <i data-lucide="menu" class="w-5 h-5"></i>
    </button>

    <button type="button" id="desktopSidebarToggle" onclick="toggleSidebarCollapse()" aria-controls="appSidebar" aria-expanded="true" aria-label="Tutup sidebar" title="Tutup sidebar"
      class="hidden lg:flex w-9 h-9 -ml-1 rounded-lg items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition shrink-0">
      <i data-lucide="panel-left-close" class="w-[18px] h-[18px]"></i>
    </button>

    <p class="text-sm font-medium text-slate-700 truncate">
      Selamat datang, <span class="font-semibold text-slate-900"><?= htmlspecialchars($namaDepan) ?></span>
    </p>
  </div>

  <div class="flex items-center gap-2 shrink-0">
    <div class="relative">
      <button type="button" id="notifBellBtn" onclick="toggleNotifDropdown()" aria-haspopup="true" aria-expanded="false" aria-label="Notifikasi"
        class="relative w-9 h-9 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition">
        <i data-lucide="bell" class="w-[18px] h-[18px]"></i>
        <span id="notifUnreadBadge" class="hidden absolute top-1 right-1 min-w-[16px] h-4 px-1 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center border-2 border-white tabular-nums">0</span>
      </button>

      <div id="notifDropdown" class="hidden absolute right-0 mt-2 w-[min(20rem,calc(100vw-2rem))] bg-white border border-slate-200 rounded-xl shadow-lg z-50 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
          <span class="text-xs font-bold text-slate-900">Peringatan Iklim &amp; Sistem</span>
          <button type="button" onclick="markAllNotifRead()" class="text-[11px] font-semibold text-emerald-700 hover:text-emerald-800">Tandai dibaca</button>
        </div>
        <div id="notifListContainer" class="max-h-72 overflow-y-auto divide-y divide-slate-100 text-xs">
          <p class="p-4 text-center text-slate-500">Belum ada notifikasi baru.</p>
        </div>
        <?php if ($isAdminNav): ?>
          <a href="perangkat.php" class="block px-4 py-2.5 border-t border-slate-100 text-center text-xs font-semibold text-emerald-700 hover:bg-slate-50">Lihat Semua TiramHub</a>
        <?php endif; ?>
      </div>
    </div>

    <span class="h-5 w-px bg-slate-200 mx-1" aria-hidden="true"></span>

    <div class="relative">
      <button type="button" id="userMenuBtn" onclick="toggleUserDropdown()" aria-haspopup="true" aria-expanded="false"
        class="flex items-center gap-2 py-1 pl-1 pr-2 rounded-full hover:bg-slate-100 transition">
        <span class="w-8 h-8 rounded-full bg-brand text-white text-xs font-semibold flex items-center justify-center shrink-0">
          <?= htmlspecialchars($initial) ?>
        </span>
        <span class="hidden sm:inline text-sm font-semibold text-slate-800 max-w-[120px] truncate"><?= htmlspecialchars($namaDepan) ?></span>
        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400"></i>
      </button>

      <div id="userMenuDropdown" class="hidden absolute right-0 mt-2 w-52 bg-white border border-slate-200 rounded-xl shadow-lg z-50 overflow-hidden py-1">
        <div class="px-3.5 py-2.5 border-b border-slate-100">
          <p class="text-xs font-semibold text-slate-900 truncate"><?= htmlspecialchars($namaUser) ?></p>
          <p class="text-[11px] text-slate-500 truncate mt-0.5"><?= htmlspecialchars($roleLabel) ?></p>
        </div>
        <a href="pengaturan.php" class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
          <i data-lucide="settings" class="w-4 h-4 text-slate-400"></i>
          <span>Pengaturan</span>
        </a>
        <a href="logout.php" class="flex items-center gap-2.5 px-3.5 py-2 text-xs font-medium text-red-600 hover:bg-red-50">
          <i data-lucide="log-out" class="w-4 h-4"></i>
          <span>Keluar</span>
        </a>
      </div>
    </div>
  </div>
</header>
