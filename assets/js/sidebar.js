const SIDEBAR_COLLAPSE_KEY = 'tiramku_sidebar_collapsed';
const desktopQuery = window.matchMedia('(min-width: 1024px)');

function syncDesktopToggle() {
  const btn = document.getElementById('desktopSidebarToggle');
  if (!btn) return;
  const collapsed = document.body.classList.contains('sidebar-collapsed');
  const label = collapsed ? 'Buka sidebar' : 'Tutup sidebar';
  const icon = collapsed ? 'panel-left-open' : 'panel-left-close';
  btn.title = label;
  btn.setAttribute('aria-label', label);
  btn.setAttribute('aria-expanded', String(!collapsed));
  btn.innerHTML = `<i data-lucide="${icon}" class="w-[18px] h-[18px]"></i>`;
  if (typeof refreshIcons === 'function') refreshIcons();
}

function toggleSidebarCollapse() {
  document.body.classList.toggle('sidebar-collapsed');
  const collapsed = document.body.classList.contains('sidebar-collapsed');
  localStorage.setItem(SIDEBAR_COLLAPSE_KEY, collapsed ? '1' : '0');
  syncDesktopToggle();
}

function isMobileSidebarOpen() {
  return document.body.classList.contains('mobile-nav-open');
}

function toggleMobileSidebar(forceOpen) {
  const open = typeof forceOpen === 'boolean' ? forceOpen : !isMobileSidebarOpen();
  const sidebar = document.getElementById('appSidebar');
  const trigger = document.getElementById('mobileMenuBtn');
  if (!sidebar) return;

  document.body.classList.toggle('mobile-nav-open', open);
  if (trigger) {
    const label = open ? 'Tutup menu navigasi' : 'Buka menu navigasi';
    const icon = open ? 'x' : 'menu';
    trigger.setAttribute('aria-expanded', String(open));
    trigger.setAttribute('aria-label', label);
    trigger.innerHTML = `<i data-lucide="${icon}" class="w-5 h-5"></i>`;
    if (typeof refreshIcons === 'function') refreshIcons();
  }

  if (open) {
    (sidebar.querySelector('[aria-current="page"]') || sidebar.querySelector('a'))?.focus({ preventScroll: true });
  } else if (trigger && document.activeElement && sidebar.contains(document.activeElement)) {
    trigger.focus({ preventScroll: true });
  }
}

function toggleNotifDropdown() {
  const dd = document.getElementById('notifDropdown');
  const btn = document.getElementById('notifBellBtn');
  if (!dd) return;
  document.getElementById('userMenuDropdown')?.classList.add('hidden');
  document.getElementById('userMenuBtn')?.setAttribute('aria-expanded', 'false');
  const willOpen = dd.classList.contains('hidden');
  dd.classList.toggle('hidden', !willOpen);
  btn?.setAttribute('aria-expanded', String(willOpen));
}

function toggleUserDropdown() {
  const dd = document.getElementById('userMenuDropdown');
  const btn = document.getElementById('userMenuBtn');
  if (!dd) return;
  document.getElementById('notifDropdown')?.classList.add('hidden');
  document.getElementById('notifBellBtn')?.setAttribute('aria-expanded', 'false');
  const willOpen = dd.classList.contains('hidden');
  dd.classList.toggle('hidden', !willOpen);
  btn?.setAttribute('aria-expanded', String(willOpen));
}

async function markAllNotifRead() {
  try {
    await apiFetch('../api/dashboard.php', {
      method: 'POST',
      body: { action: 'mark_notif_read' }
    });
    showToast('Semua notifikasi ditandai sudah dibaca.');
    document.getElementById('notifUnreadBadge')?.classList.add('hidden');
    if (typeof window.pollDashboard === 'function') {
      window.pollDashboard();
    }
  } catch (err) {
    showToast(err.message, 'error');
  }
}

if (localStorage.getItem(SIDEBAR_COLLAPSE_KEY) === '1') {
  document.body.classList.add('sidebar-collapsed');
}

desktopQuery.addEventListener('change', (e) => {
  if (e.matches && isMobileSidebarOpen()) {
    toggleMobileSidebar(false);
  }
});

document.addEventListener('DOMContentLoaded', () => {
  syncDesktopToggle();
  document.body.classList.add('sidebar-ready');

  document.querySelectorAll('#appSidebar a').forEach(a => {
    a.addEventListener('click', () => {
      if (!desktopQuery.matches) toggleMobileSidebar(false);
    });
  });

  document.addEventListener('click', (e) => {
    const dd = document.getElementById('notifDropdown');
    const btn = document.getElementById('notifBellBtn');
    if (dd && !dd.classList.contains('hidden') && !dd.contains(e.target) && !btn?.contains(e.target)) {
      dd.classList.add('hidden');
      btn?.setAttribute('aria-expanded', 'false');
    }
    const uDd = document.getElementById('userMenuDropdown');
    const uBtn = document.getElementById('userMenuBtn');
    if (uDd && !uDd.classList.contains('hidden') && !uDd.contains(e.target) && !uBtn?.contains(e.target)) {
      uDd.classList.add('hidden');
      uBtn?.setAttribute('aria-expanded', 'false');
    }
  });

  // Gesture swipe-left untuk menutup drawer di layar sentuh
  const sidebar = document.getElementById('appSidebar');
  let touchStartX = null;
  sidebar?.addEventListener('touchstart', (e) => { touchStartX = e.touches[0].clientX; }, { passive: true });
  sidebar?.addEventListener('touchend', (e) => {
    if (touchStartX === null) return;
    const delta = e.changedTouches[0].clientX - touchStartX;
    if (delta < -60 && isMobileSidebarOpen()) toggleMobileSidebar(false);
    touchStartX = null;
  }, { passive: true });
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') {
    if (isMobileSidebarOpen()) toggleMobileSidebar(false);
    if (typeof closeDrawer === 'function') closeDrawer();
    document.getElementById('notifDropdown')?.classList.add('hidden');
    document.getElementById('userMenuDropdown')?.classList.add('hidden');
  }
});
