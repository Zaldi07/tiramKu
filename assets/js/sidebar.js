function toggleSidebarCollapse() {
  document.body.classList.toggle('sidebar-collapsed');
  const isCollapsed = document.body.classList.contains('sidebar-collapsed') ? '1' : '0';
  localStorage.setItem('tiramku_sidebar_collapsed', isCollapsed);
}

function toggleMobileSidebar(open) {
  const sidebar = document.getElementById('appSidebar');
  const overlay = document.getElementById('mobileSidebarOverlay');
  if (!sidebar || !overlay) return;

  if (open) {
    sidebar.classList.remove('-translate-x-full');
    overlay.classList.remove('hidden');
  } else {
    sidebar.classList.add('-translate-x-full');
    overlay.classList.add('hidden');
  }
}

function toggleNotifDropdown() {
  document.getElementById('notifDropdown')?.classList.toggle('hidden');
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

if (localStorage.getItem('tiramku_sidebar_collapsed') === '1') {
  document.body.classList.add('sidebar-collapsed');
}

document.addEventListener('keydown', (e) => {
  if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault();
    document.getElementById('globalSearchInput')?.focus();
  }
  if (e.key === 'Escape') {
    if (typeof closeDrawer === 'function') closeDrawer();
    document.getElementById('notifDropdown')?.classList.add('hidden');
  }
});
