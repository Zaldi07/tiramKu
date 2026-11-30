/**
 * Real-Time Dashboard Monitoring (3s Polling + Chart.js + 25-Segment Gauge)
 * Mendukung tampilan Admin (Multi-Tenant Billing & ESP32) dan Petani (Iklim, Aktuator, Baglog, Grade A)
 */

let climateChartInstance = null;
let actuatorBarInstance = null;
let latestDashboardData = null;
let selectedRuangId = 0;

function formatDetikLalu(sec) {
  const s = Number(sec || 0);
  if (s < 60) return `${s} detik lalu`;
  if (s < 3600) return `${Math.floor(s / 60)} mnt lalu`;
  return `${Math.floor(s / 3600)} jam lalu`;
}

/**
 * Render Diagram Setengah Lingkaran Bersegmen (25 Segmen Radial SVG)
 */
function renderSegmentedGauge(pct) {
  const container = document.getElementById('segmentedGaugeSvg');
  if (!container) return;
  const clamped = Math.max(0, Math.min(100, Math.round(pct || 0)));
  const totalSegments = 25;
  const activeCount = Math.round((clamped / 100) * totalSegments);
  const cx = 110;
  const cy = 108;
  const rIn = 74;
  const rOut = 98;

  let paths = '';
  for (let i = 0; i < totalSegments; i++) {
    const angle = -Math.PI + (i * Math.PI) / (totalSegments - 1);
    const x1 = (cx + rIn * Math.cos(angle)).toFixed(1);
    const y1 = (cy + rIn * Math.sin(angle)).toFixed(1);
    const x2 = (cx + rOut * Math.cos(angle)).toFixed(1);
    const y2 = (cy + rOut * Math.sin(angle)).toFixed(1);
    const color = i < activeCount ? '#16A34A' : '#E2E8F0';
    paths += `<line x1="${x1}" y1="${y1}" x2="${x2}" y2="${y2}" stroke="${color}" stroke-width="6.5" stroke-linecap="round" />`;
  }

  container.innerHTML = `<svg viewBox="0 0 220 120" class="w-full max-w-[230px] mx-auto overflow-visible">${paths}</svg>`;
  const pctEl = document.getElementById('gaugePctText');
  if (pctEl) pctEl.textContent = `${clamped}%`;
}

function updateClimateChart(series) {
  const canvas = document.getElementById('climateLineChart');
  if (!canvas) return;
  const labels = series.length ? series.map(s => s.jam) : ['08:00', '10:00', '12:00', '14:00'];
  const suhuData = series.length ? series.map(s => Number(s.suhu)) : [0, 0, 0, 0];
  const lembapData = series.length ? series.map(s => Number(s.kelembapan)) : [0, 0, 0, 0];

  if (!climateChartInstance) {
    const ctx = canvas.getContext('2d');
    const grad = ctx.createLinearGradient(0, 0, 0, 200);
    grad.addColorStop(0, 'rgba(22, 163, 74, 0.22)');
    grad.addColorStop(1, 'rgba(22, 163, 74, 0.0)');

    climateChartInstance = new Chart(ctx, {
      type: 'line',
      data: {
        labels,
        datasets: [
          {
            label: 'Suhu (°C)',
            data: suhuData,
            borderColor: '#16A34A',
            backgroundColor: grad,
            borderWidth: 2.5,
            fill: true,
            tension: 0.35,
            pointRadius: 3,
            pointHoverRadius: 5,
            pointBackgroundColor: '#16A34A',
            yAxisID: 'y',
          },
          {
            label: 'Kelembapan (%)',
            data: lembapData,
            borderColor: '#94A3B8',
            borderDash: [5, 4],
            borderWidth: 1.8,
            fill: false,
            tension: 0.35,
            pointRadius: 2,
            yAxisID: 'y1',
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
          legend: { display: true, position: 'top', align: 'end', labels: { boxWidth: 10, font: { family: 'Plus Jakarta Sans', size: 11 } } },
          tooltip: { backgroundColor: '#FFFFFF', titleColor: '#0F172A', bodyColor: '#334155', borderColor: '#E2E8F0', borderWidth: 1, padding: 10 },
        },
        scales: {
          x: { grid: { display: false }, ticks: { color: '#94A3B8', font: { size: 10 } } },
          y: { position: 'left', grid: { color: '#F1F5F9' }, ticks: { color: '#64748B', font: { size: 10 }, callback: v => `${v}°C` } },
          y1: { position: 'right', grid: { drawOnChartArea: false }, ticks: { color: '#94A3B8', font: { size: 10 }, callback: v => `${v}%` } },
        },
      },
    });
  } else {
    climateChartInstance.data.labels = labels;
    climateChartInstance.data.datasets[0].data = suhuData;
    climateChartInstance.data.datasets[1].data = lembapData;
    climateChartInstance.update('none');
  }
}

function updateActuatorBarChart(barData) {
  const canvas = document.getElementById('actuatorBarChart');
  if (!canvas) return;
  const labels = barData?.labels || ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
  const values = barData?.values || [0, 0, 0, 0, 0, 0, 0];
  const maxVal = Math.max(...values, 0.1);
  const peakIdx = values.indexOf(maxVal);

  const bgColors = values.map((v, i) => (v > 0 && i === peakIdx ? '#16A34A' : '#E2E8F0'));

  if (!actuatorBarInstance) {
    actuatorBarInstance = new Chart(canvas.getContext('2d'), {
      type: 'bar',
      data: {
        labels,
        datasets: [
          {
            label: 'Durasi (jam)',
            data: values,
            backgroundColor: bgColors,
            borderRadius: { topLeft: 6, topRight: 6, bottomLeft: 2, bottomRight: 2 },
            borderSkipped: false,
            maxBarThickness: 28,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false }, ticks: { color: '#64748B', font: { size: 11 } } },
          y: { display: false, beginAtZero: true },
        },
      },
    });
  } else {
    actuatorBarInstance.data.labels = labels;
    actuatorBarInstance.data.datasets[0].data = values;
    actuatorBarInstance.data.datasets[0].backgroundColor = bgColors;
    actuatorBarInstance.update('none');
  }
}

function renderAdminDashboard(data) {
  const k = data.kpi;
  document.getElementById('admKpiMitra').textContent = k.mitra_aktif;
  document.getElementById('admKpiPending').textContent = k.menunggu_verifikasi;
  document.getElementById('admKpiOnline').textContent = k.esp32_online;
  document.getElementById('admKpiOffline').textContent = k.esp32_offline;
  const revEl = document.getElementById('admRevenueSub');
  if (revEl) revEl.textContent = `Pendapatan bulan ini: ${formatRupiah(k.pendapatan_bulan_ini)}`;

  // Tabel Antrean Aktivasi Petani
  const tbAcc = document.getElementById('admPendingTableBody');
  if (tbAcc) {
    if (!data.antrean_aktivasi.length) {
      tbAcc.innerHTML = `<tr><td colspan="5" class="py-8 text-center text-sm text-slate-400">Tidak ada pendaftar menunggu verifikasi.</td></tr>`;
    } else {
      tbAcc.innerHTML = data.antrean_aktivasi.map(item => `
        <tr class="hover:bg-slate-50/70 transition">
          <td class="py-3.5 px-4">
            <p class="font-semibold text-slate-900">${escapeHtml(item.nama_lengkap || '-')}</p>
            <p class="text-xs text-slate-500">@${escapeHtml(item.username || '-')} · ${escapeHtml(item.kode_invoice)}</p>
          </td>
          <td class="py-3.5 px-4">
            <p class="text-slate-700 font-medium">${escapeHtml(item.nama_usaha)}</p>
            <p class="text-xs text-slate-400">${escapeHtml(item.nama_paket)} (${formatRupiah(item.total_bayar)})</p>
          </td>
          <td class="py-3.5 px-4">
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">Pending</span>
          </td>
          <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
            <button onclick='openBuktiDrawer(${JSON.stringify(item).replace(/'/g, "&#39;")})' class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Lihat Bukti</button>
            <button onclick="verifikasiTenant(${item.id_langganan}, 'acc')" class="px-3 py-1.5 rounded-lg bg-brand hover:bg-brand-hover text-xs font-semibold text-white">✓ ACC Lunas</button>
          </td>
        </tr>
      `).join('');
    }
  }

  // Tabel Monitoring ESP32 Global
  const tbEsp = document.getElementById('admEspTableBody');
  if (tbEsp) {
    if (!data.perangkat_iot.length) {
      tbEsp.innerHTML = `<tr><td colspan="5" class="py-8 text-center text-sm text-slate-400">Belum ada perangkat ESP32 terdaftar.</td></tr>`;
    } else {
      tbEsp.innerHTML = data.perangkat_iot.map(d => {
        const isOnline = d.status_koneksi === 'online';
        return `
          <tr class="${isOnline ? 'hover:bg-slate-50/70' : 'bg-red-50/40 hover:bg-red-50/70'} transition">
            <td class="py-3.5 px-4 font-bold text-slate-900 tabular-nums">${escapeHtml(d.serial_number)}</td>
            <td class="py-3.5 px-4">
              <p class="font-medium text-slate-800">${escapeHtml(d.nama_usaha)}</p>
              <p class="text-xs text-slate-500">${escapeHtml(d.nama_ruang)}</p>
            </td>
            <td class="py-3.5 px-4 text-xs text-slate-600 tabular-nums">
              <span class="font-mono">${escapeHtml(d.api_key.slice(0, 14))}...</span>
              <button onclick="copyText('${escapeHtml(d.api_key)}', 'API Key')" class="ml-1.5 text-emerald-600 hover:underline font-semibold">Salin</button>
              <p class="text-[11px] text-slate-400 mt-0.5">${escapeHtml(d.ip_address)}</p>
            </td>
            <td class="py-3.5 px-4">
              ${isOnline
                ? `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700"><span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Online</span>`
                : `<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600"><span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>Offline</span>`
              }
            </td>
            <td class="py-3.5 px-4 text-right text-xs tabular-nums ${isOnline ? 'text-slate-500' : 'text-red-600 font-semibold'}">
              ${formatDetikLalu(d.selisih_detik_ping)}
            </td>
          </tr>
        `;
      }).join('');
    }
  }
}

function renderPetaniDashboard(data) {
  // Dropdown ruang
  const ruangSelect = document.getElementById('petaniRuangFilter');
  if (ruangSelect && ruangSelect.options.length === 0 && data.ruang_list.length) {
    ruangSelect.innerHTML = data.ruang_list.map(r =>
      `<option value="${r.id_ruang}" ${data.active_ruang && r.id_ruang == data.active_ruang.id_ruang ? 'selected' : ''}>${escapeHtml(r.nama_ruang)}</option>`
    ).join('');
  }

  const k = data.kpi;
  const ar = data.active_ruang || { suhu_min: 24, suhu_max: 28, lembab_min: 80, lembab_max: 90, mode_sistem: 'otomatis' };

  document.getElementById('petKpiSuhu').textContent = `${Number(k.suhu).toFixed(1)}°C`;
  document.getElementById('petKpiSuhuSub').textContent = `Target ${ar.suhu_min}–${ar.suhu_max}°C · DHT22`;
  const suhuIdeal = k.suhu >= ar.suhu_min && k.suhu <= ar.suhu_max;
  const suhuPill = document.getElementById('petKpiSuhuPill');
  if (suhuPill) {
    suhuPill.textContent = k.suhu === 0 ? 'Menunggu' : (suhuIdeal ? 'Ideal' : 'Waspada');
    suhuPill.className = `inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold ${suhuIdeal ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'}`;
  }

  document.getElementById('petKpiLembap').textContent = `${Number(k.kelembapan).toFixed(1)}%`;
  document.getElementById('petKpiLembapSub').textContent = `Target ${ar.lembab_min}–${ar.lembab_max}% · Kumbung`;

  document.getElementById('petKpiBaglog').textContent = Number(k.baglog_produktif).toLocaleString('id-ID');
  const h7Pill = document.getElementById('petKpiBaglogPill');
  if (h7Pill) {
    h7Pill.textContent = k.h7_warning_count > 0 ? `${k.h7_warning_count} H-7 Afkir` : 'Aman';
    h7Pill.className = `inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold ${k.h7_warning_count > 0 ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700'}`;
  }

  document.getElementById('petKpiPanen').textContent = `${Number(k.panen_bulan_ini).toFixed(1)} kg`;
  document.getElementById('petKpiPanenSub').textContent = `Biological Efficiency (BE) ${k.be_pct}%`;

  // Sub-kartu 3 indikator di bawah grafik utama
  document.getElementById('subModeVal').textContent = (ar.mode_sistem || 'otomatis').toUpperCase();
  const mist = data.actuators?.mist;
  const kipas = data.actuators?.kipas;
  document.getElementById('subMistVal').textContent = mist ? mist.status : 'OFF';
  document.getElementById('subKipasVal').textContent = kipas ? kipas.status : 'OFF';
  const bigChartVal = document.getElementById('petBigTempVal');
  if (bigChartVal) bigChartVal.textContent = `${Number(k.suhu).toFixed(1)}°C`;

  // Charts & Segmented Gauge
  updateClimateChart(data.sensor_series || []);
  updateActuatorBarChart(data.actuator_bar);
  renderSegmentedGauge(data.grade_stats?.A_pct || 0);

  const gs = data.grade_stats;
  const gSub = document.getElementById('gaugeSubText');
  if (gSub) gSub.textContent = `Total ${gs.total_kg} kg · Grade A ${gs.A_kg} kg · BE ${k.be_pct}%`;
  const gBreak = document.getElementById('gradeBreakdownSummary');
  if (gBreak) {
    gBreak.innerHTML = `
      <span class="text-emerald-700 font-semibold">A: ${gs.A_kg} kg (${gs.A_pct}%)</span>
      <span class="text-amber-600 font-semibold">B: ${gs.B_kg} kg (${gs.B_pct}%)</span>
      <span class="text-red-600 font-semibold">C: ${gs.C_kg} kg (${gs.C_pct}%)</span>
    `;
  }

  // Tabel Baglog & Status Afkir
  const tbBag = document.getElementById('petBaglogTableBody');
  if (tbBag) {
    if (!data.baglog_list.length) {
      tbBag.innerHTML = `<tr><td colspan="5" class="py-8 text-center text-sm text-slate-400">Belum ada kloter baglog tercatat.</td></tr>`;
    } else {
      tbBag.innerHTML = data.baglog_list.slice(0, 6).map(b => {
        let badge = `<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700">Produktif</span>`;
        if (b.is_h7_warning) {
          badge = `<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">⚠ H-${Math.max(0, b.sisa_hari)} Afkir</span>`;
        } else if (b.status_batch === 'inkubasi') {
          badge = `<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-100 text-sky-700">Inkubasi</span>`;
        } else if (b.status_batch === 'afkir') {
          badge = `<span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600">Afkir</span>`;
        }
        return `
          <tr class="${b.is_h7_warning ? 'bg-amber-50/50' : 'hover:bg-slate-50/70'} transition">
            <td class="py-3.5 px-4 font-bold text-slate-900 tabular-nums">${escapeHtml(b.kode_batch)}</td>
            <td class="py-3.5 px-4 text-slate-700">${escapeHtml(b.nama_ruang)}</td>
            <td class="py-3.5 px-4 text-right font-semibold text-slate-900 tabular-nums">${Number(b.jumlah_baglog).toLocaleString('id-ID')}</td>
            <td class="py-3.5 px-4 text-right text-xs tabular-nums ${b.is_h7_warning ? 'text-amber-700 font-bold' : 'text-slate-500'}">${escapeHtml(b.estimasi_akhir)}</td>
            <td class="py-3.5 px-4 text-right">${badge}</td>
          </tr>
        `;
      }).join('');
    }
  }

  // Notifikasi Topbar
  const nf = data.notifications;
  const badgeEl = document.getElementById('notifUnreadBadge');
  const listEl = document.getElementById('notifListContainer');
  if (badgeEl && nf) {
    if (nf.unread_count > 0) {
      badgeEl.textContent = nf.unread_count;
      badgeEl.classList.remove('hidden');
    } else {
      badgeEl.classList.add('hidden');
    }
  }
  if (listEl && nf) {
    if (!nf.items.length) {
      listEl.innerHTML = `<p class="p-4 text-center text-slate-400">Belum ada notifikasi peringatan.</p>`;
    } else {
      listEl.innerHTML = nf.items.map(n => `
        <div class="p-3 ${n.status_baca === 'belum' ? 'bg-emerald-50/50' : 'bg-white'}">
          <div class="flex items-center justify-between mb-1">
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-100 text-red-600 uppercase">${escapeHtml(n.jenis_peringatan)}</span>
            <span class="text-[10px] text-slate-400 tabular-nums">${escapeHtml(n.waktu_notif)}</span>
          </div>
          <p class="text-slate-700 leading-snug">${escapeHtml(n.pesan)}</p>
        </div>
      `).join('');
    }
  }
}

async function pollDashboard() {
  try {
    const query = selectedRuangId > 0 ? `?id_ruang=${selectedRuangId}` : '';
    const res = await apiFetch(`../api/dashboard.php${query}`);
    latestDashboardData = res.data;
    if (res.data.role === 'admin') {
      renderAdminDashboard(res.data);
    } else {
      renderPetaniDashboard(res.data);
    }
  } catch (err) {
    console.error('Polling error:', err);
  }
}
window.pollDashboard = pollDashboard;

function onChangeDashboardRuang(idRuang) {
  selectedRuangId = Number(idRuang || 0);
  pollDashboard();
}

function openQuickActuatorDrawer() {
  if (!latestDashboardData || !latestDashboardData.active_ruang) {
    showToast('Belum ada ruang budidaya aktif.', 'warning');
    return;
  }
  const ar = latestDashboardData.active_ruang;
  const isAuto = (ar.mode_sistem || 'otomatis') === 'otomatis';
  const mist = latestDashboardData.actuators?.mist;
  const kipas = latestDashboardData.actuators?.kipas;

  const html = `
    <div class="space-y-4">
      <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
        <p class="text-xs font-semibold text-slate-500 mb-2">Mode Kontrol — ${escapeHtml(ar.nama_ruang)}</p>
        <div class="grid grid-cols-2 gap-2">
          <button onclick="setClimateMode(${ar.id_ruang}, 'otomatis')" class="py-2 rounded-lg text-xs font-semibold border transition ${isAuto ? 'bg-brand text-white border-brand' : 'bg-white text-slate-600 border-slate-200'}">Otomatis</button>
          <button onclick="setClimateMode(${ar.id_ruang}, 'manual')" class="py-2 rounded-lg text-xs font-semibold border transition ${!isAuto ? 'bg-brand text-white border-brand' : 'bg-white text-slate-600 border-slate-200'}">Manual</button>
        </div>
        ${isAuto ? `<p class="mt-2.5 text-[11px] text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg p-2.5">Mode Otomatis aktif — sakelar manual dinonaktifkan sementara oleh konfigurasi iklim.</p>` : ''}
      </div>

      ${[mist, kipas].filter(Boolean).map(act => `
        <div class="p-4 rounded-xl border border-slate-200 flex items-center justify-between ${isAuto ? 'bg-slate-50 opacity-60' : 'bg-white'}">
          <div>
            <p class="text-sm font-bold text-slate-900">${escapeHtml(act.nama_aktuator)}</p>
            <p class="text-xs text-slate-500">Jenis: ${escapeHtml(act.jenis.toUpperCase())} · Status: <strong>${act.status}</strong></p>
          </div>
          <button ${isAuto ? 'disabled' : ''} onclick="toggleActuatorStatus(${act.id_aktuator}, '${act.status === 'ON' ? 'OFF' : 'ON'}')"
            class="px-4 py-2 rounded-lg text-xs font-bold transition ${isAuto ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : (act.status === 'ON' ? 'bg-red-600 hover:bg-red-700 text-white' : 'bg-brand hover:bg-brand-hover text-white')}">
            ${act.status === 'ON' ? 'Matikan (OFF)' : 'Nyalakan (ON)'}
          </button>
        </div>
      `).join('') || '<p class="text-sm text-slate-400">Belum ada perangkat ESP32 terpasang di ruang ini.</p>'}
    </div>
  `;
  openDrawer('Kontrol Cepat Aktuator', html, `Ruang: ${ar.nama_ruang}`);
}

async function setClimateMode(idRuang, mode) {
  try {
    const res = await apiFetch('../api/aktuator.php', { method: 'POST', body: { action: 'set_mode', id_ruang: idRuang, mode_sistem: mode } });
    showToast(res.message);
    await pollDashboard();
    openQuickActuatorDrawer();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function toggleActuatorStatus(idAktuator, targetStatus) {
  try {
    const res = await apiFetch('../api/aktuator.php', { method: 'POST', body: { action: 'toggle', id_aktuator: idAktuator, status: targetStatus } });
    showToast(res.message);
    await pollDashboard();
    openQuickActuatorDrawer();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('dashboardRoot')) {
    pollDashboard();
    setInterval(pollDashboard, 3000);
  }
});
