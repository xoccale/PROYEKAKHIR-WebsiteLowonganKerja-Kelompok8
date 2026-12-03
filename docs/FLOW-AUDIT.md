# Audit Alur PloyeeHub

## Tahap 1 — Route, tautan, dan halaman publik

### Cakupan

- Tes Feature baru berada di `tests/Feature/Flows/` dan memakai SQLite in-memory dari `phpunit.xml`, factory untuk data, serta `Storage::fake()` untuk disk lokal dan publik. Tidak ada akses jaringan.
- Memeriksa nama route pada `resources/views`, `resources/js`, dan `app`; URL internal literal dan dinamis; ID DOM yang dirujuk JavaScript; serta tombol non-submit dan handler-nya.
- Merender homepage guest, dashboard seeker Inertia, dashboard recruiter verified/pending, dan dashboard admin. URL internal yang ditemukan diperiksa terhadap status 404/500; method form dicocokkan dengan route.
- Menguji semua filter lowongan (`q`, lokasi, kategori, tipe, sistem, batas gaji, posting, sort), kombinasi, pagination, urutan hasil, dan kelanjutan query filter.
- Menguji detail lowongan draft/closed untuk guest, direktori dan detail perusahaan, Tentang Kami, serta setiap endpoint GET `/api/v1` termasuk respons JSON dan ID yang tidak ditemukan.
- Seeker Inertia `/app/*` dan Blade `/seeker/*` tidak digabungkan. Render HTML hanya memuat shell untuk halaman Inertia, jadi route/URL di komponen Vue diperiksa secara statis.

### Gagal yang ditemukan dan akar masalah

| Pemeriksaan | Hasil awal | Akar masalah dan tindak lanjut |
|---|---|---|
| `php artisan test` tanpa `APP_KEY` | Tes stateful API menghasilkan 500 (`MissingAppKeyException`). | Konfigurasi testing tidak menyediakan key meski tes memerlukan enkripsi session. `tests/TestCase.php` kini membuat key acak sementara saat runtime; tidak ada key yang ditulis ke kode, `.env`, atau file lain. |
| `npm test` dan `npm run build` sebelum pemulihan dependency | `vitest` dan `vite` tidak ditemukan. | `node_modules` belum terpasang. Dependency dipulihkan dari lockfile dengan `npm ci`; tidak ada perubahan manifest atau lockfile. |
| Audit route/tautan/halaman setelah lingkungan siap | Tidak ada route rusak atau kegagalan alur aplikasi yang terdeteksi. | Nama route, URL internal, method form, render dashboard, filter, halaman publik, endpoint API, selector DOM, dan handler tombol yang diuji semuanya lolos. Tidak ada perubahan route/controller/UI/skema database yang diperlukan. |

Selama pengembangan, beberapa assertion statis awal juga memerlukan koreksi agar tidak menganggap `$request->route('token')` sebagai route bernama atau menganggap handler Alpine/JavaScript eksternal tidak ada. Ini adalah koreksi cakupan tes, bukan cacat aplikasi.

<<<<<<< HEAD
### Tindak lanjut — Error route API pada deployment Vercel

Setelah audit, penggunaan filter pada halaman Cari Pekerjaan melaporkan `The route v1/lowongan/... could not be found`. Frontend membentuk URL API dari named route `v1.jobs.*`; route backend memang terdaftar pada `/api/v1/...` melalui prefix API Laravel. Jadi URL frontend dan deklarasi route cocok secara lokal. Akar masalah ada pada entrypoint serverless Vercel: `api/index.php` menjadi `/api/index.php`, sehingga Symfony menganggap `/api` sebagai base path dan memberikan path `/v1/...` kepada Laravel, yang tidak cocok dengan route terdaftar.

`api/index.php` kini menormalkan `SCRIPT_NAME` dan `PHP_SELF` ke `/index.php` sebelum memuat front controller Laravel. Tes regresi menggunakan variabel `SCRIPT_FILENAME` Vercel dan memastikan path tetap `/api/v1/...` serta cocok dengan route `v1.jobs.apply`. Tes regresi terarah: **1 passed, 4 assertions**; suite PHP penuh setelah perbaikan: **112 passed, 1,300 assertions**. Perbaikan ini tidak mengubah URL, deklarasi route, UI, atau skema database. Perilaku deployment langsung tetap **belum diverifikasi di CI/Vercel**.

=======
>>>>>>> ce24a557824a2b9dbc4af139498fbd1941a2ad52
### Output verifikasi final

| Perintah | Output |
|---|---|
| `php artisan config:clear` | `INFO Configuration cache cleared successfully.` |
<<<<<<< HEAD
| `php artisan test` | **112 passed, 1,300 assertions**. Dijalankan tanpa variabel `APP_KEY`; key hanya dibuat sementara oleh test harness. |
=======
| `php artisan test` | **111 passed, 1,296 assertions**. Dijalankan tanpa variabel `APP_KEY`; key hanya dibuat sementara oleh test harness. |
>>>>>>> ce24a557824a2b9dbc4af139498fbd1941a2ad52
| `LARAVEL_BYPASS_ENV_CHECK=1 npm test` | **2 test files passed, 3 tests passed** (Vitest 5.1.2). |
| `npm run build` | **Berhasil** — Vite 8.3.8, 597 modules transformed. |
| `vendor/bin/pint --test tests/TestCase.php tests/Feature/Flows` | **Passed**. |
| `npm ci` | 160 packages ditambahkan dari lockfile; audit melaporkan 0 vulnerabilities. |

Verifikasi yang sama diulang dengan `CI=true`:

| Perintah | Output |
|---|---|
| `php artisan config:clear` | Berhasil. |
<<<<<<< HEAD
| `CI=true php artisan test` | **112 passed, 1,300 assertions**. |
=======
| `CI=true php artisan test` | **111 passed, 1,296 assertions**. |
>>>>>>> ce24a557824a2b9dbc4af139498fbd1941a2ad52
| `CI=true LARAVEL_BYPASS_ENV_CHECK=1 npm test` | **2 test files passed, 3 tests passed**. |
| `CI=true npm run build` | **Berhasil** — Vite 8.3.8, 597 modules transformed. |

Perintah `git ls-files config/inertia.php` mengonfirmasi file konfigurasi Inertia sudah tracked; opsi `ensure_pages_exist` yang diminta tidak perlu ditambahkan. `public/images/ployeehub-logo.svg` tetap ada dan tidak diubah. Nama file diverifikasi pada worktree Linux-sensitive melalui path Git yang tepat; eksekusi ini sendiri dilakukan lokal Windows. **Belum diverifikasi di CI/Vercel.**

### Commit

- Basis worktree: `e5820b8` (`origin/main`).
<<<<<<< HEAD
- Audit Tahap 1: `22b6667 fix(alur): audit route dan alur publik otomatis`.
- Perbaikan prefix API Vercel dicatat terpisah pada branch `fix/alur-1-route-publik` dengan pesan `fix(alur): perbaiki prefix API Vercel`.
=======
- Perubahan Tahap 1 dicatat pada commit branch `fix/alur-1-route-publik`; lihat hash commit pada laporan akhir.
>>>>>>> ce24a557824a2b9dbc4af139498fbd1941a2ad52

### Keputusan diperlukan

1. Tetap putuskan secara terpisah pada tahap berikutnya apakah dua workspace pencari kerja (`/app/*` Inertia dan `/seeker/*` Blade) akan dipertahankan atau suatu saat disatukan. Tahap ini tidak mengubah, menghubungkan, atau menyatukan keduanya.
2. Tidak ada keputusan desain/struktur tambahan yang menghambat Tahap 1.
