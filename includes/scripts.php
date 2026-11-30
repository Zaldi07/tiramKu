<?php
// Helper JS global (toast, fetch API, drawer, dan toggle sidebar)
?>
<script>
  window.TIRAMKU_ROLE = <?= json_encode($_SESSION['role'] ?? 'petani') ?>;
  window.TIRAMKU_TENANT = <?= (int) ($_SESSION['id_tenant'] ?? 0) ?>;

  function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const colors = {
      success: 'bg-emerald-600 text-white border-emerald-700',
      error: 'bg-red-600 text-white border-red-700',
      warning: 'bg-amber-500 text-white border-amber-600',
      info: 'bg-slate-900 text-white border-slate-800',
    };
    const el = document.createElement('div');
    el.className = `px-4 py-3 rounded-xl shadow-lg border text-sm font-medium flex items-center justify-between gap-3 transition-all ${colors[type] || colors.info}`;
    el.innerHTML = `<span>${escapeHtml(message)}</span><button onclick="this.parentElement.remove()" class="opacity-80 hover:opacity-100 text-xs font-bold">✕</button>`;
    container.appendChild(el);
    setTimeout(() => el.remove(), 4200);
  }

  function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, m => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
  }

  function formatRupiah(num) {
    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
  }

  async function apiFetch(url, options = {}) {
    const opts = { credentials: 'same-origin', ...options };
    if (opts.body && !(opts.body instanceof FormData) && typeof opts.body === 'object') {
      opts.headers = { 'Content-Type': 'application/json', ...(opts.headers || {}) };
      opts.body = JSON.stringify(opts.body);
    }
    const res = await fetch(url, opts);
    const data = await res.json().catch(() => ({ status: 'error', message: 'Respons server tidak valid.' }));
    if (!res.ok || data.status === 'error') {
      throw new Error(data.message || `HTTP Error ${res.status}`);
    }
    return data;
  }

  // Right Slide-Over Drawer
  function openDrawer(title, htmlContent, subtitle = '') {
    const backdrop = document.getElementById('slideDrawerBackdrop');
    const panel = document.getElementById('slideDrawerPanel');
    document.getElementById('drawerTitle').textContent = title;
    const subEl = document.getElementById('drawerSubtitle');
    if (subtitle) {
      subEl.textContent = subtitle;
      subEl.classList.remove('hidden');
    } else {
      subEl.classList.add('hidden');
    }
    document.getElementById('drawerBody').innerHTML = htmlContent;
    backdrop.classList.remove('hidden');
    requestAnimationFrame(() => {
      backdrop.classList.remove('opacity-0');
      panel.classList.remove('translate-x-full');
    });
  }

  function closeDrawer() {
    const backdrop = document.getElementById('slideDrawerBackdrop');
    const panel = document.getElementById('slideDrawerPanel');
    backdrop.classList.add('opacity-0');
    panel.classList.add('translate-x-full');
    setTimeout(() => backdrop.classList.add('hidden'), 200);
  }

  // Sidebar Collapse (Desktop) & Mobile Drawer
  function toggleSidebarCollapse() {
    document.body.classList.toggle('sidebar-collapsed');
    localStorage.setItem('tiramku_sidebar_collapsed', document.body.classList.contains('sidebar-collapsed') ? '1' : '0');
  }

  function toggleMobileSidebar(open) {
    const sb = document.getElementById('appSidebar');
    const ov = document.getElementById('mobileSidebarOverlay');
    if (open) {
      sb.classList.remove('-translate-x-full');
      ov.classList.remove('hidden');
    } else {
      sb.classList.add('-translate-x-full');
      ov.classList.add('hidden');
    }
  }

  // Restore sidebar state
  if (localStorage.getItem('tiramku_sidebar_collapsed') === '1') {
    document.body.classList.add('sidebar-collapsed');
  }

  // ⌘K / Ctrl+K Global Search Focus
  document.addEventListener('keydown', (e) => {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      document.getElementById('globalSearchInput')?.focus();
    }
    if (e.key === 'Escape') {
      closeDrawer();
      document.getElementById('notifDropdown')?.classList.add('hidden');
    }
  });

  // Notification Dropdown
  function toggleNotifDropdown() {
    document.getElementById('notifDropdown')?.classList.toggle('hidden');
  }

  async function markAllNotifRead() {
    try {
      await apiFetch('../api/dashboard.php', { method: 'POST', body: { action: 'mark_notif_read' } });
      showToast('Semua notifikasi ditandai sudah dibaca.');
      document.getElementById('notifUnreadBadge')?.classList.add('hidden');
      if (typeof window.pollDashboard === 'function') window.pollDashboard();
    } catch (e) {
      showToast(e.message, 'error');
    }
  }

  function copyEndpointUrl() {
    const basePath = window.location.pathname.replace(/\/pages\/[^/]*$/, '');
    const url = `${window.location.origin}${basePath}/api/iot_telemetry.php`;
    navigator.clipboard.writeText(url).then(() => {
      showToast('URL Endpoint ESP32 disalin: ' + url);
    }).catch(() => {
      showToast(url, 'info');
    });
  }

  function copyText(text, label = 'Teks') {
    navigator.clipboard.writeText(text).then(() => showToast(`${label} berhasil disalin!`));
  }
</script>
</body>
</html>
