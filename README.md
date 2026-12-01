# PloyeeHub

**Your Next Career Chapter Starts Here.**

PloyeeHub adalah aplikasi pencarian kerja dengan halaman publik, workspace Job Seeker, panel Recruiter, panel Admin, serta API v1. Aplikasi menggunakan Laravel dan mempertahankan halaman Blade bersama workspace Inertia/Vue.

## Teknologi dan versi yang diverifikasi

- Laravel Framework 13.44.1; PHP lokal 8.3.24; kebutuhan PHP proyek `^8.3`.
- Breeze 2.4.2 (Blade), Spatie Laravel Permission 8.5.2, Sanctum 4.5.0.
- Tailwind CSS 3.4.19, Alpine.js 3.17.5, Vue 3.5.46, Inertia Laravel 3.8.0, Inertia Vue 3.11.0.
- Vite 8.3.8, Node.js lokal 24.21.0, npm 12.2.2.
- Plus Jakarta Sans 5.3.0 dan Material Symbols 0.49.0, keduanya dibundel dari npm.
- MySQL/MariaDB is the configured local application database; feature tests use in-memory SQLite. Production target is Supabase PostgreSQL.
- Vercel config targets `vercel-php@0.8.0` in `sin1`. Its PHP compatibility is listed by the runtime project, but this application has not been deployed or verified on Vercel.

## Fitur

- Halaman publik: beranda, pencarian lowongan dengan filter/paginasi, detail lowongan, direktori dan profil perusahaan terverifikasi, serta Tentang Kami.
- API `/api/v1`: login/token, kategori, pencarian/detail lowongan, perusahaan terverifikasi, autentikasi pengguna, simpan lowongan, dan lamaran.
- Job Seeker: dashboard, tracker Lamaran Saya, lowongan tersimpan, serta edit profil dan dokumen.
- Recruiter: profil perusahaan, pengelolaan lowongan, dashboard/statistik, pelamar, status lamaran, dan unduhan berkas terotorisasi.
- Admin: dashboard, pengguna, kategori, lowongan, lamaran, verifikasi perusahaan, dan log aktivitas.
- Penyimpanan publik dan privat dapat dipilih terpisah. CV dan dokumen privat diakses melalui controller yang memeriksa otorisasi.

## Menjalankan secara lokal

Prasyarat: PHP 8.3+, Composer, Node.js 20+ (versi 24 direkomendasikan), dan MySQL/MariaDB.

1. Buat database lokal, misalnya `ployeehub`.
2. Salin `.env.example` ke `.env`, atur koneksi database, lalu isi `DEMO_PASSWORD` dan `ADMIN_PASSWORD` untuk lingkungan lokal. Jangan commit `.env` atau memakai akun demo di production.
3. Pasang dependency, siapkan skema, dan buat aset:

   ```powershell
   composer install
   php artisan key:generate
   npm ci
   php artisan migrate --seed
   php artisan storage:link
   npm run build
   ```

4. Jalankan aplikasi dan Vite dalam dua terminal:

   ```powershell
   php artisan serve
   npm run dev
   ```

   Buka `http://localhost:8000`.

Seeder membuat akun demo berikut; kata sandi tidak dicantumkan di repository:

- `admin@ployeehub.test`
- `demo.recruiter.verified@ployeehub.test`
- `demo.recruiter.pending@ployeehub.test`
- `demo.seeker.01@ployeehub.test`, `demo.seeker.02@ployeehub.test`, `demo.seeker.03@ployeehub.test`

Kata sandi Recruiter/Job Seeker berasal dari `DEMO_PASSWORD`. Admin menggunakan `ADMIN_PASSWORD`, lalu fallback ke `DEMO_PASSWORD`; jika keduanya kosong, seeder membuat password acak yang tidak ditampilkan. Seeder demo bukan cara membuat akun admin production.

### Environment penting

| Variable | Penggunaan |
|---|---|
| `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_KEY` | Runtime Laravel; production wajib `APP_ENV=production` dan `APP_DEBUG=false`. |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi MySQL/MariaDB lokal atau PostgreSQL. |
| `DB_SSLMODE`, `DB_EMULATE_PREPARES` | SSL PostgreSQL dan opsi prepared statements untuk pooler bila diperlukan. |
| `SESSION_DRIVER`, `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_PATH`, `SESSION_DOMAIN`, `SESSION_SECURE_COOKIE`, `SESSION_SAME_SITE` | Penyimpanan dan kebijakan cookie sesi; gunakan driver persisten dan secure cookie di production HTTPS. |
| `CACHE_STORE` | Cache persisten untuk limiter dan serverless (production memakai `database`). |
| `LOG_CHANNEL` | Gunakan `stderr` di Vercel; konfigurasi lokal memakai channel Laravel standar. |
| `SANCTUM_STATEFUL_DOMAINS` | Domain frontend first-party yang diizinkan Sanctum; tambahkan domain production bila memakai login berbasis cookie. |
| `FILESYSTEM_PRIVATE_DISK`, `FILESYSTEM_PUBLIC_DISK` | Memilih disk berkas privat dan publik secara terpisah. |
| `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_PRIVATE_BUCKET`, `AWS_PUBLIC_BUCKET`, `AWS_URL`, `AWS_PUBLIC_URL`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT` | Konfigurasi adapter S3-compatible; bucket privat dan publik dipisahkan. |
| `DEMO_PASSWORD`, `ADMIN_PASSWORD` | Seeder akun demo lokal saja. |

Nilai contoh non-rahasia berada di [.env.example](./.env.example). Jangan mengirim atau menyimpan credential production di repository/chat.

## Penyimpanan berkas

Lokal: gunakan `FILESYSTEM_PRIVATE_DISK=local` untuk CV/dokumen dan `FILESYSTEM_PUBLIC_DISK=public` untuk foto/logo. Production target: Supabase Storage melalui adapter S3 Flysystem yang sudah terpasang, dengan bucket private untuk CV/NIB/dokumen dan bucket public terpisah untuk foto/logo. Atur kredensial S3 melalui Environment Variables pada layanan hosting. Jangan mengubah bucket private menjadi public atau membagikan URL file CV/NIB secara langsung.

Batas upload aplikasi: CV/dokumen maksimal 2 MB; foto/logo maksimal 1 MB.

## API dan pengujian

Koleksi Postman ada di [`docs/postman/PloyeeHub-API-v1.postman_collection.json`](./docs/postman/PloyeeHub-API-v1.postman_collection.json). Prefix API adalah `/api/v1`; browser first-party memakai sesi/cookie Sanctum, sedangkan Postman dapat meminta Bearer token melalui endpoint login. Jangan simpan token browser di `localStorage`.

Jalankan validasi lokal:

```powershell
php artisan test
npm test
npm run build
```

Tes Laravel memakai SQLite in-memory dan tidak mengubah database development. Workflow CI GitHub dikonfigurasi untuk menjalankan Composer validation/install, `npm ci`, unit test frontend, build Vite, dan tes Laravel; workflow belum dijalankan di GitHub Actions. Pemeriksaan saat ini belum menggantikan validasi migrasi pada MySQL/PostgreSQL.

## Deployment target: Supabase dan Vercel

**Belum ada deployment production yang berhasil diverifikasi.** Tidak ada URL hosting yang dicantumkan.

1. Buat project Supabase dan dua bucket Storage terpisah: private untuk CV/NIB/dokumen dan public untuk foto/logo. Gunakan S3 credentials, endpoint, region dan nama bucket dari dashboard Supabase. Konfigurasikan bucket privat tanpa akses publik; simpan seluruh credential hanya sebagai Environment Variables.
2. Untuk migrasi dari mesin lokal, gunakan Supabase **Session pooler** port `5432`. Set `DB_CONNECTION=pgsql`, host/database/user/password dari dashboard, dan `DB_SSLMODE=require`.
3. Hubungkan repository ke Vercel dan gunakan Supabase **Transaction pooler** port `6543` untuk function Vercel. Jika pooler menolak prepared statement, set `DB_EMULATE_PREPARES=true`.
4. Atur Environment Variables Vercel: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` ke domain yang benar, `APP_KEY` yang dibuat sendiri, `LOG_CHANNEL=stderr`, `CACHE_STORE=database`, `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, seluruh variable koneksi PostgreSQL dan S3, serta `FILESYSTEM_PRIVATE_DISK=s3_private` dan `FILESYSTEM_PUBLIC_DISK=s3_public`. Tambahkan domain Vercel ke `SANCTUM_STATEFUL_DOMAINS` jika menggunakan autentikasi cookie.
5. Setelah mengatur koneksi migration pada environment terkontrol, jalankan `php artisan migrate --force` sekali terhadap database Supabase sebelum melayani traffic. Jangan jalankan demo seeder pada production. Konfigurasikan build command project Vercel agar menjalankan `npm ci` dan `npm run build`, lalu periksa log deploy sebelum membuka aplikasi.
6. Setelah deployment, uji login/session, rate limit, upload dan unduh berkas privat, alur lowongan, serta akses setiap role. Jangan mengklaim siap production sebelum pemeriksaan itu lulus.

Entry point Vercel disiapkan di [`api/index.php`](./api/index.php) dan konfigurasinya di [`vercel.json`](./vercel.json). Rencana, bukti audit awal, dan hasil akhir tersedia di [`docs/PLAN.md`](./docs/PLAN.md), [`docs/AUDIT.md`](./docs/AUDIT.md), dan [`docs/REPORT.md`](./docs/REPORT.md).

## Status dan batas verifikasi

- Perintah `php artisan test`, `npm test`, `npm run build` lulus lokal; workflow CI diparse tetapi belum dijalankan di GitHub Actions.
- Koneksi dan migration MySQL/MariaDB maupun PostgreSQL/Supabase, Supabase Storage sesungguhnya, runtime Vercel, serta proses deploy belum diuji.
- Material Symbols Outlined masih membundel font sekitar 4 MB. Subsetting belum diterapkan karena ikon kategori di Admin saat ini menerima nama ikon dinamis; membatasi glyph tanpa membatasi/memigrasikan pilihan ikon dapat merusak ikon yang sudah disimpan.
- Berkas PDF dalam `modul/` tidak dapat dibaca sebagai PDF pada audit awal; kesesuaian teknis modul hanya dievaluasi terhadap checklist proyek.
