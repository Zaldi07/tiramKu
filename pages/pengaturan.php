<?php
require_once __DIR__ . '/../config/session_guard.php';

$namaUser  = $CURRENT_USER['nama_lengkap'] ?? 'Pengguna';
$namaUsaha = $CURRENT_USER['nama_usaha'] ?? 'TiramKu';
$initials  = strtoupper(substr($namaUser, 0, 2));

$bulanIndo   = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
$rawTgl      = $ACTIVE_QUOTA['tgl_berakhir'] ?? '';
$tglBerakhir = $rawTgl ? date('d', strtotime($rawTgl)) . ' ' . $bulanIndo[date('m', strtotime($rawTgl))] . ' ' . date('Y', strtotime($rawTgl)) : '-';

require_once __DIR__ . '/../includes/head.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="main-content-wrap lg:pl-64 min-h-screen flex flex-col transition-all duration-200">
  <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

  <main class="flex-1 p-4 lg:p-6 max-w-4xl w-full mx-auto space-y-6">
    <div>
      <h1 class="text-3xl font-bold tracking-tight text-slate-900">Pengaturan dan Keamanan Akun</h1>
      <p class="text-sm text-slate-500 mt-1">Kelola akun, informasi kebun, dan keamanan login.</p>
    </div>

    <?php if ($CURRENT_USER['role'] === 'petani' && $ACTIVE_QUOTA): ?>
    <section class="rounded-2xl bg-emerald-800 p-6 sm:p-7 text-white flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-sm">
      <div class="flex items-center gap-4 sm:gap-5">
        <div class="w-16 h-16 sm:w-[72px] sm:h-[72px] rounded-full bg-emerald-100 text-emerald-900 flex items-center justify-center text-xl sm:text-2xl font-bold shrink-0">
          <?= htmlspecialchars($initials) ?>
        </div>
        <div>
          <h2 class="text-xl sm:text-2xl font-bold tracking-tight text-white leading-snug">
            <?= htmlspecialchars($namaUser) ?>
          </h2>
          <p class="text-sm text-emerald-100/80 mt-0.5">
            <?= htmlspecialchars($namaUsaha) ?>
          </p>
          <div class="mt-2.5 inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 border border-white/10 text-xs font-medium text-emerald-50">
            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <span>Paket Aktif · <?= htmlspecialchars($ACTIVE_QUOTA['nama_paket']) ?></span>
          </div>
        </div>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <div class="rounded-lg bg-white/10 border border-white/10 px-3 py-1.5">
          <p class="text-[10px] font-medium text-emerald-100/75 leading-tight">Kuota ruang</p>
          <p class="text-xs sm:text-sm font-bold text-white mt-0.5 tabular-nums"><?= (int) $ACTIVE_QUOTA['maks_ruang'] ?> Ruang</p>
        </div>

        <div class="rounded-lg bg-white/10 border border-white/10 px-3 py-1.5">
          <p class="text-[10px] font-medium text-emerald-100/75 leading-tight">Unit TiramHub</p>
          <p class="text-xs sm:text-sm font-bold text-white mt-0.5 tabular-nums"><?= (int) $ACTIVE_QUOTA['maks_perangkat'] ?> Unit</p>
        </div>

        <div class="rounded-lg bg-white/10 border border-white/10 px-3 py-1.5">
          <p class="text-[10px] font-medium text-emerald-100/75 leading-tight">Berlaku s/d</p>
          <p class="text-xs sm:text-sm font-bold text-white mt-0.5 tabular-nums"><?= htmlspecialchars($tglBerakhir) ?></p>
        </div>
      </div>
    </section>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <form onsubmit="submitProfile(event)" class="bg-white rounded-xl border border-slate-200 shadow-card p-6 space-y-4">
        <h2 class="text-xl font-bold text-slate-900 pb-2 border-b border-slate-100">Profil Pengguna & Usaha</h2>
        <div>
          <label for="profNama" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Lengkap</label>
          <input id="profNama" type="text" name="nama_lengkap" required value="<?= htmlspecialchars($CURRENT_USER['nama_lengkap']) ?>" class="w-full h-10" />
        </div>
        <div>
          <label for="profHp" class="block text-xs font-semibold text-slate-700 mb-1.5">No. HP / WhatsApp</label>
          <input id="profHp" type="text" name="no_hp" required value="<?= htmlspecialchars($CURRENT_USER['no_hp']) ?>" class="w-full h-10 tabular-nums" />
        </div>
        <div>
          <label for="profUsaha" class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Usaha / Kebun</label>
          <input id="profUsaha" type="text" name="nama_usaha" required value="<?= htmlspecialchars($CURRENT_USER['nama_usaha']) ?>" class="w-full h-10" />
        </div>
        <div>
          <label for="profAlamat" class="block text-xs font-semibold text-slate-700 mb-1.5">Alamat Kebun</label>
          <textarea id="profAlamat" name="alamat_kebun" rows="2" class="w-full"><?= htmlspecialchars($CURRENT_USER['alamat_kebun']) ?></textarea>
        </div>
        <button type="submit" class="w-full h-10 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold transition">Simpan Perubahan Profil</button>
      </form>

      <form onsubmit="submitPassword(event)" class="bg-white rounded-xl border border-slate-200 shadow-card p-6 space-y-4 h-fit">
        <h2 class="text-xl font-bold text-slate-900 pb-2 border-b border-slate-100">Ubah Password</h2>
        <div>
          <label for="oldPassword" class="block text-xs font-semibold text-slate-700 mb-1.5">Password Lama</label>
          <input id="oldPassword" type="password" name="old_password" required class="w-full h-10" />
        </div>
        <div>
          <label for="newPassword" class="block text-xs font-semibold text-slate-700 mb-1.5">Password Baru (min. 6 karakter)</label>
          <input id="newPassword" type="password" name="new_password" required minlength="6" class="w-full h-10" />
        </div>
<<<<<<< HEAD
        <button type="submit" class="w-full h-10 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition">Perbarui Password</button>
=======
        <button type="submit" class="w-full py-2.5 rounded-lg bg-brand hover:bg-brand-hover text-white text-xs font-bold transition">Perbarui Password</button>
>>>>>>> 21a26f33fd20d62af3b2f968ae10f01a42d1efab
      </form>
    </div>
  </main>
</div>

<?php
require_once __DIR__ . '/../includes/drawer.php';
require_once __DIR__ . '/../includes/scripts.php';
?>
<script src="../assets/js/pengaturan.js"></script>