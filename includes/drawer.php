<div id="slideDrawerBackdrop" class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px] z-40 hidden transition-opacity opacity-0" onclick="closeDrawer()"></div>

<aside id="slideDrawerPanel" role="dialog" aria-modal="true" aria-labelledby="drawerTitle" class="fixed inset-y-0 right-0 w-full sm:max-w-md bg-white shadow-drawer border-l border-slate-200 z-50 transform translate-x-full transition-transform duration-200 ease-out flex flex-col">
  <div class="min-h-16 py-3 px-5 sm:px-6 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
    <div class="min-w-0">
      <h2 id="drawerTitle" class="text-base font-bold text-slate-900">Panel Aksi</h2>
      <p id="drawerSubtitle" class="text-xs text-slate-500 hidden"></p>
    </div>
    <button type="button" onclick="closeDrawer()" aria-label="Tutup panel" class="w-9 h-9 shrink-0 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition">
      <i data-lucide="x" class="w-4 h-4"></i>
    </button>
  </div>

  <div id="drawerBody" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-4"></div>
</aside>

<div id="toastContainer" class="fixed bottom-4 left-4 right-4 sm:left-auto sm:right-5 sm:bottom-5 z-[60] flex flex-col gap-2 sm:max-w-sm" role="status" aria-live="polite"></div>
