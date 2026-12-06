let revenueChartInstance = null;

function formatBulanLabel(ym) {
  const [y, m] = ym.split('-').map(Number);
  return new Date(y, m - 1, 1).toLocaleDateString('id-ID', { month: 'short', year: '2-digit' });
}

function renderRevenueChart(series) {
  const ctx = document.getElementById('revenueChart');
  if (!ctx || !window.Chart) return;

  if (revenueChartInstance) revenueChartInstance.destroy();
  revenueChartInstance = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: series.map(s => formatBulanLabel(s.bulan)),
      datasets: [{
        label: 'Pendapatan (Rp)',
        data: series.map(s => s.pendapatan),
        backgroundColor: '#16a34a',
        hoverBackgroundColor: '#15803d',
        borderRadius: 6,
        maxBarThickness: 32,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            label: (c) => formatRupiah(c.parsed.y)
          }
        }
      },
      scales: {
        x: { grid: { display: false }, ticks: { color: '#64748b', font: { size: 11 } } },
        y: {
          beginAtZero: true,
          grid: { color: '#f1f5f9' },
          ticks: {
            color: '#64748b',
            font: { size: 11 },
            callback: (v) => v >= 1000000 ? `${(v / 1000000).toFixed(1)}jt` : (v >= 1000 ? `${Math.round(v / 1000)}rb` : v)
          }
        }
      }
    }
  });
}

async function loadLaporanPage() {
  const tb = document.getElementById('laporanTableBody');
  if (!tb) return;
  tb.innerHTML = tableSkeletonRows(6, 4);

  try {
    const res = await apiFetch('../api/admin_tenant.php?view=laporan');
    const { summary, series = [], distribusi = [], riwayat = [] } = res.data;

    document.getElementById('lapBulanIni').textContent = formatRupiah(summary.total_bulan_ini);
    document.getElementById('lapMrr').textContent = formatRupiah(summary.mrr);
    document.getElementById('lapArpu').textContent = formatRupiah(summary.arpu);
    document.getElementById('lapTahunIni').textContent = formatRupiah(summary.total_tahun_ini);

    renderRevenueChart(series);

    const distEl = document.getElementById('distribusiList');
    const totalMitra = distribusi.reduce((s, d) => s + Number(d.jml), 0) || 1;
    if (!distribusi.length) {
      distEl.innerHTML = '<p class="text-sm text-slate-400 py-8 text-center">Belum ada langganan aktif.</p>';
    } else {
      distEl.innerHTML = distribusi.map(d => {
        const pct = Math.round((Number(d.jml) / totalMitra) * 100);
        const subtotal = Number(d.harga_bulanan) * Number(d.jml);
        return `
          <div class="p-3.5 rounded-lg bg-slate-50 border border-slate-200 space-y-1.5">
            <div class="flex items-center justify-between text-xs">
              <span class="font-semibold text-slate-900">${escapeHtml(d.nama_paket)}</span>
              <span class="font-bold text-emerald-700 tabular-nums">${d.jml} mitra (${pct}%)</span>
            </div>
            <div class="h-1.5 rounded-full bg-slate-200 overflow-hidden">
              <div class="h-full bg-emerald-500" style="width:${pct}%"></div>
            </div>
            <p class="text-[11px] text-slate-500 tabular-nums">${formatRupiah(subtotal)} / bulan</p>
          </div>
        `;
      }).join('');
    }

    if (!riwayat.length) {
      tb.innerHTML = tableMessageRow(6, 'Belum ada riwayat transaksi.', 'receipt');
    } else {
      tb.innerHTML = riwayat.map(r => {
        const badge = r.status_bayar === 'lunas'
          ? pill('Lunas', 'emerald', 'w-24')
          : (r.status_bayar === 'menunggu' ? pill('Menunggu', 'amber', 'w-24') : pill('Expired', 'red', 'w-24'));
        return `
          <tr class="hover:bg-slate-50/70">
            <td class="py-3.5 px-4 font-semibold text-slate-900 tabular-nums">${escapeHtml(r.kode_invoice)}</td>
            <td class="py-3.5 px-4 text-slate-800 font-medium">${escapeHtml(r.nama_usaha)}</td>
            <td class="py-3.5 px-4 text-slate-600">${escapeHtml(r.nama_paket)}</td>
            <td class="py-3.5 px-4 text-xs text-slate-500 tabular-nums">${formatTanggal(r.tgl_mulai)} – ${formatTanggal(r.tgl_berakhir)}</td>
            <td class="py-3.5 px-4 text-right font-semibold text-slate-900 tabular-nums">${formatRupiah(r.total_bayar)}</td>
            <td class="py-3.5 px-4 text-right">${badge}</td>
          </tr>
        `;
      }).join('');
    }
    refreshIcons();
  } catch (err) {
    tb.innerHTML = tableMessageRow(6, err.message, 'alert-triangle');
    refreshIcons();
  }
}

document.addEventListener('DOMContentLoaded', () => {
  if (document.getElementById('laporanTableBody')) loadLaporanPage();
});
