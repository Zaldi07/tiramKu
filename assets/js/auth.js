let currentRegisterStep = 1;
let cachedPaketList = [];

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
    cachedPaketList = json.data?.paket || [];

    const tierImages = [
      '../assets/img/paket-starter.jpg',
      '../assets/img/paket-pro.jpg',
      '../assets/img/paket-enterprise.jpg',
    ];
    const tierNotes = [
      'Skala kumbung awal',
      'Skala kebun berkembang',
      'Skala produksi besar',
    ];

    container.innerHTML = cachedPaketList.map((p, idx) => {
      const img = tierImages[idx] || tierImages[0];
      const note = tierNotes[idx] || '';
      return `
        <label class="cursor-pointer block group">
          <input type="radio" name="id_paket" value="${p.id_paket}" ${idx === 0 ? 'checked' : ''} onchange="updateSelectedPaketSummary()" class="peer sr-only" />
          <div class="rounded-xl border border-slate-200 bg-white overflow-hidden peer-checked:border-brand peer-checked:ring-1 peer-checked:ring-brand peer-checked:bg-emerald-50/30 hover:border-slate-300 transition h-full flex flex-col">
            <div class="h-24 w-full bg-slate-100 overflow-hidden">
              <img src="${img}" alt="${p.nama_paket}" class="w-full h-full object-cover group-hover:scale-[1.02] transition duration-300" />
            </div>
            <div class="p-3.5 flex-1 flex flex-col justify-between gap-3">
              <div class="flex items-start justify-between gap-2">
                <div>
                  <p class="text-[13px] font-bold text-slate-900 leading-snug">${p.nama_paket}</p>
                  <p class="text-[11px] text-slate-500 mt-0.5">${note}</p>
                </div>
                <span class="mt-0.5 w-4 h-4 rounded-full border border-slate-300 peer-checked:border-brand flex items-center justify-center shrink-0">
                  <span class="w-2 h-2 rounded-full bg-brand opacity-0 group-has-[input:checked]:opacity-100 transition"></span>
                </span>
              </div>
              <div class="pt-2.5 border-t border-slate-100 space-y-0.5">
                <p class="text-sm font-bold text-slate-900 tabular-nums">Rp ${Number(p.harga_bulanan).toLocaleString('id-ID')}<span class="text-[11px] font-normal text-slate-500">/bln</span></p>
                <p class="text-[11px] text-slate-500 tabular-nums">${p.maks_ruang} Ruang · ${p.maks_perangkat} TiramHub</p>
              </div>
            </div>
          </div>
        </label>
      `;
    }).join('');
    updateSelectedPaketSummary();
  } catch (err) {
    container.innerHTML = `<p class="text-xs text-red-600">Gagal memuat daftar paket: ${err.message}</p>`;
  }
}

function updateSelectedPaketSummary() {
  const summaryEl = document.getElementById('selectedPaketSummary');
  if (!summaryEl || !cachedPaketList.length) return;

  const checked = document.querySelector('input[name="id_paket"]:checked');
  const selectedId = Number(checked?.value || cachedPaketList[0].id_paket);
  const paket = cachedPaketList.find(p => Number(p.id_paket) === selectedId) || cachedPaketList[0];

  summaryEl.textContent = `${paket.nama_paket} — Rp ${Number(paket.harga_bulanan).toLocaleString('id-ID')}`;
}

function validateStep(step) {
  const errBox = document.getElementById('authErrorBox');
  errBox?.classList.add('hidden');

  if (step === 1) {
    const stepEl = document.getElementById('registerStep1');
    const fields = stepEl ? Array.from(stepEl.querySelectorAll('input, textarea')) : [];
    for (const field of fields) {
      if (!field.checkValidity()) {
        field.reportValidity();
        return false;
      }
    }
  }

  if (step === 2) {
    const checked = document.querySelector('input[name="id_paket"]:checked');
    if (!checked) {
      if (errBox) {
        errBox.textContent = 'Silakan pilih salah satu paket langganan terlebih dahulu.';
        errBox.classList.remove('hidden');
      }
      return false;
    }
  }

  return true;
}

function goToRegisterStep(targetStep) {
  if (targetStep > currentRegisterStep && !validateStep(currentRegisterStep)) {
    return;
  }

  currentRegisterStep = targetStep;
  [1, 2, 3].forEach((step) => {
    const panel = document.getElementById(`registerStep${step}`);
    const tab = document.getElementById(`stepTab${step}`);
    const dot = document.getElementById(`stepDot${step}`);
    const label = document.getElementById(`stepLabel${step}`);

    if (panel) {
      panel.classList.toggle('hidden', step !== targetStep);
    }

    if (tab && dot && label) {
      if (step < targetStep) {
        tab.className = 'flex items-center gap-2 pb-2.5 border-b-2 border-emerald-200 transition';
        dot.className = 'w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center bg-emerald-100 text-emerald-700 shrink-0';
        label.className = 'text-xs font-medium text-emerald-700';
      } else if (step === targetStep) {
        tab.className = 'flex items-center gap-2 pb-2.5 border-b-2 border-brand transition';
        dot.className = 'w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center bg-brand text-white shrink-0';
        label.className = 'text-xs font-semibold text-slate-900';
      } else {
        tab.className = 'flex items-center gap-2 pb-2.5 border-b-2 border-transparent transition';
        dot.className = 'w-5 h-5 rounded-full text-[11px] font-bold flex items-center justify-center bg-slate-100 text-slate-500 shrink-0';
        label.className = 'text-xs font-medium text-slate-400';
      }
    }
  });

  if (targetStep === 3) {
    updateSelectedPaketSummary();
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
    goToRegisterStep(1);
  } catch (err) {
    errBox.textContent = err.message;
    errBox.classList.remove('hidden');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Daftar & Kirim Bukti Transfer';
  }
}
