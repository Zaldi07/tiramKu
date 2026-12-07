function renderAdminDashboard(data) {
  const k = data.kpi;

  document.getElementById('admKpiPendapatan').textContent = formatRupiah(k.pendapatan_bulan_ini);
  document.getElementById('admKpiPendapatanSub').textContent = `${k.transaksi_bulan_ini || 0} transaksi lunas bulan ini`;

  document.getElementById('admKpiMitra').textContent = k.mitra_aktif;
  const h7 = Number(k.mitra_hampir_habis || 0);
  const mitraBadge = document.getElementById('admKpiMitraBadge');
  if (mitraBadge) {
    mitraBadge.textContent = `${h7} H-7`;
    mitraBadge.classList.toggle('hidden', h7 <= 0);
  }
  document.getElementById('admKpiMitraSub').textContent = h7 > 0
    ? `${h7} mitra habis dalam ≤ 7 hari`
    : 'Tenant kebun berlangganan aktif';

  const pending = Number(k.menunggu_verifikasi || 0);
  document.getElementById('admKpiPending').textContent = pending;
  const pendingBadge = document.getElementById('admKpiPendingBadge');
  if (pendingBadge) {
    pendingBadge.textContent = pending > 0 ? 'Pending' : 'Aman';
    pendingBadge.className = pending > 0
      ? 'px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-700'
      : 'px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700';
  }

  const online = Number(k.esp32_online || 0);
  const offline = Number(k.esp32_offline || 0);
  const totalUnit = online + offline;
  document.getElementById('admKpiPerangkat').textContent = `${online} / ${totalUnit}`;
  document.getElementById('admKpiPerangkatSub').textContent = `${online} online · ${offline} offline`;
  const devBadge = document.getElementById('admKpiPerangkatBadge');
  if (devBadge) {
    if (totalUnit === 0) {
      devBadge.textContent = 'Kosong';
      devBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600';
    } else if (offline > 0) {
      devBadge.textContent = `${offline} Offline`;
      devBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600';
    } else {
      devBadge.textContent = 'Semua Online';
      devBadge.className = 'px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700';
    }
  }

  const tbAcc = document.getElementById('admPendingTableBody');
  if (tbAcc) {
    if (!data.antrean_aktivasi.length) {
      tbAcc.innerHTML = '<tr><td colspan="4" class="py-8 text-center text-sm text-slate-400">Tidak ada pendaftar menunggu verifikasi.</td></tr>';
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
            <button type="button" onclick='openBuktiDrawer(${JSON.stringify(item).replace(/'/g, "&#39;")})' class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700">Lihat Bukti</button>
            <button type="button" onclick="verifikasiTenant(${item.id_langganan}, 'acc')" class="px-3 py-1.5 rounded-lg bg-brand hover:bg-brand-hover text-xs font-semibold text-white">ACC Lunas</button>
          </td>
        </tr>
      `).join('');
    }
  }

  const tbEsp = document.getElementById('admEspTableBody');
  if (tbEsp) {
    if (!data.perangkat_iot.length) {
      tbEsp.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-sm text-slate-400">Belum ada perangkat ESP32 terdaftar.</td></tr>';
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
              <button type="button" onclick="copyText('${escapeHtml(d.api_key)}', 'API Key')" class="ml-1.5 text-emerald-600 hover:underline font-semibold">Salin</button>
              <p class="text-[11px] text-slate-400 mt-0.5">${escapeHtml(d.ip_address)}</p>
            </td>
            <td class="py-3.5 px-4">
              ${isOnline
                ? pill('Online', 'emerald', 'w-24')
                : pill('Offline', 'red', 'w-24')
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

async function pollDashboard() {
  try {
    const res = await apiFetch('../api/dashboard.php');
    if (res.data?.role === 'admin') {
      renderAdminDashboard(res.data);
    }
  } catch (err) {
    console.error('Admin dashboard polling error:', err);
  }
}
window.pollDashboard = pollDashboard;

document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('admKpiMitra')) {
    pollDashboard();
    setInterval(pollDashboard, 3000);
  }
});
