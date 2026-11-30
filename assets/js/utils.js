function refreshIcons() {
  if (window.lucide) {
    window.lucide.createIcons();
  }
}

function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, m => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  }[m]));
}

function formatRupiah(num) {
  return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
}

function formatDetikLalu(sec) {
  const s = Number(sec || 0);
  if (s < 60) return `${s} detik lalu`;
  if (s < 3600) return `${Math.floor(s / 60)} mnt lalu`;
  return `${Math.floor(s / 3600)} jam lalu`;
}

function showToast(message, type = 'success') {
  const container = document.getElementById('toastContainer');
  if (!container) return;

  const tones = {
    success: 'bg-emerald-600 text-white border-emerald-700',
    error: 'bg-red-600 text-white border-red-700',
    warning: 'bg-amber-500 text-white border-amber-600',
    info: 'bg-slate-900 text-white border-slate-800',
  };

  const el = document.createElement('div');
  el.className = `px-4 py-3 rounded-xl shadow-md border text-sm font-medium flex items-center justify-between gap-3 transition-all ${tones[type] || tones.info}`;
  el.innerHTML = `
    <span>${escapeHtml(message)}</span>
    <button type="button" onclick="this.parentElement.remove()" class="opacity-80 hover:opacity-100">
      <i data-lucide="x" class="w-4 h-4"></i>
    </button>
  `;
  container.appendChild(el);
  refreshIcons();
  setTimeout(() => el.remove(), 4200);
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

function openDrawer(title, htmlContent, subtitle = '') {
  const backdrop = document.getElementById('slideDrawerBackdrop');
  const panel = document.getElementById('slideDrawerPanel');
  if (!backdrop || !panel) return;

  document.getElementById('drawerTitle').textContent = title;
  const subEl = document.getElementById('drawerSubtitle');
  if (subtitle) {
    subEl.textContent = subtitle;
    subEl.classList.remove('hidden');
  } else {
    subEl.classList.add('hidden');
  }

  document.getElementById('drawerBody').innerHTML = htmlContent;
  refreshIcons();

  backdrop.classList.remove('hidden');
  requestAnimationFrame(() => {
    backdrop.classList.remove('opacity-0');
    panel.classList.remove('translate-x-full');
  });
}

function closeDrawer() {
  const backdrop = document.getElementById('slideDrawerBackdrop');
  const panel = document.getElementById('slideDrawerPanel');
  if (!backdrop || !panel) return;

  backdrop.classList.add('opacity-0');
  panel.classList.add('translate-x-full');
  setTimeout(() => backdrop.classList.add('hidden'), 200);
}

function copyEndpointUrl() {
  const basePath = window.location.pathname.replace(/\/pages\/[^/]*$/, '');
  const url = `${window.location.origin}${basePath}/api/iot_telemetry.php`;
  navigator.clipboard.writeText(url)
    .then(() => showToast('URL Endpoint ESP32 disalin: ' + url))
    .catch(() => showToast(url, 'info'));
}

function copyText(text, label = 'Teks') {
  navigator.clipboard.writeText(text).then(() => showToast(`${label} berhasil disalin.`));
}

document.addEventListener('DOMContentLoaded', refreshIcons);
