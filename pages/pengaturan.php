<?php
require_once __DIR__ . '/../config/session_guard.php';
$pageTitle = 'Pengaturan Akun & Langganan — TiramKu';
require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main class="flex-1 p-4 lg:p-6 max-w-4xl w-full mx-auto space-y-6">
    <div>
      <h1 class="text-2xl font-bold text-slate-900">Pengaturan Profil &amp; Keamanan</h1>
      <p class="text-xs text-slate-500 mt-0.5">Kelola identitas akun, informasi kebun, dan ubah password login.</p>
    </div>

    <?php if ($CURRENT_USER['role'] === 'petani' && $ACTIVE_QUOTA): ?>
    <section class="rounded-xl p-5 text-white bg-gradient-to-br from-[#064E3B] via-[#065F46] to-[#047857] flex flex-wrap items-center justify-between gap-4">
      <div>
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/15">Paket Aktif</span>
        <h2 class="text-lg font-bold mt-2"><?= htmlspecialchars($ACTIVE_QUOTA['nama_paket']) ?></h2>
        <p class="text-xs text-emerald-100 mt-1 tabular-nums">
          Invoice <?= htmlspecialchars($ACTIVE_QUOTA['kode_invoice']) ?> · Berlaku s/d <?= htmlspecialchars($ACTIVE_QUOTA['tgl_berakhir']) ?>
        </p>
      </div>
      <div class="text-right tabular-nums">
        <p class="text-xs text-emerald-100">Kuota Paket</p>
        <p class="text-sm font-bold mt-0.5"><?= (int) $ACTIVE_QUOTA['maks_ruang'] ?> Ruang · <?= (int) $ACTIVE_QUOTA['maks_perangkat'] ?> Unit ESP32</p>
      </div>
    </section>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <form onsubmit="submitProfile(event)" class="bg-white rounded-xl border border-slate-200 shadow-card p-6 space-y-4">
        <h2 class="text-sm font-bold text-slate-900 pb-2 border-b border-slate-100">Profil Pengguna &amp; Usaha</h2>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap</label>
          <input type="text" name="nama_lengkap" required value="<?= htmlspecialchars($CURRENT_USER['nama_lengkap']) ?>" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">No. HP / WhatsApp</label>
          <input type="text" name="no_hp" required value="<?= htmlspecialchars($CURRENT_USER['no_hp']) ?>" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm tabular-nums" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Usaha / Kebun</label>
          <input type="text" name="nama_usaha" required value="<?= htmlspecialchars($CURRENT_USER['nama_usaha']) ?>" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Alamat Kebun</label>
          <textarea name="alamat_kebun" rows="2" class="w-full p-3 rounded-lg bg-slate-50 border border-slate-200 text-sm"><?= htmlspecialchars($CURRENT_USER['alamat_kebun']) ?></textarea>
        </div>
        <button type="submit" class="w-full py-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold transition">Simpan Perubahan Profil</button>
      </form>

      <form onsubmit="submitPassword(event)" class="bg-white rounded-xl border border-slate-200 shadow-card p-6 space-y-4 h-fit">
        <h2 class="text-sm font-bold text-slate-900 pb-2 border-b border-slate-100">Ubah Password</h2>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Password Lama</label>
          <input type="password" name="old_password" required class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm" />
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Password Baru (min. 6 karakter)</label>
          <input type="password" name="new_password" required minlength="6" class="w-full h-10 px-3 rounded-lg bg-slate-50 border border-slate-200 text-sm" />
        </div>
        <button type="submit" class="w-full py-2.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">Perbarui Password</button>
      </form>
    </div>
  </main>
</div>

<?php
require_once __DIR__ . '/../includes/drawer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
<script>
  async function submitProfile(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    try {
      const res = await apiFetch('../api/auth.php', {
        method: 'POST',
        body: {
          action: 'update_profile',
          nama_lengkap: fd.get('nama_lengkap'),
          no_hp: fd.get('no_hp'),
          nama_usaha: fd.get('nama_usaha'),
          alamat_kebun: fd.get('alamat_kebun'),
        }
      });
      showToast(res.message);
    } catch (err) {
      showToast(err.message, 'error');
    }
  }

  async function submitPassword(e) {
    e.preventDefault();
    const fd = new FormData(e.target);
    try {
      const res = await apiFetch('../api/auth.php', {
        method: 'POST',
        body: {
          action: 'change_password',
          old_password: fd.get('old_password'),
          new_password: fd.get('new_password'),
        }
      });
      showToast(res.message);
      e.target.reset();
    } catch (err) {
      showToast(err.message, 'error');
    }
  }
</script>
