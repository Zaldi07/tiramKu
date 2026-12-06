<?php
$currentFile = basename($_SERVER['PHP_SELF']);
$namaUser  = $CURRENT_USER['nama_lengkap'] ?? 'Pengguna';
$namaUsaha = $CURRENT_USER['nama_usaha'] ?? 'TiramKu';
$roleLabel = ($CURRENT_USER['role'] ?? '') === 'admin' ? 'Admin Teknisi' : $namaUsaha;
$initials  = strtoupper(substr($namaUser, 0, 2));
?>
<header class="sticky top-0 z-20 h-16 bg-white border-b border-slate-200 px-4 lg:px-6 flex items-center justify-between gap-4">
  <div class="flex items-center gap-3 flex-1 max-w-md">
    <button type="button" onclick="toggleMobileSidebar(true)" class="lg:hidden w-9 h-9 rounded-lg border border-slate-200 bg-slate-50 flex items-center justify-center text-slate-600 hover:bg-slate-100">
      <i data-lucide="menu" class="w-5 h-5"></i>
    </button>

    <?php if ($currentFile !== 'pengaturan.php'): ?>
    <div class="relative flex-1">
      <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
      <input id="globalSearchInput" type="text" placeholder="Cari mitra, perangkat, batch baglog..."
        style="padding-left: 2.5rem; padding-right: 3rem;"
        class="w-full h-9 pl-9 pr-12 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-800 placeholder:text-slate-400" />
      <kbd class="hidden sm:inline-flex items-center px-1.5 py-0.5 text-[11px] font-semibold text-slate-400 bg-white border border-slate-200 rounded absolute right-2 top-1/2 -translate-y-1/2">⌘K</kbd>
    </div>
    <?php endif; ?>
  </div>

  <div class="flex items-center gap-3">
    <span id="livePollingBadge" class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/70">
      <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
      Live Sync
    </span>

    <div class="relative">
      <button type="button" id="notifBellBtn" onclick="toggleNotifDropdown()" class="relative w-9 h-9 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-600 hover:bg-slate-100 transition">
        <i data-lucide="bell" class="w-[18px] h-[18px]"></i>
        <span id="notifUnreadBadge" class="hidden absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center border-2 border-white tabular-nums">0</span>
      </button>

      <div id="notifDropdown" class="hidden absolute right-0 mt-2 w-80 bg-white border border-slate-200 rounded-xl shadow-lg z-50 overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
          <span class="text-xs font-bold text-slate-900">Peringatan Iklim &amp; Sistem</span>
          <button type="button" onclick="markAllNotifRead()" class="text-[11px] font-semibold text-emerald-600 hover:text-emerald-700">Tandai dibaca</button>
        </div>
        <div id="notifListContainer" class="max-h-72 overflow-y-auto divide-y divide-slate-100 text-xs">
          <p class="p-4 text-center text-slate-400">Belum ada notifikasi baru.</p>
        </div>
      </div>
    </div>

    <<?php if ($currentFile !== 'pengaturan.php'): ?>
    <a href="pengaturan.php" class="flex items-center gap-2.5 pl-2 border-l border-slate-200">
      <div class="w-9 h-9 rounded-full bg-emerald-50 border border-emerald-200 flex items-center justify-center text-emerald-700 font-bold text-xs">
        <?= htmlspecialchars($initials) ?>
      </div>
      <div class="hidden sm:block leading-tight">
        <p class="text-xs font-semibold text-slate-900"><?= htmlspecialchars($namaUser) ?></p>
        <p class="text-[11px] text-slate-500 truncate max-w-[140px]"><?= htmlspecialchars($roleLabel) ?></p>
      </div>
    </a>
    <?php endif; ?>
  </div>
</header>
