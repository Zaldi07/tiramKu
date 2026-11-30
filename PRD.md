# Product Requirements Document (PRD): TiramKu v3.1

**Sistem Monitoring & Otomasi Budidaya Jamur Tiram Berbasis IoT (Multi-Tenant SaaS)**

- **Versi Dokumen:** 3.1 (Final Lock — 13 Entitas 3NF, Multi-Tenant SaaS + Upload Bukti Transfer + Pindah Ruang IoT, Emerald Enterprise UI)
- **Model Deployment:** _Multi-Tenant SaaS_ (Isolasi Data per Mitra Kebun, Batasan Kuota Paket, Perangkat ESP32 _Plug-and-Play_)
- **Target Pengguna:** `admin` (Penyedia Sistem & Teknisi IoT) & `petani` (Pemilik / Operator Kebun)
- **Tech Stack:**
  - **Hardware / Edge:** ESP32 Dev Module, Sensor DHT22 (`GPIO 4`), LED/Relay Pengabut (`GPIO 26`), LED/Relay Kipas (`GPIO 27`)
  - **Backend:** PHP 8.x Native (Laragon / XAMPP), MySQLi (_Prepared Statements_)
  - **Database:** MySQL / MariaDB (`db_tiramku`, 13 Entitas 3NF)
  - **Frontend:** HTML5 Semantik, **Tailwind CSS** (Play CDN + Custom Theme Config, atau Tailwind CLI ke `assets/css/output.css` untuk mode _offline_), Vanilla JavaScript (`Fetch API` + `Chart.js`)

---

## 1. Ringkasan Produk & Pemisahan Peran (Multi-Tenant SaaS)

**TiramKu** adalah platform IoT berbasis web _real-time_ yang menghubungkan perangkat mikrokontroler ESP32 dengan manajemen budidaya jamur tiram. Sistem dirancang dengan arsitektur **Multi-Tenant SaaS** di mana setiap mitra kebun (`tenants`) memiliki lingkungan data yang terisolasi penuh, memesan paket langganan (`paket_langganan`) dengan mengunggah bukti transfer manual (`langganan_tenant`), serta mendapatkan kuota kumbung dan perangkat sesuai paketnya. Sementara **Admin** berperan sebagai verifikator pembayaran, penyedia infrastruktur ESP32 (_provisioning_), dan pemantau kesehatan koneksi IoT global.

### 1.1. Matriks Hak Akses & Ruang Lingkup Fitur

| Modul / Fitur                           |               Admin (Penyedia & Teknisi IoT)                |            Petani (Pemilik / Operator Kebun)             | Sumber Data (Entitas)                                     |
| :-------------------------------------- | :---------------------------------------------------------: | :------------------------------------------------------: | :-------------------------------------------------------- |
| **Registrasi & Upload Bukti Bayar**     |                  Login langsung (`aktif`)                   |   Daftar mandiri + pilih paket + upload bukti transfer   | `tenants`, `users`, `langganan_tenant`, `paket_langganan` |
| **Verifikasi Pembayaran & ACC**         |   **Pratinjau Bukti Transfer & ACC Lunas** (+ Auto Ruang)   |         Lihat status invoice & masa aktif paket          | `langganan_tenant`, `tenants`, `ruang_budidaya`           |
| **Kelola Paket Langganan**              |     **CRUD Paket** (Harga, Maks Ruang, Maks Perangkat)      |      Pilih paket saat daftar / perpanjang langganan      | `paket_langganan`, `langganan_tenant`                     |
| **Provisioning & Relokasi ESP32**       |   **CRUD Penuh** (Daftarkan `serial_number` & `api_key`)    | **Lihat Status & Pindah Ruang** (antar kumbung miliknya) | `perangkat_iot`, `aktuator`, `ruang_budidaya`             |
| **Monitoring Kesehatan IoT Global**     | **Pantau Semua Alat** (`online`/`offline`, `ping_terakhir`) |               Pantau Alat di Kebun Sendiri               | `perangkat_iot`                                           |
| **Manajemen Akun Pengguna**             |               **CRUD Akun & Reset Password**                |                   Edit Profil Sendiri                    | `users`                                                   |
| **Manajemen Ruang & Aturan Iklim**      |              — _(Privasi operasional petani)_               |       **CRUD Penuh** (Dibatasi kuota `maks_ruang`)       | `ruang_budidaya`, `konfigurasi_iklim`                     |
| **Monitoring Iklim & Kontrol Aktuator** |              — _(Privasi operasional petani)_               |      **Real-Time Polling 3s** & Sakelar `ON`/`OFF`       | `log_sensor`, `aktuator`, `log_aktivitas_aktuator`        |
| **Manajemen Baglog & Peringatan Afkir** |              — _(Privasi operasional petani)_               |    **CRUD Penuh** & Peringatan `H-7` `estimasi_akhir`    | `batch_baglog`, `ruang_budidaya`                          |
| **Manajemen Panen, BE% & Laporan**      |              — _(Privasi operasional petani)_               |      **CRUD Penuh**, Kalkulasi BE%, Ekspor CSV/PDF       | `riwayat_panen`, `batch_baglog`, `users`                  |
| **Notifikasi Peringatan Iklim**         |                              —                              |       **Terima & Tandai Dibaca** (`belum`/`sudah`)       | `notifikasi_peringatan`, `perangkat_iot`                  |

---

## 2. Arsitektur Sistem (System Architecture)

### 2.1. Alur Bisnis & Komunikasi Data (_End-to-End_)

1. **Alur Onboarding SaaS (Registrasi $\rightarrow$ Upload Bukti $\rightarrow$ Verifikasi Admin):**
   - Petani mendaftar mandiri melalui `register.html` (mengisi `nama_lengkap`, `nama_usaha`, `alamat_kebun`, `no_hp`, `username`, `password`, memilih `id_paket`, serta mengunggah file gambar `bukti_transfer` ke `assets/uploads/bukti/`).
   - Sistem membuat baris baru di `tenants` (`status_akun = 'pending'`), `users` (`role = 'petani'`), dan `langganan_tenant` (`status_bayar = 'menunggu'`, menyimpan nama file `bukti_transfer`).
   - Admin membuka **Dashboard Admin**, melihat pratinjau gambar bukti transfer di _Slide-Over Drawer_, lalu menekan tombol **Konfirmasi Lunas (ACC)**. Dalam satu transaksi database:
     - `langganan_tenant.status_bayar` berubah menjadi `'lunas'`, `tgl_mulai = CURDATE()`, `tgl_berakhir = CURDATE() + INTERVAL 30 DAY`.
     - `tenants.status_akun` berubah menjadi `'aktif'`.
     - Sistem otomatis membuatkan 1 `ruang_budidaya` awal (_"Kumbung Utama - [Nama Usaha]"_) dan 1 `konfigurasi_iklim` default (`24.0–28.0°C`, `80.0–90.0%`).
   - Admin mendaftarkan unit **ESP32 (`serial_number`)** melalui _Slide-Over Drawer_ kanan ke `id_ruang` milik mitra tersebut, menghasilkan `api_key` unik dan paket `aktuator` (`mist`, `kipas`).
2. **Alur Validasi Kuota & Relokasi Perangkat (Tenant Gate):**
   - Saat login atau menambah ruang baru, sistem memverifikasi `tenants.status_akun === 'aktif'` dan memastikan `CURDATE() <= langganan_tenant.tgl_berakhir`.
   - Penambahan `ruang_budidaya` dibatasi tidak boleh melebihi `paket_langganan.maks_ruang` dari paket yang sedang aktif (`status_bayar = 'lunas'`).
   - **Pindah Ruang IoT oleh Petani:** Petani dapat memindahkan unit `perangkat_iot` miliknya antar `ruang_budidaya` miliknya sendiri melalui menu `Ruang & Iklim`. Backend wajib memvalidasi bahwa perangkat dan ruang tujuan sama-sama dimiliki oleh `$_SESSION['id_tenant']`.
3. **Alur Telemetri ESP32 $\rightarrow$ Server (`HTTP POST` tiap 3 detik):**
   - ESP32 mengirim `serial_number`, `api_key`, `suhu`, dan `kelembapan` ke `api/iot_telemetry.php`. Pin GPIO (`4` DHT22, `26` Mist, `27` Kipas) terkunci di firmware (_plug-and-play_).
   - Server memvalidasi `serial_number` + `api_key`, memperbarui `perangkat_iot.status_koneksi = 'online'`, `ip_address`, dan `ping_terakhir = NOW()`.
   - Server menyimpan data ke `log_sensor` (interval **60 detik**).
   - Jika `konfigurasi_iklim.mode_sistem = 'otomatis'`, server mengevaluasi ambang batas, mengubah `aktuator.status`, mencatat ke `log_aktivitas_aktuator` (`id_user = NULL`, `pemicu = 'otomatis'`), serta membuat `notifikasi_peringatan` jika terjadi pelanggaran batas (anti-spam 5 menit).
   - Server membalas teks polos `1,0` (status `mist,kipas`) ke ESP32.
4. **Alur Isolasi Data Petani (`Browser` $\leftrightarrow$ `Server`):**
   - Seluruh query pada halaman dan API milik petani **wajib** menyertakan filter `WHERE ruang_budidaya.id_tenant = $_SESSION['id_tenant']` sehingga data antar mitra kebun terisolasi 100%.
   - `GET api/dashboard.php` di-_polling_ tiap 3 detik untuk memperbarui kartu KPI sensor, grafik tren, _Heartbeat Watchdog_ (`NOW() - ping_terakhir > 15 detik` $\rightarrow$ `offline`), dan _badge_ notifikasi.

### 2.2. Skema Database Final (13 Entitas Multi-Tenant SaaS — 3NF Lock)

| No  | Tabel                        | Primary Key      | Foreign Key                       | Atribut Lengkap & Tipe Data                                                                                                                                                                                                                                           |
| :-- | :--------------------------- | :--------------- | :-------------------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | **`paket_langganan`**        | `id_paket`       | —                                 | `nama_paket` (VARCHAR 50 `NOT NULL`), `harga_bulanan` (INT `NOT NULL`), `maks_ruang` (INT `NOT NULL`), `maks_perangkat` (INT `NOT NULL`)                                                                                                                              |
| 2   | **`tenants`**                | `id_tenant`      | —                                 | `nama_usaha` (VARCHAR 100 `NOT NULL`), `alamat_kebun` (TEXT `NOT NULL`), `status_akun` (`ENUM('pending','aktif','nonaktif')` `DEFAULT 'pending'`), `created_at` (DATETIME `DEFAULT CURRENT_TIMESTAMP`)                                                                |
| 3   | **`langganan_tenant`**       | `id_langganan`   | `id_tenant`, `id_paket`           | `kode_invoice` (VARCHAR 30 `UNIQUE NOT NULL`), `tgl_mulai` (DATE `NOT NULL`), `tgl_berakhir` (DATE `NOT NULL`), `total_bayar` (INT `NOT NULL`), `bukti_transfer` (VARCHAR 255 `NOT NULL`), `status_bayar` (`ENUM('menunggu','lunas','expired')` `DEFAULT 'menunggu'`) |
| 4   | **`users`**                  | `id_user`        | `id_tenant`                       | `nama_lengkap` (VARCHAR 100 `NOT NULL`), `username` (VARCHAR 50 `UNIQUE NOT NULL`), `password` (VARCHAR 255 `NOT NULL`), `no_hp` (VARCHAR 20 `NOT NULL`), `role` (`ENUM('admin','petani')` `NOT NULL`)                                                                |
| 5   | **`ruang_budidaya`**         | `id_ruang`       | `id_tenant`                       | `nama_ruang` (VARCHAR 100 `NOT NULL`), `kapasitas_baglog` (INT `NOT NULL`), `luas_m2` (DECIMAL 5,2 `NOT NULL`), `keterangan` (TEXT `NOT NULL`)                                                                                                                        |
| 6   | **`konfigurasi_iklim`**      | `id_konfigurasi` | `id_ruang` (`UNIQUE`)             | `mode_sistem` (`ENUM('otomatis','manual')` `DEFAULT 'otomatis'`), `suhu_min` (DECIMAL 4,1 `NOT NULL`), `suhu_max` (DECIMAL 4,1 `NOT NULL`), `lembab_min` (DECIMAL 4,1 `NOT NULL`), `lembab_max` (DECIMAL 4,1 `NOT NULL`)                                              |
| 7   | **`batch_baglog`**           | `id_batch`       | `id_ruang`                        | `kode_batch` (VARCHAR 30 `UNIQUE NOT NULL`), `jumlah_baglog` (INT `NOT NULL`), `tanggal_masuk` (DATE `NOT NULL`), `estimasi_akhir` (DATE `NOT NULL`), `status_batch` (`ENUM('inkubasi','produktif','afkir')` `DEFAULT 'inkubasi'`)                                    |
| 8   | **`riwayat_panen`**          | `id_panen`       | `id_batch`, `id_user`             | `tanggal_panen` (DATE `NOT NULL`), `berat_bersih_kg` (DECIMAL 6,2 `NOT NULL`), `grade_kualitas` (`ENUM('A','B','C')` `NOT NULL`), `catatan` (TEXT `NOT NULL`)                                                                                                         |
| 9   | **`perangkat_iot`**          | `id_perangkat`   | `id_ruang`                        | `serial_number` (VARCHAR 50 `UNIQUE NOT NULL`), `api_key` (VARCHAR 100 `NOT NULL`), `ip_address` (VARCHAR 45 `NOT NULL`), `status_koneksi` (`ENUM('online','offline')` `DEFAULT 'offline'`), `ping_terakhir` (DATETIME `NOT NULL`)                                    |
| 10  | **`log_sensor`**             | `id_log`         | `id_perangkat`                    | `suhu` (DECIMAL 4,1 `NOT NULL`), `kelembapan` (DECIMAL 4,1 `NOT NULL`), `waktu_catat` (TIMESTAMP `DEFAULT CURRENT_TIMESTAMP`)                                                                                                                                         |
| 11  | **`aktuator`**               | `id_aktuator`    | `id_perangkat`                    | `nama_aktuator` (VARCHAR 50 `NOT NULL`), `jenis` (`ENUM('mist','kipas','lampu')` `NOT NULL`), `status` (`ENUM('ON','OFF')` `DEFAULT 'OFF'`)                                                                                                                           |
| 12  | **`log_aktivitas_aktuator`** | `id_aktivitas`   | `id_aktuator`, `id_user` (`NULL`) | `aksi` (`ENUM('ON','OFF')` `NOT NULL`), `pemicu` (`ENUM('otomatis','manual')` `NOT NULL`), `waktu_aksi` (TIMESTAMP `DEFAULT CURRENT_TIMESTAMP`)                                                                                                                       |
| 13  | **`notifikasi_peringatan`**  | `id_notifikasi`  | `id_perangkat`                    | `jenis_peringatan` (`ENUM('suhu_tinggi','suhu_rendah','lembab_rendah','lembab_tinggi')` `NOT NULL`), `pesan` (TEXT `NOT NULL`), `status_baca` (`ENUM('belum','sudah')` `DEFAULT 'belum'`), `waktu_notif` (TIMESTAMP `DEFAULT CURRENT_TIMESTAMP`)                      |

### 2.3. Keamanan & Standar API

- **Autentikasi & Upload File Aman:** Password menggunakan `password_hash()` (Bcrypt). Upload `bukti_transfer` divalidasi MIME-type (`image/jpeg`, `image/png`, `image/webp`) dengan ukuran maksimal `2 MB` dan disimpan ke `assets/uploads/bukti/`.
- **Otorisasi Role & Tenant:**
  - Endpoint teknis & billing (`api/verifikasi.php`, `api/paket.php`) hanya dapat diakses oleh `$_SESSION['role'] === 'admin'` (`HTTP 403` jika diakses petani).
  - Endpoint `api/perangkat.php` memisahkan aksi: `tambah_perangkat` dan `hapus_perangkat` khusus `admin`, sedangkan aksi `pindah_ruang` dapat diakses oleh `petani` khusus untuk `id_perangkat` dan `id_ruang` yang berada di bawah `$_SESSION['id_tenant']`.
  - Endpoint operasional kebun (`api/dashboard.php`, `api/baglog.php`, `api/panen.php`, `api/aktuator.php`) memfilter data berdasarkan `$_SESSION['id_tenant']`.
- **Keamanan Query:** 100% query menggunakan `MySQLi Prepared Statements`.
- **Format Respons API Web:**
  ```json
  { "status": "success | error", "message": "Pesan ringkas", "data": {} }
  ```

---

## 3. Design System Specification (Tailwind CSS — Emerald Enterprise SaaS)

### 3.1. Filosofi Visual

Mengadaptasi gaya **Structured Modern SaaS Dashboard**: _Fixed Full-Height White Sidebar_ di sisi kiri yang menyatu rapi dengan _Top Utility Bar_ melalui garis pembatas tipis `1px` (`border-slate-200`), kanvas konten berwarna abu-abu sangat terang (`#F8FAFC`), kartu metrik terstruktur dengan garis aksen atas warna, diagram _Segmented Gauge_, serta _Right Slide-Over Drawer_ untuk interaksi tambah data & pratinjau bukti transfer tanpa meninggalkan halaman. Seluruh aksen warna utama menggunakan **Hijau Emerald Agritech** (`#16A34A`).

### 3.2. Konfigurasi Tema Tailwind (`includes/head.php`)

```javascript
tailwind.config = {
  theme: {
    extend: {
      fontFamily: {
        sans: ['"Inter"', "system-ui", "sans-serif"],
      },
      colors: {
        canvas: "#F8FAFC",
        surface: "#FFFFFF",
        subtle: "#E2E8F0",
        brand: {
          DEFAULT: "#16A34A", // Emerald 600
          hover: "#15803D", // Emerald 700
          light: "#DCFCE7", // Emerald 100
          dark: "#064E3B", // Emerald 900
        },
        ink: {
          primary: "#0F172A", // Slate 900
          muted: "#64748B", // Slate 500
        },
      },
      boxShadow: {
        card: "0 1px 3px 0 rgba(15, 23, 42, 0.04), 0 1px 2px -1px rgba(15, 23, 42, 0.02)",
        drawer: "-10px 0 30px rgba(15, 23, 42, 0.08)",
      },
    },
  },
};
```

### 3.3. Palet Warna & Token Komponen

| Elemen                                 | Nilai Hex                         | Kelas Tailwind                                                                            |
| :------------------------------------- | :-------------------------------- | :---------------------------------------------------------------------------------------- |
| Latar Kanvas Utama                     | `#F8FAFC`                         | `bg-canvas`                                                                               |
| Permukaan Sidebar, Topbar & Kartu      | `#FFFFFF`                         | `bg-surface border border-subtle`                                                         |
| Garis Pembatas (_Hairline Border_)     | `#E2E8F0`                         | `border-subtle`                                                                           |
| Search Bar Input                       | `#F8FAFC`                         | `bg-slate-50 border border-slate-200 rounded-lg text-sm`                                  |
| Teks Utama & Angka KPI                 | `#0F172A`                         | `text-ink-primary tabular-nums`                                                           |
| Teks Sekunder & Subjudul               | `#64748B`                         | `text-ink-muted`                                                                          |
| Tombol Utama (_Primary CTA_)           | `#16A34A`                         | `bg-brand text-white rounded-lg hover:bg-brand-hover font-medium`                         |
| Item Menu Aktif Sidebar                | `#F0FDF4` / `#16A34A`             | `bg-emerald-50/70 text-brand font-semibold border-l-[3px] border-brand`                   |
| Pill Counter Sidebar & Tren Positif    | `#DCFCE7` / `#15803D`             | `bg-emerald-100 text-emerald-700 rounded-full px-2 py-0.5 text-xs font-semibold`          |
| Status Pending / Waspada               | `#FEF3C7` / `#B45309`             | `bg-amber-100 text-amber-700 rounded-full px-2 py-0.5 text-xs font-semibold`              |
| Status Offline / Tren Negatif / Bahaya | `#FEE2E2` / `#DC2626`             | `bg-red-100 text-red-600 rounded-full px-2 py-0.5 text-xs font-semibold`                  |
| Kartu Banner Bawah Sidebar             | `#064E3B` $\rightarrow$ `#047857` | `bg-gradient-to-br from-emerald-950 via-emerald-900 to-emerald-700 text-white rounded-xl` |

### 3.4. Pemisahan Tata Letak UI (Admin vs Petani)

1. **Shell Utama (Berlaku untuk Kedua Role):**
   - **Fixed Left Sidebar (`w-64 bg-surface border-r border-subtle flex flex-col justify-between`):**
     - **Header Sidebar (`h-16 px-5 border-b border-subtle flex items-center justify-between`):** Ikon heksagon hijau + teks **TiramKu** dan tombol _collapse_ sidebar.
     - **Daftar Menu Navigasi:** Item aktif memiliki latar hijau sangat lembut (`bg-emerald-50/70`), teks hijau `text-brand`, dan garis aksen vertikal di tepi kiri (`border-l-[3px] border-brand`).
       - _Menu Admin:_ `Dashboard`, `Verifikasi & Billing` (dengan _pill counter_ hijau jumlah transaksi `menunggu`), `Perangkat ESP32`, `Paket Langganan`, `Mitra & Pengguna`, serta grup bawah `Pengaturan` & `Log Out`.
       - _Menu Petani:_ `Dashboard`, `Ruang & Iklim`, `Data Baglog`, `Catatan Panen`, `Langganan Saya`, serta grup bawah `Pengaturan` & `Panduan IoT`.
     - **Kartu Status / Info Bawah Sidebar:** Kotak gradien hijau gelap (`from-emerald-950 to-emerald-700 rounded-xl p-4 m-4`) berisi info paket aktif (untuk Petani: _"Paket Pro — Aktif s/d 30 Des 2026"_) atau ringkasan status server IoT (untuk Admin).
   - **Top Utility Bar (`h-16 bg-surface border-b border-subtle px-6 flex items-center justify-between`):**
     - **Kiri:** _Search bar_ dengan ikon kaca pembesar dan _shortcut badge_ `⌘K`.
     - **Kanan:** Tombol indikator mode sistem, ikon lonceng notifikasi (dengan _red dot_ untuk pesan `belum` dibaca), dan avatar profil bulat.
   - **Page Header Bar (`flex flex-wrap items-center justify-between gap-4 mb-6`):**
     - **Kiri:** Judul halaman (`text-2xl font-bold text-ink-primary`).
     - **Kanan:** Deretan tombol aksi sejajar: pemilih rentang tanggal (`border border-subtle bg-surface rounded-lg px-3 py-2 text-sm`), dropdown filter ruang/periode, tombol sekunder (`Kontrol Alat` / `Tambah Widget`), dan tombol aksi utama hijau (`bg-brand text-white rounded-lg px-4 py-2 text-sm font-medium`).
   - **Right Slide-Over Drawer (`fixed inset-y-0 right-0 w-full max-w-md bg-surface shadow-drawer border-l border-subtle z-50`):**
     - Panel geser dari sisi kanan layar (dengan _backdrop_ gelap transparan) untuk **Pratinjau Gambar Bukti Transfer & Konfirmasi ACC** (Admin), **Daftarkan ESP32 Baru** (Admin), **Pindah Ruang Perangkat IoT** (Petani), **Kontrol Cepat Aktuator** (Petani), atau **Tambah Data Baglog/Panen**.

2. **Tampilan Dashboard Admin (`role === 'admin'`):**
   - **Baris 1 (4-Column KPI Grid — `grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4`):**
     1. _Mitra Kebun Aktif_ (jumlah `tenants` berstatus `aktif`).
     2. _Menunggu Verifikasi_ (jumlah `langganan_tenant` berstatus `menunggu` + pil kuning).
     3. _Total Pendapatan Bulan Ini_ (akumulasi `total_bayar` berstatus `lunas`).
     4. _Kesehatan ESP32_ (rasio `online` vs `offline`).
   - **Baris 2 (Tabel Verifikasi Pembayaran & Bukti Transfer):** Kartu tabel bersih bergaris halus (`divide-y divide-slate-100`) berisi `Kode Invoice`, `Nama Usaha & Pemilik`, `Paket`, `Total Bayar`, tombol **Lihat Bukti** (membuka pratinjau gambar bukti transfer di _Slide-Over Drawer_), serta tombol **ACC Lunas** (`bg-brand text-white`) dan **Tolak**.
   - **Baris 3 (Monitoring & Provisioning Perangkat ESP32):** Tabel seluruh unit ESP32 lintas tenant (`Serial Number`, `Mitra & Ruang`, `API Key` + tombol _Copy_, `IP Address`, `Status Koneksi`, `Terakhir Ping`) dan tombol **+ Daftarkan ESP32** yang membuka _Right Slide-Over Drawer_.

3. **Tampilan Dashboard Petani (`role === 'petani'`):**
   - **Baris 1 (4-Column KPI Grid — `grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4`):**
     1. _Suhu Ruang_ (`27.4°C` + ikon termometer hijau + pil `Ideal` + perbandingan batas).
     2. _Kelembapan_ (`83.0%` + ikon tetes air + pil `+4%` + perbandingan batas).
     3. _Baglog Produktif_ (`500` + ikon bibit + pil status + info `H-7` afkir).
     4. _Panen Bulan Ini_ (`48.5 kg` + ikon keranjang + pil `+12%` + perbandingan bulan lalu).
   - **Baris 2 (Grid Asimetris `grid-cols-1 lg:grid-cols-12 gap-5`):**
     - **Kiri (`lg:col-span-8` — Kartu Grafik Iklim + 3 Sub-Kartu Status):**
       - Bagian atas: Grafik garis (_line chart_) tren Suhu (`#16A34A` solid) dan Kelembapan (`#94A3B8` dashed) dengan _floating tooltip_ saat hover.
       - Bagian bawah: **3 Sub-Kartu Ringkasan** di dalam kotak abu-abu lembut (`bg-slate-50 rounded-xl p-3 grid-cols-3 gap-3`), masing-masing memiliki garis aksen atas berwarna (`border-t-2 border-emerald-500` untuk _Mode Sistem_, `border-t-2 border-sky-500` untuk _Status Pengabut_, dan `border-t-2 border-amber-500` untuk _Status Kipas_).
     - **Kanan (`lg:col-span-4` — Bar Chart Aktivitas & Segmented Gauge):**
       - **Atas:** Grafik batang (_Bar Chart_) durasi nyala aktuator 7 hari terakhir (`Min`–`Sab`), di mana hari aktif/tertinggi disorot dengan batang **Hijau Emerald (`#16A34A`)** dan hari lainnya berwarna abu-abu netral (`#E2E8F0`).
       - **Bawah:** Diagram setengah lingkaran bersegmen (**Segmented Semi-Circle Gauge**) dengan bilah-bilah hijau emerald yang menampilkan persentase **Kualitas Panen Grade A / Biological Efficiency (`68%`)** beserta tombol `Lihat Detail`.
   - **Baris 3 (Tabel Daftar Baglog & Status Afkir):** Kartu tabel ringkas di bagian bawah (`Kode Batch`, `Ruang`, `Jumlah`, `Estimasi Akhir`, `Status Batch`) dilengkapi bilah pencarian lokal dan filter status.

---

## 4. Struktur Folder & Roadmap Implementasi

### 4.1. Struktur Folder Proyek

```text
tiramKu/
├── index.php                 # Entry point (redirect ke pages/dashboard.php atau pages/login.html)
├── config/
│   ├── database.php          # Koneksi MySQLi & helper kuota/watchdog
│   └── session_guard.php     # Proteksi sesi, validasi role, status_akun & masa berlaku paket
├── api/
│   ├── auth.php              # Login, Logout, Profil & Register (+ upload bukti_transfer ke assets/uploads/bukti/)
│   ├── iot_telemetry.php     # Endpoint khusus ESP32 (HTTP POST 3s -> respon "1,0")
│   ├── dashboard.php         # Polling KPI, grafik & notifikasi (terisolasi per id_tenant)
│   ├── admin_tenant.php      # Verifikasi bukti bayar, ACC lunas + auto-create ruang & CRUD paket (Admin)
│   ├── perangkat.php         # Provisioning ESP32 (Admin) & Pindah Ruang Perangkat (Petani)
│   ├── ruang.php             # CRUD ruang & konfigurasi iklim (Petani, cek kuota maks_ruang)
│   ├── aktuator.php          # Kontrol ON/OFF & ubah mode iklim (Petani)
│   ├── baglog.php            # CRUD Baglog & peringatan H-7 afkir (Petani)
│   └── panen.php             # CRUD Panen, BE%, Grade A/B/C & ekspor CSV (Petani)
├── includes/
│   ├── head.php              # Meta, Google Fonts, Tailwind CSS & Chart.js
│   ├── sidebar.php           # Fixed left sidebar dinamis (Admin vs Petani, collapsible 72px)
│   ├── navbar.php            # Top utility bar search ⌘K, notif & profil
│   ├── drawer.php            # Right slide-over drawer komponen
│   └── scripts.php           # Bundle JS utilitas global
├── pages/
│   ├── login.html            # Halaman login Multi-Tenant
│   ├── register.html         # Halaman registrasi mitra + pilih paket + upload bukti transfer
│   ├── logout.php            # Hapus sesi & redirect ke pages/login.html
│   ├── dashboard.php         # Dashboard utama (render Admin / Petani)
│   ├── aktivasi.php          # Verifikasi pembayaran, pratinjau bukti & kelola paket (Admin)
│   ├── perangkat.php         # Provisioning ESP32 (Admin) & Perangkat Saya + pindah ruang (Petani)
│   ├── ruang.php             # Kelola ruang, konfigurasi iklim & kontrol aktuator (Petani)
│   ├── baglog.php            # Kelola kloter baglog & peringatan H-7 afkir (Petani)
│   ├── panen.php             # Kelola catatan panen, BE% & ekspor CSV (Petani)
│   └── pengaturan.php        # Profil, ubah password & info paket aktif
├── assets/
│   ├── css/
│   │   └── custom.css
│   ├── js/
│   │   ├── auth.js
│   │   ├── monitoring.js     # Polling 3 detik + Chart.js (Line, Bar & 25-Segment Gauge)
│   │   └── crud.js
│   └── uploads/
│       └── bukti/            # Penyimpanan gambar bukti transfer petani
├── firmware/
│   └── esp32_tiramku.ino     # Kode ESP32 (DHT22 GPIO 4 + Relay Mist 26 + Kipas 27)
├── db_tiramku.sql            # Skema 13 tabel 3NF Multi-Tenant SaaS + data dummy lengkap
└── PRD.md
```

### 4.2. Urutan Pengerjaan (Roadmap)

1. **Fase 1 — Database Multi-Tenant SaaS & IoT Core:** Import `db_tiramku.sql` (13 entitas), buat `config/database.php` dan `api/iot_telemetry.php`.
2. **Fase 2 — Autentikasi, Upload Bukti & Tenant Guard:** Buat `config/session_guard.php`, `api/auth.php` (dengan upload gambar bukti transfer), `login.html`, `register.html`, dan `logout.php`.
3. **Fase 3 — Layout & Design System Tailwind (Emerald Enterprise):** Buat `includes/head.php`, `sidebar.php`, `navbar.php`, `drawer.php`, dan `scripts.php`.
4. **Fase 4 — Dashboard Admin, Verifikasi & Provisioning:** Buat `index.php`, `api/dashboard.php`, `api/verifikasi.php` (pratinjau bukti + ACC lunas + auto-create ruang), `api/paket.php`, dan `api/perangkat.php`.
5. **Fase 5 — Dashboard Real-Time & Modul Petani:** Buat `assets/js/monitoring.js`, `api/aktuator.php`, `ruang.php` (dengan validasi kuota `maks_ruang` & fitur pindah ruang ESP32), `baglog.php`, `panen.php`, dan fitur ekspor laporan.
6. **Fase 6 — Integrasi Hardware:** _Upload_ `firmware/esp32_tiramku.ino` ke ESP32 dan uji koneksi dua arah.
