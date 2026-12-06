# LaundryKu — Sistem Jasa Laundry Online Full-Stack (Laravel 10 + Laragon)

Aplikasi web full-stack manajemen jasa laundry antar-jemput dan operasional outlet berbasis **Laravel 10**, **PHP 8.1**, **MySQL 8 (Laragon port 3307)**, **Blade**, dan desain **Tactile Neumorphism ("Warm Linen & Terracotta Clay")** yang unik tanpa warna neon atau tampilan generik.

## 1. Menjalankan di Laragon

- **Junction Laragon**: `C:\laragon\www\laundryku` → proyek ini.
- **Apache VirtualHost**: `C:\laragon\etc\apache2\sites-enabled\auto.laundryku.test.conf` (`http://laundryku.test` saat Laragon Apache aktif).
- **Database MySQL Laragon**: Port `3307`, Database `laundryku_db`, User `root`, Password kosong (agar tidak bentrok dengan service MySQL lain di port `3306`).
- **Atau jalankan langsung via script**:
  ```powershell
  .\start-laragon-dev.ps1
  ```
  Lalu buka `http://127.0.0.1:8000` (atau `http://laundryku.test` jika Laragon Apache + hosts aktif).

## 2. Akun Demo Ter-seed (`php artisan migrate:fresh --seed`)

| Peran | Halaman Login | Email | Kata Sandi |
|---|---|---|---|
| **Superadmin** | `/panel/masuk` | `superadmin@laundryku.test` | `SuperAdmin#2026!` |
| **Admin Outlet Plumbon** | `/panel/masuk` | `admin@laundryku.test` | `AdminOutlet#2026!` |
| **Staf Outlet Plumbon** | `/panel/masuk` | `staf@laundryku.test` | `StafOutlet#2026!` |
| **Kurir Plumbon 1 (Agus)** | `/panel/masuk` | `kurir@laundryku.test` | `KurirOutlet#2026!` |
| **Kurir Plumbon 2 (Fajar)** | `/panel/masuk` | `kurir2@laundryku.test` | `KurirOutlet#2026!` |
| **Member Gold** | `/masuk` | `budi@laundryku.test` | `MemberBudi#2026!` |
| **Member Silver** | `/masuk` | `sari@laundryku.test` | `MemberSari#2026!` |

Contoh tiket aktif publik di `/cek-status`: **`LDR-261205-0042`** · 4 digit akhir WA: **`7890`**.

## 3. Pengaturan OTP Real & Google OAuth Real (`.env`)

Aplikasi ini **tidak menggunakan OTP atau Google OAuth palsu**.

### A. Real Email OTP (SMTP Gmail)
1. Aktifkan *2-Step Verification* pada akun Google Anda dan buat **App Password** 16 karakter di [myaccount.google.com/apppasswords](https://myaccount.google.com/apppasswords).
2. Isi kredensial pada `.env`:
   ```env
   MAIL_MAILER=smtp
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USERNAME=emailanda@gmail.com
   MAIL_PASSWORD=abcdefghijklmnop
   MAIL_ENCRYPTION=tls
   MAIL_FROM_ADDRESS="emailanda@gmail.com"
   MAIL_FROM_NAME="LaundryKu"
   ```
3. Login sebagai **Superadmin** → buka **Pengaturan global** → kirim uji email lewat tombol **Kirim Email Tes SMTP Real** untuk verifikasi langsung.

### B. Real Google Authenticator (TOTP RFC 6238)
- Sudah berjalan **100% langsung tanpa kredensial pihak ketiga**: Member cukup buka **Profil** → scan QR code menggunakan **Google Authenticator** / **Authy** → aktivasi 2FA TOTP.

### C. Real Google OAuth 2.0 (Socialite)
1. Buka Google Cloud Console → **APIs & Services → Credentials → Create OAuth client ID (Web application)**.
2. Tambahkan Authorized Redirect URI:
   - `http://127.0.0.1:8000/auth/google/callback` (untuk `php artisan serve`)
   - atau `http://laundryku.test/auth/google/callback` (untuk Laragon Apache)
3. Isi di `.env`:
   ```env
   GOOGLE_CLIENT_ID=your-client-id.apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=GOCSPX-your-secret
   GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
   ```

### D. Midtrans Core API v2 (QRIS, VA BCA/BNI/BRI/Mandiri/Permata, GoPay)
1. Daftar di [dashboard.sandbox.midtrans.com](https://dashboard.sandbox.midtrans.com/) → **Settings → Access Keys**.
2. Isi di `.env`:
   ```env
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxx
   MIDTRANS_IS_PRODUCTION=false
   ```
3. Arahkan Payment Notification URL Midtrans ke `POST /api/midtrans/notification` (tervalidasi SHA-512 otomatis).

### E. Komponen React & API Interaktif, Socket.IO, Rust Engine & Vite Build
Aplikasi ini menggunakan Vite + React 18 pada 4 modul utama yang terhubung ke REST JSON API Laravel:
1. **Kanban Antrean Cucian** ([kanban-dnd.jsx](resources/js/kanban-dnd.jsx)): `@dnd-kit/core` drag-and-drop & Stage Drop-Dock mengonsumsi `GET /panel/api/kanban` dan `POST /panel/api/kanban/{order}/move`.
2. **Tabel Pesanan Admin** ([dashboard-table.jsx](resources/js/dashboard-table.jsx)): `@tanstack/react-table` sorting/filtering/pagination mengonsumsi `GET /panel/api/orders`.
3. **Panel Rute & Tugas Kurir** ([courier-route-panel.jsx](resources/js/courier-route-panel.jsx)): Daftar tugas + peta multi-pin Leaflet mengonsumsi `GET /panel/api/kurir/tugas` dan `POST /panel/kurir/tugas/{task}/mulai`.
4. **Pusat Chat Pelanggan Shopee-Style** ([chat-center.jsx](resources/js/chat-center.jsx)): Split-pane inbox real-time dengan Socket.IO `chat:message`, template balasan cepat, lampiran gambar aman, dan moderasi pesan/percakapan 1-per-1.

### F. Kelengkapan CRUD & Fitur Per Peran
- **Member (`/member/*`)**:
  - Pesanan jemput/antar 4 langkah (`OrderWizardController`), lacak & konfirmasi selisih berat >20%, pembayaran Midtrans/transfer, PDF struk.
  - **Buku Alamat CRUD Penuh (`/member/alamat`)**: Create, Read, **Edit (`PUT /member/alamat/{address}`)** lengkap dengan pin peta Leaflet & alamat utama, serta Delete.
  - **Profil, Avatar, Preferensi & 2FA (`/member/profil`)**: Ubah identitas, foto profil privat (`/file-aman/avatars/...`), alamat domisili, kata sandi (verifikasi sandi lama), preferensi outlet favorit, catatan cucian default, toggle notifikasi, TOTP Google Authenticator, Email OTP, & keluar semua perangkat lain.
  - **Komplain 2-arah (`/member/komplain`)**, **Pusat Chat Pelanggan (`/member/chat`)** real-time ala e-commerce (tanya per outlet/pesanan, kirim gambar, status baca, langsung dari detail pesanan/komplain), & **Ulasan (`/member/ulasan`)**.
- **Kurir (`/panel/kurir/*`)**:
  - **Bursa Orderan & Rute (`/panel/kurir/tugas`)**: Orderan jemput/antar masuk ke Bursa Orderan outlet agar kurir aktif dapat langsung mengambil (`Ambil orderan` dengan kunci transaksi atomik anti-double-claim) atau melepaskan kembali ke bursa sebelum berangkat, lengkap dengan peta multi-pin Leaflet, toggle status `Siap Tugas`/`Istirahat`, tombol **Laporkan ke Admin**, upload bukti foto & COD serah terima (`/panel/kurir/tugas/{task}`), rekap setoran COD harian/bulanan (`/panel/kurir/setoran-cod`), serta profil/kendaraan/2FA (`/panel/profil`).
- **Staf (`/panel/*`)**:
  - Ringkasan shift & pencarian tiket + editor catatan penanganan (`/panel/staf/ringkasan`), antrean Kanban drag-and-drop (`/panel/kanban`) dengan proteksi tahap serah terima/antar kurir, kasir walk-in (termasuk opsi `Antar Kurir`) + label 58mm (`/panel/terima-cucian`), verifikasi bayar & input timbangan live `/panel/serah-terima`, rekap kas dengan filter metode (`/panel/rekap-kas`), **Pusat Chat Pelanggan (`/panel/chat`)** real-time dengan template balasan cepat, kelola pemakaian stok bahan 1-per-1 + **Laporkan ke Admin** (`/panel/pengeluaran-stok`), serta profil & jadwal shift (`/panel/profil`).
- **Admin Outlet (`/panel/*`) & Superadmin Pusat (`/panel/superadmin/*`)**:
  - **Admin Outlet**: Dashboard KPI cabang + permintaan restok dari staf, penugasan/reschedule kurir (hanya muncul pada pesanan jemput/antar kurir), layanan/add-on/voucher/promo/slot/pegawai/poin member/ulasan, **Komplain ringkas scrollable + Chat Pelanggan (`/panel/komplain`, `/panel/chat`)** lengkap dengan hapus pesan/percakapan 1-per-1, **Pengeluaran & Stok 1-per-1 (Edit/Hapus/Restok/Laba Bersih)**, serta laporan CSV/PDF cabang.
  - **Superadmin Pusat**: Kontrol multi-outlet, kelola cabang (`/panel/superadmin/outlet`), akun admin & unlock user (`/panel/superadmin/akun`), aturan global level member (`PUT /panel/member-level/{level}`), laporan gabungan seluruh cabang PDF/CSV (`/panel/superadmin/laporan-gabungan`), eskalasi komplain (`>= Rp100.000`), serta pengaturan global + uji SMTP & WhatsApp Gateway API (`/panel/superadmin/pengaturan`).
- **PWA (Installable App & Offline Fallback)**:
  - Dilengkapi [manifest.webmanifest](public/manifest.webmanifest), ikon [icon-pwa.svg](public/images/icon-pwa.svg), Service Worker [sw.js](public/sw.js), dan halaman fallback [offline.html](public/offline.html).
- **WhatsApp Gateway API Real (`.env`)**:
  - Set `WHATSAPP_ENABLED=true`, `WHATSAPP_API_URL=https://api.fonnte.com/send`, dan `WHATSAPP_API_TOKEN=...` di `.env` agar notifikasi progres cucian otomatis terkirim ke WhatsApp member (dapat diuji dari `/panel/superadmin/pengaturan`).

### G. Menjalankan Server Real-time & Build Produksi
- **Build bundle React + Three.js + dnd-kit + TanStack Table + Swiper + Lenis**:
  ```powershell
  & 'C:\Program Files\nodejs\npm.cmd' run build
  ```
- **Jalankan Socket.IO server (`http://127.0.0.1:3001`)**:
  ```powershell
  node realtime/server.mjs
  ```
- **Jalankan Rust Engine (`http://127.0.0.1:8085`)** (opsional jika Rust/Cargo terpasang; fallback otomatis ke PHP):
  ```powershell
  cd rust-engine; cargo run --release
  ```
- **Menjalankan Test Suite PHPUnit**:
  ```powershell
  php artisan test
  ```

## 4. Ringkasan Keamanan OWASP Top 10
- **A01 Broken Access Control**: Middleware `RoleMiddleware` pada seluruh rute portal, validasi kepemilikan member & isolasi outlet, penyajian berkas privat terotorisasi lewat `/file-aman/{folder}/{filename}`, serta penyamaran nama & penyembunyian alamat di pelacak publik.
- **A02 Cryptographic Failures**: Password di-hash menggunakan **Argon2id**, kode OTP disimpan ter-hash `HMAC-SHA256` dengan batas 5 menit & 5 percobaan, secret TOTP 2FA dienkripsi `Crypt::encryptString`, dan session dienkripsi di database.
- **A03 Injection**: Query Builder / Eloquent ORM parameterized penuh & auto-escaping Blade `{{ }}`.
- **A04 Insecure Design**: Perhitungan harga, pembulatan 0,5 kg, diskon level, promo otomatis, voucher, dan penukaran poin diproses 100% di sisi server (`PricingService`) dalam transaksi database dengan `lockForUpdate()`.
- **A05 Security Misconfiguration**: `SecurityHeadersMiddleware` menambahkan strict CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, dan menghapus header `X-Powered-By`.
- **A07 Identification & Authentication Failures**: Kebijakan sandi kuat (min. 8 huruf besar/kecil/angka/simbol), proteksi brute-force rate limiter + penguncian akun progresif 15 menit setelah 5 gagal masuk, regenerasi ID session saat login, penghapusan sesi lain saat reset sandi, OTP Email Real & TOTP Google Authenticator.
- **A08 Integrity Failures**: Validasi MIME magic-byte (`finfo`) + re-encoding gambar dengan GD untuk menghapus metadata EXIF/payload berbahaya sebelum disimpan ke disk privat.
- **A09 Security Logging & Monitoring**: `AuditLogService` mencatat login berhasil/gagal, lockout akun, OTP, perubahan harga layanan, diskon manual kasir, verifikasi bayar, dan pembatalan pesanan.
