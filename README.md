# PloyeeHub

Your Next Career Chapter Starts Here.

Fondasi aplikasi lowongan kerja berbasis Laravel 13. Fase 1 menyiapkan Laravel, Breeze Blade, Vite/Tailwind, layout dan komponen dasar, skema data, model, factory, serta data demo.

## Versi yang diverifikasi

- Laravel Framework: 13.44.1
- PHP lokal: 8.3.24 (Laravel 13 meminta PHP `^8.3`)
- Laravel Breeze: 2.4.2, stack Blade
- Tailwind CSS: 3.4.19 (hasil instalasi Breeze; konfigurasi Vite Tailwind v4 bawaan skeleton dihapus)
- Vite: 8.3.8
- Node.js lokal: 24.21.0
- Middleware CSRF Laravel Framework 13.44.1: `Illuminate\Foundation\Http\Middleware\PreventRequestForgery`
- Plus Jakarta Sans: `@fontsource/plus-jakarta-sans` 5.3.0
- Material Symbols: `material-symbols` 0.49.0
- Runtime Vercel yang dikonfigurasi: `vercel-php@0.8.0`, yang mendukung PHP 8.4.x menurut [matriks versi runtime](https://github.com/juicyfx/vercel-php#versions). Deployment aplikasi tetap belum diverifikasi karena proyek belum dihubungkan ke akun Vercel.

## Menjalankan secara lokal

1. Pasang PHP 8.3+, Composer, Node.js 20+, dan MySQL/MariaDB.
2. Buat database MySQL bernama `ployeehub`.
3. Salin `.env.example` menjadi `.env`, lalu isi kredensial database dan `DEMO_PASSWORD` lokal untuk akun recruiter/seeker demo.
4. Jalankan:

   ```powershell
   composer install
   php artisan key:generate
   npm ci
   php artisan migrate --seed
   npm run dev
   ```

5. Buka `http://localhost:8000` setelah menjalankan `php artisan serve`.

Seeder membuat akun demo `admin@ployeehub.test`, `demo.recruiter.verified@ployeehub.test`, `demo.recruiter.pending@ployeehub.test`, dan tiga akun `demo.seeker.*@ployeehub.test`. Password admin diambil dari `ADMIN_PASSWORD` di `.env` (jika kosong, memakai `DEMO_PASSWORD`; jika keduanya kosong, seeder membuat password acak yang tidak ditampilkan, sehingga atur salah satunya sebelum `php artisan db:seed`). Password akun recruiter/seeker diambil dari `DEMO_PASSWORD`. Password tidak pernah ditulis di kode atau repository. Kredensial seeder hanya untuk demo lokal dan jangan gunakan seeder ini untuk membuat akun admin produksi.

Untuk tes otomatis, `php artisan test` menggunakan SQLite in-memory agar tidak mengubah database MySQL lokal.

## Deployment

`api/index.php` dan `vercel.json` menyiapkan entry point Vercel (`sin1`, runtime `vercel-php@0.8.0`) serta database PostgreSQL eksternal. Gunakan Supabase Session pooler port 5432 untuk lingkungan lokal/migrasi dan Transaction pooler port 6543 di Vercel. Kredensial wajib disimpan sebagai environment variables, bukan di repository. Jika Transaction pooler melaporkan prepared statement tidak tersedia, set `DB_EMULATE_PREPARES=true`.

Deployment belum dilakukan dan tidak ada URL hosting yang dicantumkan.
