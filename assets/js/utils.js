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
  emerald: 'bg-emerald-100 text-emerald-800',
  amber: 'bg-amber-100 text-amber-800',
  red: 'bg-red-100 text-red-700',
  slate: 'bg-slate-100 text-slate-700',
  sky: 'bg-sky-100 text-sky-800',
};

function pill(text, tone = 'slate', withDot = false) {
  const dotColor = { emerald: 'bg-emerald-600', amber: 'bg-amber-500', red: 'bg-red-600', slate: 'bg-slate-400', sky: 'bg-sky-600' }[tone];
  return `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap ${PILL_TONES[tone] || PILL_TONES.slate}">${withDot ? `<span class="w-1.5 h-1.5 rounded-full ${dotColor}"></span>` : ''}${escapeHtml(text)}</span>`;
}

function formatTanggal(dateStr, withYear = true) {
  if (!dateStr) return '-';
  const d = new Date(String(dateStr).replace(' ', 'T'));
  if (Number.isNaN(d.getTime())) return escapeHtml(dateStr);
  return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', ...(withYear ? { year: 'numeric' } : {}) });
}

function sisaHariLabel(sisa) {
  const n = Number(sisa);
  if (sisa === null || sisa === undefined || Number.isNaN(n)) return { text: 'Belum ada paket', tone: 'slate' };
  if (n < 0) return { text: `Habis ${Math.abs(n)} hari lalu`, tone: 'red' };
  if (n === 0) return { text: 'Habis hari ini', tone: 'red' };
  if (n <= 7) return { text: `Sisa ${n} hari`, tone: 'amber' };
  return { text: `Sisa ${n} hari`, tone: 'emerald' };
}

function tableMessageRow(colspan, message, icon = 'inbox') {
  return `
    <tr>
      <td colspan="${colspan}" class="py-12 px-4 text-center">
        <div class="flex flex-col items-center gap-2 text-slate-500">
          <span class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400"><i data-lucide="${icon}" class="w-5 h-5"></i></span>
          <p class="text-sm">${escapeHtml(message)}</p>
        </div>
      </td>
    </tr>`;
}

function tableSkeletonRows(colspan, rows = 4) {
  return Array.from({ length: rows }, () => `
    <tr>${Array.from({ length: colspan }, (_, i) => `<td class="py-4 px-4"><div class="skeleton h-3.5 ${i === 0 ? 'w-32' : 'w-20'}"></div></td>`).join('')}</tr>
  `).join('');
}

function setSegmented(groupEl, value) {
  groupEl?.querySelectorAll('.seg-btn').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.value === value)));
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
