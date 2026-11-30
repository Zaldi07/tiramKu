/**
 * Auth Module (Login & Multi-Tenant Register + Upload Bukti Transfer)
 */

async function handleLoginSubmit(e) {
  e.preventDefault();
  const btn = document.getElementById('loginSubmitBtn');
  const errBox = document.getElementById('authErrorBox');
  const okBox = document.getElementById('authSuccessBox');
  errBox.classList.add('hidden');
  okBox.classList.add('hidden');

  const username = document.getElementById('username').value.trim();
  const password = document.getElementById('password').value;

  btn.disabled = true;
  btn.textContent = 'Memverifikasi...';

  try {
    const res = await fetch('../api/auth.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'login', username, password }),
    });
    const data = await res.json();
    if (!res.ok || data.status === 'error') {
      throw new Error(data.message || 'Login gagal.');
    }
    okBox.textContent = data.message;
    okBox.classList.remove('hidden');
    setTimeout(() => {
      window.location.href = data.data?.redirect || 'dashboard.php';
    }, 600);
  } catch (err) {
    errBox.textContent = err.message;
    errBox.classList.remove('hidden');
    btn.disabled = false;
    btn.textContent = 'Masuk ke Dashboard';
  }
}

async function loadPaketOptions() {
  const container = document.getElementById('paketListContainer');
  if (!container) return;
  try {
    const res = await fetch('../api/auth.php?action=paket');
    const json = await res.json();
    const list = json.data?.paket || [];
    container.innerHTML = list.map((p, idx) => `
      <label class="cursor-pointer block">
        <input type="radio" name="id_paket" value="${p.id_paket}" ${idx === 0 ? 'checked' : ''} class="peer sr-only" />
        <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/70 peer-checked:border-emerald-600 peer-checked:bg-emerald-50/70 transition">
          <div class="flex items-center justify-between">
            <span class="text-sm font-bold text-slate-900">${p.nama_paket}</span>
            <span class="text-xs font-bold text-emerald-700 tabular-nums">Rp ${Number(p.harga_bulanan).toLocaleString('id-ID')}/bln</span>
          </div>
          <p class="text-xs text-slate-500 mt-1 tabular-nums">Maks ${p.maks_ruang} Ruang · ${p.maks_perangkat} Unit ESP32</p>
        </div>
      </label>
    `).join('');
  } catch (err) {
    container.innerHTML = `<p class="text-xs text-red-600">Gagal memuat daftar paket: ${err.message}</p>`;
  }
}

function previewBuktiTransfer(input) {
  const previewWrap = document.getElementById('buktiPreviewWrap');
  const previewImg = document.getElementById('buktiPreviewImg');
  const file = input.files?.[0];
  if (!file) {
    previewWrap?.classList.add('hidden');
    return;
  }
  const reader = new FileReader();
  reader.onload = (ev) => {
    previewImg.src = ev.target.result;
    previewWrap.classList.remove('hidden');
  };
  reader.readAsDataURL(file);
}

async function handleRegisterSubmit(e) {
  e.preventDefault();
  const form = e.target;
  const btn = document.getElementById('registerSubmitBtn');
  const errBox = document.getElementById('authErrorBox');
  const okBox = document.getElementById('authSuccessBox');
  errBox.classList.add('hidden');
  okBox.classList.add('hidden');

  const formData = new FormData(form);
  formData.append('action', 'register');

  btn.disabled = true;
  btn.textContent = 'Mengunggah & Mendaftar...';

  try {
    const res = await fetch('../api/auth.php', {
      method: 'POST',
      body: formData,
    });
    const data = await res.json();
    if (!res.ok || data.status === 'error') {
      throw new Error(data.message || 'Registrasi gagal.');
    }
    okBox.textContent = data.message;
    okBox.classList.remove('hidden');
    form.reset();
    document.getElementById('buktiPreviewWrap')?.classList.add('hidden');
  } catch (err) {
    errBox.textContent = err.message;
    errBox.classList.remove('hidden');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Daftar & Kirim Bukti Transfer';
  }
}
