# TiramKu

Aplikasi web berbasis IoT untuk memantau suhu dan kelembapan kumbung jamur tiram secara *real-time*, mengontrol pengabut (*mist*) dan kipas secara otomatis/manual, serta mengelola siklus baglog hingga catatan panen.

Sistem ini menggunakan arsitektur **Multi-Tenant SaaS**: setiap mitra kebun memiliki data ruang, sensor, baglog, dan panen yang terisolasi, sementara Admin mengelola verifikasi pembayaran, paket langganan, dan perangkat ESP32.

---

## Pembagian Peran

- **Admin (Penyedia & Teknisi IoT)**
  - Verifikasi bukti transfer pendaftaran mitra dan aktivasi akun (`ACC` otomatis membuat 1 ruang awal + aturan iklim default).
  - Kelola paket langganan (`maks_ruang`, `maks_perangkat`, harga).
  - Provisioning perangkat ESP32 (`serial_number`, `api_key`, dan paket aktuator bawaan) serta pantau status koneksi global (`online`/`offline`).

- **Petani (Pemilik / Operator Kebun)**
  - Pantau suhu & kelembapan *real-time* (polling tiap 3 detik) dan grafik tren harian.
  - Atur mode iklim (`otomatis` / `manual`) dan kontrol sakelar Pengabut / Kipas (otomatis terkunci saat mode `otomatis` aktif).
  - Kelola ruang budidaya (sesuai kuota paket) dan pindahkan unit ESP32 antar ruang milik sendiri.
  - Kelola batch baglog (dengan peringatan otomatis `H-7` sebelum afkir), catat hasil panen (`Grade A/B/C` + *Biological Efficiency*), dan ekspor laporan CSV.

---

## Tech Stack & Hardware

- **Backend:** PHP 8.x Native, MySQLi (*Prepared Statements*)
- **Database:** MySQL / MariaDB (`db_tiramku`, 13 tabel 3NF)
- **Frontend:** HTML5, Tailwind CSS, Vanilla JavaScript (`Fetch API` + `Chart.js`)
- **Hardware:** ESP32 Dev Module, Sensor DHT22 (`GPIO 4`), Relay Pengabut (`GPIO 26`), Relay Kipas (`GPIO 27`)

---

## Cara Menjalankan di Laragon

1. **Pastikan proyek berada di folder Laragon:**
   `C:\laragon\www\tiramKu\`
2. **Nyalakan Apache dan MySQL** di aplikasi Laragon.
3. **Import database `db_tiramku.sql`:**
   Jalankan script shortcut berikut dari terminal di dalam folder proyek:
   ```powershell
   .\import_db.bat
   ```
   *(Alternatif manual: buka phpMyAdmin/HeidiSQL lalu import `db_tiramku.sql`.)*
4. **Buka di browser:**
   `http://localhost/tiramKu/`

### Akun Demo Bawaan
Semua akun demo menggunakan password: `password`

| Role | Username | Status | Keterangan |
| :--- | :--- | :--- | :--- |
| Admin | `admin` | Aktif | Pengelola sistem & verifikasi |
| Petani | `budi_tiram` | Aktif | Kebun Tiram Lembang Jaya (siap pakai) |
| Petani | `siti_jamur` | Pending | Menunggu ACC dari Admin |

---

## Setup Firmware ESP32

1. Buka file `firmware/esp32_tiramku.ino` di Arduino IDE.
2. Pastikan library **DHT sensor library** (Adafruit) sudah terpasang.
3. Sesuaikan 3 bagian konfigurasi berikut sebelum upload:
   - `WIFI_SSID` dan `WIFI_PASSWORD`
   - `SERVER_URL` → arahkan ke IPv4 PC Laragon, contoh: `http://192.168.1.10/tiramKu/api/iot_telemetry.php`
   - `SERIAL_NUMBER` dan `API_KEY` → samakan dengan data perangkat dari Dashboard Admin
4. Rangkaian pin standar (*plug-and-play*):
   - **DHT22:** `GPIO 4`
   - **Relay Pengabut:** `GPIO 26`
   - **Relay Kipas:** `GPIO 27`

---

## Struktur Folder

```text
tiramKu/
├── index.php                 # Router awal (redirect ke pages/dashboard.php atau pages/login.html)
├── import_db.bat             # Shortcut terminal untuk import ulang db_tiramku.sql
├── db_tiramku.sql            # Skema 13 tabel 3NF + data demo awal
├── config/
│   ├── database.php          # Koneksi MySQLi, helper JSON, watchdog 15 detik, & cek kuota
│   └── session_guard.php     # Cek sesi login, role, status akun, & masa aktif paket
├── api/
│   ├── auth.php              # Login, logout, registrasi (+ upload bukti bayar), profil
│   ├── iot_telemetry.php     # Endpoint POST 3 detik dari ESP32
│   ├── dashboard.php         # Data KPI, grafik, baglog, & notifikasi
│   ├── admin_tenant.php      # Verifikasi pembayaran, ACC/tolak mitra, & kelola paket
│   ├── perangkat.php         # Provisioning ESP32 (Admin) & pindah ruang (Petani)
│   ├── ruang.php             # CRUD ruang & konfigurasi ambang iklim
│   ├── aktuator.php          # Ubah mode iklim & toggle ON/OFF aktuator
│   ├── baglog.php            # CRUD batch baglog & status H-7 afkir
│   └── panen.php             # CRUD catatan panen, BE%, & ekspor CSV
├── includes/                 # Komponen UI (head, sidebar, navbar, drawer, scripts)
├── pages/                    # Seluruh halaman antarmuka (login, register, dashboard, CRUD)
├── assets/
│   ├── css/custom.css
│   ├── js/                   # utils.js, sidebar.js, auth.js, dashboard-admin.js, dashboard-petani.js, aktivasi.js, perangkat.js, ruang.js, baglog.js, panen.js, pengaturan.js
│   └── uploads/bukti/        # Lokasi penyimpanan gambar bukti transfer
└── firmware/
    └── esp32_tiramku.ino     # Kode ESP32
```

---

## Ringkasan Endpoint API

| Endpoint | Fungsi | Akses |
| :--- | :--- | :--- |
| `POST /api/auth.php` | Login, register + upload bukti, logout, profil | Publik / Login |
| `POST /api/iot_telemetry.php` | Terima suhu & kelembapan dari ESP32, balas `mist,kipas` (`1,0`) | ESP32 (`api_key`) |
| `GET /api/dashboard.php` | Data dashboard real-time (polling 3 detik) | Admin & Petani |
| `GET/POST /api/admin_tenant.php` | ACC/tolak pendaftaran & kelola paket | Khusus Admin |
| `GET/POST /api/perangkat.php` | Tambah/hapus ESP32 (Admin) & pindah ruang (Petani) | Admin & Petani |
| `GET/POST /api/ruang.php` | Kelola ruang budidaya & aturan iklim | Khusus Petani |
| `POST /api/aktuator.php` | Ubah mode (`otomatis`/`manual`) & kontrol relay | Khusus Petani |
| `GET/POST /api/baglog.php` | Kelola batch baglog & cek peringatan H-7 | Khusus Petani |
| `GET/POST /api/panen.php` | Catat panen, statistik grade, & `?action=export_csv` | Khusus Petani |
