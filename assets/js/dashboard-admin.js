function renderAdminDashboard(data) {
  const k = data.kpi;
  document.getElementById('admKpiMitra').textContent = k.mitra_aktif;
  document.getElementById('admKpiPending').textContent = k.menunggu_verifikasi;
  document.getElementById('admKpiOnline').textContent = k.esp32_online;
  document.getElementById('admKpiOffline').textContent = k.esp32_offline;

  const revEl = document.getElementById('admRevenueSub');
  if (revEl) {
    revEl.textContent = `Pendapatan bulan ini: ${formatRupiah(k.pendapatan_bulan_ini)}`;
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
                ? '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700"><span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>Online</span>'
                : '<span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-600"><span class="w-1.5 h-1.5 rounded-full bg-red-600"></span>Offline</span>'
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
