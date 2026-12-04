# PloyeeHub

**Your Next Career Chapter Starts Here.**

PloyeeHub adalah aplikasi portal lowongan kerja dan rekrutmen berbasis **Laravel 13**, **Blade**, dan **Inertia.js (Vue 3)** dengan API v1 (`/api/v1`). Aplikasi ini menghubungkan **Pencari Kerja (Job Seeker)**, **Recruiter / Perusahaan**, dan **Admin** dalam satu platform.

---

## Link Hosting / Deploy

- **Production URL (Vercel):** https://proyekakhir-website-lowongan-kerja.vercel.app

---

## Teknologi Utama

- **Backend:** PHP `^8.3`, Laravel Framework `13.x`, Laravel Breeze, Laravel Sanctum, Spatie Laravel Permission
- **Frontend:** Tailwind CSS, Alpine.js, Vue 3, Inertia.js, Vite
- **Database:** PostgreSQL (Supabase) / MySQL / MariaDB (SQLite in-memory untuk pengujian)
- **Storage:** Local disk (`local` / `public`) untuk pengembangan lokal dan S3-compatible (Supabase Storage) untuk production
- **Hosting:** Vercel (`vercel-php@0.8.0`, region `sin1`)

---

## Deskripsi Alur Aplikasi

### 1. Pengunjung Publik (Guest)
- Mengakses halaman **Beranda** (`/`), **Daftar Lowongan** (`/lowongan`) dengan filter kata kunci, kategori, lokasi, tipe pekerjaan, dan sistem kerja, serta **Detail Lowongan** (`/lowongan/{slug}`).
- Mengakses direktori **Perusahaan Terverifikasi** (`/perusahaan` dan `/perusahaan/{slug}`) serta halaman **Tentang Kami** (`/tentang-kami`).
- Mendaftar akun baru (`/register`) sebagai **Pencari Kerja** (`job_seeker`) atau **Recruiter** (`recruiter`), masuk ke akun (`/login`), atau mengatur ulang kata sandi (`/forgot-password`) menggunakan verifikasi email dan nomor telepon terdaftar.

### 2. Pencari Kerja (Job Seeker)
Setelah login, pencari kerja diarahkan ke ruang kerja `/app` (Inertia + Vue):
- **Ringkasan (`/app`):** Melihat statistik lamaran (Total, Menunggu, Diproses, Diterima), kelengkapan profil, lamaran terbaru, rekomendasi lowongan aktif, dan lowongan tersimpan.
- **Melamar Lowongan (`/lowongan/{slug}` & `/seeker/jobs/{id}/apply`):** Mengirim lamaran lengkap dengan CV (PDF/DOC/DOCX maks. 2 MB), dokumen pendukung opsional, email/telepon kontak, portofolio, dan pesan pengantar.
- **Lamaran Saya (`/app/lamaran`):** Memantau progres setiap lamaran (`Menunggu` → `Ditinjau` → `Wawancara` → `Diterima`/`Ditolak`), jadwal wawancara, catatan recruiter, pratinjau dokumen, serta pemberitahuan apabila lowongan sudah ditutup.
- **Lowongan Tersimpan (`/app/tersimpan`):** Menyimpan dan mengelola daftar lowongan favorit (termasuk penanda jika lowongan sudah ditutup).
- **Profil Saya (`/app/profil`):** Memperbarui data diri, keahlian, pendidikan, pengalaman, URL portofolio, foto profil, dan CV.
- **Akun Saya (`/app/akun`):** Melihat informasi akun utama dan mengubah kata sandi.

### 3. Recruiter / Perusahaan
Setelah login, recruiter diarahkan ke `/recruiter/dashboard`:
- **Profil & Verifikasi Perusahaan (`/recruiter/company`):** Melengkapi data perusahaan, logo, dan dokumen NIB untuk diverifikasi oleh Admin sebelum dapat mempublikasikan lowongan.
- **Langganan Paket (`/recruiter/billing`):** Memilih paket langganan, mengunggah bukti pembayaran, dan menunggu persetujuan Admin.
- **Kelola Lowongan (`/recruiter/jobs`):** Membuat, mengedit, menutup/mengaktifkan kembali, atau menghapus lowongan pekerjaan.
- **Kelola Pelamar (`/recruiter/applicants`):** Melihat daftar pelamar per lowongan atau keseluruhan, mengunduh CV/dokumen pelamar, memperbarui status lamaran, menetapkan jadwal wawancara, serta memberi catatan untuk pelamar.
- **Statistik (`/recruiter/statistics`):** Memantau performa lowongan dan jumlah pelamar.

### 4. Admin
Setelah login, admin diarahkan ke `/admin/dashboard`:
- **Manajemen Pengguna (`/admin/users`):** Mengelola data pengguna dan mengaktifkan/menonaktifkan akun.
- **Manajemen Kategori (`/admin/categories`):** Mengelola kategori pekerjaan.
- **Verifikasi Perusahaan (`/admin/companies`):** Meninjau dokumen NIB serta memverifikasi, menolak, atau membuka kembali status perusahaan.
- **Moderasi Lowongan & Lamaran (`/admin/jobs`, `/admin/applications`):** Mengatur status lowongan, menandai lowongan unggulan, dan memantau lamaran.
- **Persetujuan Langganan (`/admin/subscriptions`):** Menyetujui atau menolak pembayaran paket recruiter.
- **Log Aktivitas (`/admin/logs`):** Memantau riwayat aktivitas penting sistem.

---

## Petunjuk Instalasi (Lokal)

### Prasyarat
- **PHP 8.3+** (dengan ekstensi `pdo_mysql` / `pdo_pgsql`, `mbstring`, `openssl`, `fileinfo`, `gd`)
- **Composer**
- **Node.js 20+** (disarankan Node.js 24) & **npm**
- **MySQL / MariaDB** (mis. Laragon) atau **PostgreSQL**

### Langkah-langkah Instalasi

1. **Clone repository**
   ```powershell
   git clone <url-repository-anda>
   cd PROYEKAKHIR-LowonganKerja-8-git
   ```

2. **Install dependency PHP dan JavaScript**
   ```powershell
   composer install
   npm ci
   ```

3. **Konfigurasi Environment**
   Salin file `.env.example` menjadi `.env`:
   ```powershell
   Copy-Item .env.example .env
   ```
   Lalu buat application key:
   ```powershell
   php artisan key:generate
   ```
   Sesuaikan pengaturan database di `.env` (contoh untuk MySQL lokal atau PostgreSQL Supabase):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ployeehub
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Atur juga `DEMO_PASSWORD` (dan opsional `ADMIN_PASSWORD`) di `.env` jika ingin menjalankan seeder akun demo lokal.

4. **Migrasi Database, Seeder, dan Storage Link**
   ```powershell
   php artisan migrate --seed
   php artisan storage:link
   ```

5. **Build Aset Frontend**
   ```powershell
   npm run build
   ```

6. **Jalankan Server Lokal**
   Buka dua terminal terpisah:
   - Terminal 1 (Backend Laravel):
     ```powershell
     php artisan serve
     ```
   - Terminal 2 (Vite dev server untuk hot-reload):
     ```powershell
     npm run dev
     ```
   Akses aplikasi di `http://localhost:8000`.

### Akun Demo Seeder (Lokal)
Seeder membuat beberapa akun contoh (kata sandi mengikuti `DEMO_PASSWORD` / `ADMIN_PASSWORD` di `.env`):
- **Admin:** `admin@ployeehub.test`
- **Recruiter Terverifikasi:** `demo.recruiter.verified@ployeehub.test`
- **Recruiter Pending:** `demo.recruiter.pending@ployeehub.test`
- **Job Seeker:** `demo.seeker.01@ployeehub.test`, `demo.seeker.02@ployeehub.test`, `demo.seeker.03@ployeehub.test`

---

## Pengujian & Validasi

```powershell
php artisan test
npm test
npm run build
```

Koleksi Postman untuk endpoint `/api/v1` tersedia di [`docs/postman/PloyeeHub-API-v1.postman_collection.json`](./docs/postman/PloyeeHub-API-v1.postman_collection.json).

---

## Panduan Deploy (Vercel + Supabase)

Konfigurasi Vercel sudah tersedia pada [`vercel.json`](./vercel.json) dan entry point [`api/index.php`](./api/index.php).

1. **Siapkan Supabase:**
   - Gunakan database PostgreSQL Supabase (Session pooler port `5432` untuk migrasi, Transaction pooler port `6543` untuk runtime serverless Vercel).
   - Buat 2 bucket Supabase Storage: bucket **private** (untuk CV, NIB, bukti bayar, dokumen pendukung) dan bucket **public** (untuk foto profil dan logo perusahaan).
2. **Atur Environment Variables di Vercel:**
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `APP_URL=https://proyekakhir-website-lowongan-kerja.vercel.app`
   - `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT=6543`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE=require`, `DB_EMULATE_PREPARES=true`
   - `SESSION_DRIVER=database`, `CACHE_STORE=database`, `LOG_CHANNEL=stderr`, `SESSION_SECURE_COOKIE=true`, `SANCTUM_STATEFUL_DOMAINS=proyekakhir-website-lowongan-kerja.vercel.app`
   - `FILESYSTEM_PRIVATE_DISK=s3_private`, `FILESYSTEM_PUBLIC_DISK=s3_public`, beserta kredensial `AWS_*` dari S3 Storage Supabase.
3. **Jalankan migrasi produksi** sekali dari mesin lokal ke database Supabase:
   ```powershell
   php artisan migrate --force
   ```
4. **Deploy ke Vercel** melalui Git integration atau `vercel --prod`.

---

## Daftar Akun Demo

### JOBSEEKER

| Nama User | Email | PW |
|---|---|---|
| Cale | `rrmantio@gmail.com` | `PLOYEEHUB2026!` |
| Taylor Swift | `bbb@gmail.com` | `PLOYEEHUB2026!` |

### ADMIN

| Nama User | Email | PW |
|---|---|---|
| Administrator | `admin@ployeehub.test` | `GantiDenganPasswordKuat123!` |

### RECRUITER

| Nama PT | Email | PW |
|---|---|---|
| PT Bank Central Asia Tbk (BCA) | `recruitment.bca@gmail.com` | `PLOYEEHUB2026!` |
| PT Telekomunikasi Indonesia (Persero) Tbk (Telkom Indonesia) | `hr.telkomindonesia@gmail.com` | `PLOYEEHUB2026!` |
| PT GoTo Gojek Tokopedia Tbk | `talent.gotogroup@gmail.com` | `PLOYEEHUB2026!` |
| PT Astra International Tbk | `hrd.astrainternational@gmail.com` | `PLOYEEHUB2026!` |
| PT Unilever Indonesia Tbk | `careers.unileverid@gmail.com` | `PLOYEEHUB2026!` |
| PT Indofood Sukses Makmur Tbk | `rekrutmen.indofood@gmail.com` | `PLOYEEHUB2026!` |
| PT Bank Mandiri (Persero) Tbk | `hc.bankmandiri@gmail.com` | `PLOYEEHUB2026!` |
| PT Pertamina (Persero) | `recruitment.pertamina@gmail.com` | `PLOYEEHUB2026!` |
| PT Perusahaan Listrik Negara (Persero) / PLN | `rekrutmen.plnpusat@gmail.com` | `PLOYEEHUB2026!` |
| PT Traveloka Indonesia | `talent.travelokaid@gmail.com` | `PLOYEEHUB2026!` |
| PT Bukalapak.com Tbk | `hr.bukalapak@gmail.com` | `PLOYEEHUB2026!` |
| PT Shopee International Indonesia | `careers.shopeeid@gmail.com` | `PLOYEEHUB2026!` |
| PT Ruang Raya Indonesia (Ruangguru) | `people.ruangguru@gmail.com` | `PLOYEEHUB2026!` |
| PT Media Dokter Investama (Halodoc) | `talent.halodoc@gmail.com` | `PLOYEEHUB2026!` |
| PT Kalbe Farma Tbk | `hrd.kalbefarma@gmail.com` | `PLOYEEHUB2026!` |
| PT Santos Jaya Abadi (Kapal Api) | `hrd.santosjayaabadi@gmail.com` | `PLOYEEHUB2026!` |
| PT Pakuwon Jati Tbk | `recruitment.pakuwon@gmail.com` | `PLOYEEHUB2026!` |
| PT Maspion | `hr.maspiongroup@gmail.com` | `PLOYEEHUB2026!` |
| PT Wings Surya (Wings Group) | `careers.wingssurya@gmail.com` | `PLOYEEHUB2026!` |
| PT Semen Indonesia (Persero) Tbk (SIG) | `rekrutmen.sig@gmail.com` | `PLOYEEHUB2026!` |
| PT Petrokimia Gresik | `sdm.petrokimiagresik@gmail.com` | `PLOYEEHUB2026!` |
| PT Garudafood Putra Putri Jaya Tbk | `talent.garudafood@gmail.com` | `PLOYEEHUB2026!` |
| PT Mayora Indah Tbk | `hrd.mayoraindah@gmail.com` | `PLOYEEHUB2026!` |
| PT Bank Rakyat Indonesia (Persero) Tbk (BRI) | `hc.bankbri@gmail.com` | `PLOYEEHUB2026!` |
| PT Bank Negara Indonesia (Persero) Tbk (BNI) | `recruitment.bankbni@gmail.com` | `PLOYEEHUB2026!` |
| PT Kereta Api Indonesia (Persero) / KAI | `rekrutmen.kai@gmail.com` | `PLOYEEHUB2026!` |
| PT Garuda Indonesia (Persero) Tbk | `career.garudaindonesia@gmail.com` | `PLOYEEHUB2026!` |
| PT Paragon Technology and Innovation (Wardah) | `people.paragoncorp@gmail.com` | `PLOYEEHUB2026!` |
| PT XL Axiata Tbk | `talent.xlaxiata@gmail.com` | `PLOYEEHUB2026!` |
| PT Blue Bird Tbk | `hrd.bluebirdgroup@gmail.com` | `PLOYEEHUB2026!` |
