<?php
$namaUser   = $CURRENT_USER['nama_lengkap'] ?? 'Pengguna';
$namaUsaha  = $CURRENT_USER['nama_usaha'] ?? 'TiramKu';
$isAdminNav = ($CURRENT_USER['role'] ?? '') === 'admin';
$roleLabel  = $isAdminNav ? 'Admin Teknisi' : $namaUsaha;
$initials   = strtoupper(substr($namaUser, 0, 2));

// Ambil judul singkat halaman dari $pageTitle (sebelum tanda "—")
$shortTitle = trim(explode('—', $pageTitle ?? 'TiramKu')[0]);
?>
<header class="sticky top-0 z-20 h-16 bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/85 border-b border-slate-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
  <div class="flex items-center gap-2.5 min-w-0">
    <!-- Tombol buka/tutup drawer sidebar di mobile -->
    <button type="button" id="mobileMenuBtn" onclick="toggleMobileSidebar()" aria-controls="appSidebar" aria-expanded="false" aria-label="Buka menu navigasi"
      class="lg:hidden w-9 h-9 -ml-1 rounded-lg flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition shrink-0">
      <i data-lucide="menu" class="w-5 h-5"></i>
    </button>

    <!-- Tombol tutup/buka sidebar di desktop -->
    <button type="button" id="desktopSidebarToggle" onclick="toggleSidebarCollapse()" aria-controls="appSidebar" aria-expanded="true" aria-label="Tutup sidebar" title="Tutup sidebar"
      class="hidden lg:flex w-9 h-9 -ml-1 rounded-lg items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition shrink-0">
      <i data-lucide="panel-left-close" class="w-[18px] h-[18px]"></i>
    </button>

    <span class="hidden lg:block h-5 w-px bg-slate-200 shrink-0" aria-hidden="true"></span>

    <span class="text-sm font-semibold text-slate-800 truncate"><?= htmlspecialchars($shortTitle) ?></span>
  </div>

  <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
    <span id="livePollingBadge" class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
      <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
      Live Sync
    </span>

    <div class="relative">
      <button type="button" id="notifBellBtn" onclick="toggleNotifDropdown()" aria-haspopup="true" aria-expanded="false" aria-label="Notifikasi"
        class="relative w-9 h-9 rounded-lg flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition">
        <i data-lucide="bell" class="w-[18px] h-[18px]"></i>
        <span id="notifUnreadBadge" class="hidden absolute top-0.5 right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center border-2 border-white tabular-nums">0</span>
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

    <a href="pengaturan.php" class="flex items-center gap-2.5 pl-1.5 sm:pl-3 sm:border-l border-slate-200 rounded-lg" title="Pengaturan akun">
      <span class="w-9 h-9 rounded-full bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700 font-bold text-xs">
        <?= htmlspecialchars($initials) ?>
      </span>
      <span class="hidden md:block leading-tight">
        <span class="block text-xs font-semibold text-slate-900 truncate max-w-[160px]"><?= htmlspecialchars($namaUser) ?></span>
        <span class="block text-[11px] text-slate-500 truncate max-w-[160px]"><?= htmlspecialchars($roleLabel) ?></span>
      </span>
    </a>
  </div>
</header>
