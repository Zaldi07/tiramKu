<?php
// Panel slide-over di sisi kanan untuk form input/edit & pratinjau bukti transfer
?>
<div id="slideDrawerBackdrop" class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px] z-40 hidden transition-opacity opacity-0" onclick="closeDrawer()"></div>

<aside id="slideDrawerPanel" class="fixed inset-y-0 right-0 w-full max-w-md bg-white shadow-drawer border-l border-slate-200 z-50 transform translate-x-full transition-transform duration-200 flex flex-col">
  <div class="h-16 px-6 border-b border-slate-200 flex items-center justify-between shrink-0">
    <div>
      <h2 id="drawerTitle" class="text-base font-bold text-slate-900">Panel Aksi</h2>
      <p id="drawerSubtitle" class="text-xs text-slate-500 hidden"></p>
    </div>
    <button type="button" onclick="closeDrawer()" class="w-8 h-8 rounded-lg bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition">
      ✕
    </button>
  </div>

  <div id="drawerBody" class="flex-1 overflow-y-auto p-6 space-y-4">
    <!-- Dynamic form / preview content injected via JS -->
  </div>
</aside>

<!-- Toast Notification Container -->
<div id="toastContainer" class="fixed bottom-5 right-5 z-[60] flex flex-col gap-2 max-w-sm"></div>
