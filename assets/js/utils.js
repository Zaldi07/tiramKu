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

const PILL_TONES = {
  emerald: 'bg-emerald-100 text-emerald-700',
  amber: 'bg-amber-100 text-amber-700',
  red: 'bg-red-100 text-red-600',
  slate: 'bg-slate-100 text-slate-700',
  sky: 'bg-sky-100 text-sky-700',
};

function pill(text, tone = 'slate', extraClass = '') {
  return `<span class="inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap ${PILL_TONES[tone] || PILL_TONES.slate} ${extraClass}">${escapeHtml(text)}</span>`;
}

function formatTanggal(dateStr, withYear = true) {
  if (!dateStr) return '-';
  const d = new Date(String(dateStr).replace(' ', 'T'));
  if (Number.isNaN(d.getTime())) return escapeHtml(dateStr);
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', ...(withYear ? { year: 'numeric' } : {}) });
}

function tableMessageRow(colspan, message, icon = 'inbox') {
  return `
    <tr>
      <td colspan="${colspan}" class="py-10 px-4 text-center">
        <div class="flex flex-col items-center gap-2 text-slate-400">
          <i data-lucide="${icon}" class="w-5 h-5"></i>
          <p class="text-xs font-medium text-slate-500">${escapeHtml(message)}</p>
        </div>
      </td>
    </tr>`;
}

function tableSkeletonRows(colspan, rows = 4) {
  return Array.from({ length: rows }, () => `
    <tr>${Array.from({ length: colspan }, (_, i) => `<td class="py-4 px-4"><div class="skeleton h-3.5 ${i === 0 ? 'w-32' : 'w-20'}"></div></td>`).join('')}</tr>
  `).join('');
}

const SEG_ACTIVE_CLS = ['bg-white', 'text-slate-900', 'shadow-sm'];
const SEG_IDLE_CLS = ['text-slate-600', 'hover:text-slate-900'];

function setSegmented(groupEl, value) {
  groupEl?.querySelectorAll('[data-value]').forEach(b => {
    const active = b.dataset.value === value;
    b.setAttribute('aria-pressed', String(active));
    b.classList.remove(...SEG_ACTIVE_CLS, ...SEG_IDLE_CLS);
    b.classList.add(...(active ? SEG_ACTIVE_CLS : SEG_IDLE_CLS));
  });
}

function debounce(fn, wait = 250) {
  let t;
  return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), wait); };
}

function bindGlobalSearch(handler) {
  const input = document.getElementById('globalSearchInput');
  if (!input) return;
  input.addEventListener('input', debounce(() => handler(input.value.trim().toLowerCase()), 200));
}

function jsonAttr(obj) {
  return JSON.stringify(obj).replace(/&/g, '&amp;').replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', refreshIcons);
