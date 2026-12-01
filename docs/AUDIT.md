# Audit Awal PloyeeHub

Tanggal audit: 1 Desember 2026  
Ruang lingkup: inspeksi baca-saja sebelum implementasi, mencakup kode, route, skema, konfigurasi, tes, build, dan referensi desain.

## Ringkasan

Fondasi Laravel dan panel berbasis Blade sudah berjalan; audit baseline menghasilkan **49 tes lulus (297 assertion)** dan **`npm run build` sukses**. Aplikasi belum siap produksi: upload masih diarahkan ke disk lokal/public, adapter S3 belum terpasang, rate limiter memakai cache `array` di Vercel, dan CV profil tersimpan pada disk public. Ada pula bug akses lowongan draft/closed dan ketidaksesuaian batas validasi dengan skema.

### Bukti baseline dan lingkungan

| Pemeriksaan | Hasil |
|---|---|
| `php artisan route:list --except-vendor` | **80 route**, semuanya route web; tidak ada API v1. Route di `routes/web.php` dan `routes/auth.php`. |
| `php artisan test` | **49 passed, 297 assertions, 24.27s**. |
| `npm run build` | **Berhasil**, Vite 8.3.8. Font Material Symbols Outlined yang dibundel berukuran **4,025,760 byte (~3.84 MiB)**. |
| Runtime lokal | PHP 8.3.24, Laravel Framework 13.44.1, Composer 2.10.3, Node 24.21.0, npm 12.2.2. |
| Dependensi UI/backend | Breeze 2.4.2, Tailwind 3.4.19, Alpine 3.17.5, Vite 8.3.8, Plus Jakarta Sans 5.3.0, Material Symbols 0.49.0. |
| Belum terpasang | `laravel/sanctum`, `spatie/laravel-permission`, `inertiajs/inertia-laravel`, `league/flysystem-aws-s3-v3`, Vue, Inertia Vue adapter, Chart.js. |
| Status Git sebelum penulisan laporan | Branch `main`, worktree bersih; `.env` tidak dilacak Git. |

Build di atas adalah baseline sebelum perubahan dokumentasi. Build menghasilkan font ikon besar, tetapi belum ada tes browser/perangkat atau deployment yang dijalankan.

## Fitur yang sudah benar

- Laravel 13 + Breeze Blade, Vite/Tailwind lokal, Alpine.js, font Plus Jakarta Sans, layout dan komponen Blade dasar telah dipasang. Tata letak admin/recruiter mempunyai navigasi mobile, dan sebagian besar kontrol menggunakan route bernama.
- Domain memakai `job_listings` (tidak bentrok dengan tabel queue `jobs`); enum PHP backed string, model dan relasi utama, migration, factory, serta seeder sudah ada.
- Seeder menggunakan `firstOrCreate` untuk data utama dan menyediakan 10 perusahaan, 8 kategori, 20 lowongan, 15 lamaran, dan 6 akun demo. Password dibaca dari environment, tidak di-hardcode sebagai kredensial.
- Dashboard admin/recruiter dan statistik seeker memakai query database; eager loading, `withCount`, agregasi, serta scope `active`/`search` sudah digunakan di sejumlah jalur. `Model::preventLazyLoading` dan `preventSilentlyDiscardingAttributes` aktif di luar production.
- Role saat ini dijaga oleh middleware `role` yang didaftarkan di `bootstrap/app.php`. Grup admin/recruiter/seeker memakai `auth` + role; login mengecek `is_active` dan punya rate limiting melalui `LoginRequest`.
- Pemeriksaan ownership ada pada policy/Gate untuk edit lowongan recruiter, status/akses pelamar recruiter, dan detail lamaran seeker. Dokumen NIB/CV lamaran diambil melalui controller; NIB recruiter dibatasi ke perusahaan sendiri.
- `$fillable` `User` tidak memuat `role` atau `is_active`; registrasi meng-validasi hanya role seeker/recruiter lalu menetapkan role di server. Controller juga mengisi field sensitif secara eksplisit.
- Blade memakai `{{ }}` untuk keluaran umum. Satu keluaran raw yang ditemukan membungkus input dengan `e()` (`resources/views/seeker/jobs/show.blade.php:127`). Query `whereRaw` yang ditemukan memakai binding; sort yang diperiksa bercabang pada nilai yang diizinkan, tidak meneruskan nama kolom dari input.
- Form web memakai CSRF bawaan Laravel; ditemukan 51 pemakaian `@csrf`. Company website sudah dibatasi ke `http`/`https`.
- `URL::forceScheme('https')` aktif di production. Konfigurasi PostgreSQL memiliki `DB_SSLMODE` dan opsi `DB_EMULATE_PREPARES`.
- Tes yang ada mencakup alur autentikasi Breeze, CRUD kategori, beberapa RBAC, pembaruan perusahaan/lowongan, riwayat/status lamaran, unduhan berkas berotorisasi, dan detail lamaran milik seeker.

## Masalah dan temuan berprioritas

| ID | Prioritas | Temuan dan bukti | Dampak / tindakan |
|---|---|---|---|
| A-01 | **Critical** | Penyimpanan upload tidak memakai abstraction terpusat/disk dari environment. Contoh: `SeekerApplicationController.php:99-120`, `SeekerProfileController.php:47-59,89,105`, `RecruiterCompanyController.php:56-68,98,115-120`, `RecruiterApplicantController.php:208-212`, `AdminCompanyController.php:115-136`, `AdminApplicationController.php:54-62`. `config/filesystems.php:45-62` menyediakan satu disk `s3`, tetapi adapter `league/flysystem-aws-s3-v3` tidak terpasang. | Upload di filesystem lokal Vercel tidak persisten/read-only dan disk S3 tidak dapat digunakan tanpa adapter. File bisa gagal disimpan, unduhan gagal, atau rekaman menunjuk berkas yang tidak ada. Implementasikan `FileStorageService`, disk privat/publik berbasis env, adapter S3, cek kegagalan simpan, dan uji `Storage::fake()`. |
| A-02 | **High** | CV profil disimpan/dihapus/diunduh memakai disk `public` (`SeekerProfileController.php:54-59,101-105`); CV ini juga dapat dipakai ulang untuk lamaran (`SeekerApplicationController.php:79-112`). | CV memuat data pribadi dan harus privat. Pindahkan ke disk privat dan layani hanya lewat controller yang memeriksa pemilik/otorisasi; migrasikan path yang sudah ada dengan prosedur aman. |
| A-03 | **High** | Pemeriksaan status detail lowongan salah operator: `SeekerJobController.php:80-84` memakai `if (!$jobListing->status->value === 'active')`. Negasi membuat ekspresi tidak pernah cocok dengan string `'active'`; tidak ada pembatas deadline pada detail. `SeekerApplicationController.php:60-88` memeriksa duplikasi, tetapi tidak menegakkan status aktif atau deadline dan tidak memanggil Gate `apply-job`. | Seeker dapat membuka lowongan draft/closed dengan ID dan mengirim lamaran untuk lowongan yang tidak dapat dilamar. Perbaiki guard, gunakan satu aturan/Gate untuk status + deadline + akun aktif + duplikasi, dan tangani konflik UNIQUE saat race. |
| A-04 | **High** | `vercel.json:37-38` memaksa `CACHE_STORE=array`; rate limit login di `LoginRequest.php` memakai Laravel `RateLimiter`. | Cache array tidak membagi hit antar-request/serverless invocation, sehingga throttle yang bekerja lokal tidak dapat diandalkan di Vercel. Gunakan cache persisten (database/Redis yang sesuai) dan tes hitungan lintas request. |
| A-05 | **High** | Limit aktual lebih tinggi dari spesifikasi dan batas body Vercel: CV 5 MB dan dokumen 10 MB pada `SeekerApplicationController.php:86-87`; CV profil 5 MB/foto 2 MB pada `SeekerProfileController.php:33-34`; logo 2 MB/NIB 4 MB pada `UpdateCompanyProfileRequest.php:50-51`. Teks form menyebut 5/10 MB (`seeker/applications/create.blade.php:103-121`), foto 2 MB (`seeker/profile/edit.blade.php:162`), logo 2 MB/NIB 4 MB (`recruiter/company/edit.blade.php:38,167`). | Request dapat ditolak runtime Vercel (body sekitar 4.5 MB); UI juga bertentangan dengan spesifikasi. Samakan validasi dan teks: CV/dokumen <=2 MB, foto/logo <=1 MB. |
| A-06 | **High** | Migration membatasi `applications.cover_letter` menjadi `string(500)` (`2026_11_25_000005_create_applications_table.php:18`), sedangkan validasi menerima 5,000 karakter (`SeekerApplicationController.php:83`). | Input validasi dapat gagal saat insert di MySQL strict/PostgreSQL atau tidak sesuai batas bisnis. Selaraskan validasi dengan 500 karakter dan tambahkan tes batas 500/501; jangan mengedit migration lama yang sudah dipakai. |
| A-07 | **High** | Belum ada route/controller API v1, `routes/api.php`, Sanctum, API Resource, ForceJsonResponse, `apiRequest`, atau koleksi Postman; `bootstrap/app.php:10-15` hanya memuat web/console. | Persyaratan API, status/otorisasi API, dan klien browser belum dapat dipenuhi atau diaudit. Implementasi sebagai batch terpisah setelah fondasi upload dan keputusan RBAC/storage. |
| A-08 | **High** | Ketergantungan peran memakai enum/kolom `users.role` dengan nilai `seeker`, `recruiter`, `admin` (`UserRole.php`, migration `2026_11_26_000001_add_role_to_users_table.php:13`); tidak ada Spatie. Spesifikasi menyebut `job_seeker` dan Spatie Permission. | Kode sekarang berfungsi dan tesnya bergantung pada enum, tetapi tidak memenuhi Modul 5/kontrak role yang disepakati. Jangan migrasi sebelum keputusan pengguna; rencana menyediakan dua jalur. |
| A-09 | **High** | `portfolio_url` divalidasi sebagai `url` tanpa whitelist skema di `SeekerProfileController.php:32` dan `SeekerApplicationController.php:88`; nilai lamaran ditampilkan sebagai `href` langsung di `seeker/applications/show.blade.php:155-156` dan `admin/applications/show.blade.php:46-48`. | Batas skema tidak memenuhi syarat `http/https`; tautan berbasis input harus divalidasi/ditampilkan aman. Terapkan validasi URL `http,https` di semua pintu masuk, termasuk data lama/seed, dan uji skema yang ditolak. |
| A-10 | **Medium** | Tidak ada middleware global `EnsureUserIsActive`; middleware `EnsureUserRole.php:17-24` hanya berjalan pada route grup role. `/profile`, password, dan route `auth` lain hanya memakai `auth` (`routes/web.php:44-48`, `routes/auth.php`). | Akun yang dinonaktifkan setelah login masih dapat membuka sebagian route berbasis `auth` tanpa middleware role. Tambahkan pemeriksaan aktif global untuk area terautentikasi dan uji logout/penolakan setelah akun dinonaktifkan. |
| A-11 | **Medium** | `seeker/jobs/show.blade.php:41` memiliki `href="#"` pada nama perusahaan. Route profil perusahaan publik belum ada. | Tautan tidak melakukan navigasi dan melanggar aturan tombol/link aktif. Ganti setelah route profil perusahaan tersedia atau tampilkan sebagai teks. |
| A-12 | **Medium** | Layout seeker selalu memakai sidebar fixed `w-64` dan konten `pl-64` (`layouts/seeker.blade.php:5,58`), tanpa breakpoint untuk menyembunyikan/mengubah sidebar atau bottom-nav mobile. | Pada viewport 375 px ruang konten tersisa sekitar 119 px sebelum gutter; layar dashboard tidak layak di mobile. Perbaiki responsif dan validasi 375/768/1280 px. |
| A-13 | **Medium** | Dashboard seeker memuat Material Symbols dari Google Fonts CDN (`layouts/seeker.blade.php:117`) walaupun bundel Vite sudah mengimpor font lokal (`resources/js/app.js:7`). | Ada ketergantungan eksternal yang tidak diperlukan; hapus CDN dan gunakan hasil Vite. |
| A-14 | **Medium** | Seeder membuat CV contoh di path `private/demo/cv-XX.pdf` (`DatabaseSeeder.php` sekitar pembuatan aplikasi), tetapi tidak membuat berkas fisiknya. | Unduhan CV demo menghasilkan 404 sehingga demo alur recruiter tidak lengkap. Sediakan fixture berkas non-sensitif untuk lingkungan demo/test atau sembunyikan aksi unduh bila file tidak ada dengan status yang jelas. |
| A-15 | **Medium** | Tidak ditemukan `.github/workflows/ci.yml`, folder `docs/`, koleksi Postman, atau rute publik lowongan/perusahaan; daftar publik hanya `/` sementara pencarian seeker berada dalam grup `role:seeker` (`routes/web.php:119-138`). `HomeController` hanya mengembalikan landing placeholder (`HomeController.php`, `resources/views/home.blade.php`). | Pengguna belum dapat mencari lowongan tanpa login; landing, perusahaan, tentang kami, dan alur publik belum tersedia. Belum ada CI untuk menjamin tes/build di GitHub. |
| A-16 | **Medium** | Migration domain telah mengikuti relasi dan unique key utama. Namun model/enum role menggunakan `seeker` bukan `job_seeker`; status foreign/status berupa string. Konfigurasi portable dan pencarian `LOWER(...) LIKE ?` memakai binding, tetapi sebagian pencarian menggunakan `LIKE` tanpa `LOWER` (contoh `SeekerApplicationController.php`), sehingga perilaku case-insensitive berbeda di PostgreSQL. | Tidak ada bukti SQL injection pada query yang diperiksa; namun konsistensi pencarian MySQL/PostgreSQL perlu disamakan dan migration dites pada kedua engine. |
| A-17 | **Low** | Satu font ikon `material-symbols-outlined` dalam build berukuran 4,025,760 byte; import seluruh font ada di `resources/js/app.js:7`. | Memperlambat unduhan awal terutama mobile. Evaluasi subset glyph/ikon lokal yang benar-benar dipakai tanpa mengandalkan CDN. |
| A-18 | **Low** | `public/build` baseline menghasilkan CSS 89.64 KB (gzip 15.17 KB), JS 54.32 KB (gzip 19.13 KB), font Plus Jakarta Sans Latin sekitar 16 KB per file WOFF; konfigurasi Tailwind memuat `design/tailwind.tokens.cjs`. | Aset aplikasi selain font ikon relatif kecil. Tetap ukur setelah SPA/Vue ditambahkan. |
| A-19 | **Low** | Tujuh berkas dalam `modul/` tidak dapat dibaca sebagai PDF oleh `pdftotext`: seluruhnya exit code 1, 0 karakter diekstrak, dan byte awal menunjukkan `CLASS OBJECT CON...`, bukan header `%PDF`. | Isi modul teknis tidak dapat diverifikasi. Kesesuaian modul di bawah hanya bisa dinilai dari checklist `CLAUDE.md`; ganti/unggah berkas PDF valid sebelum audit modul dianggap tuntas. |
| A-20 | **Low** | `.gitignore:6-10` mengabaikan sebagian log/cache/storage framework, tetapi tidak mengabaikan `storage/app/`. | Belum ada berkas `storage/app` terlacak, tetapi upload lokal berpotensi masuk commit berikutnya. Tambahkan ignore khusus storage hasil runtime sambil mempertahankan placeholder yang memang dibutuhkan. |
| A-21 | **Low** | Production belum pernah diuji. `config/logging.php:21` default ke stack/single file; `.env.example:19` memakai `LOG_CHANNEL=stack`, bukan stderr. `config/app.php:42` default debug false, namun `APP_DEBUG=true` adalah nilai contoh lokal `.env.example:4`. | Tidak ada bukti deployment saat ini. Vercel harus disetel eksplisit `APP_DEBUG=false`, `LOG_CHANNEL=stderr`; uji koneksi Supabase, pooler, upload, sesi, dan runtime sebelum menyebut siap produksi. |

## Route, autentikasi, otorisasi, dan cakupan tes

Perintah `php artisan route:list --except-vendor` menghasilkan 80 route web. Semua route grup admin/recruiter/seeker mempunyai controller/action; `/dashboard` adalah closure redirect dan route fallback Breeze. Blade tersedia bagi halaman yang ada. Belum ada rute API, sehingga endpoint API belum memiliki controller, Resource, policy, atau tes.

| Grup | Pengamanan yang terlihat | Cakupan tes/temuan |
|---|---|---|
| `/`, `/dashboard`, `/profile` | Root publik; dashboard/profile memakai `auth`; login melakukan rate limiting melalui `LoginRequest`. | Foundation/Auth/Profile tests ada. Tidak ada uji throttle lintas request pada cache Vercel atau global inactive user. |
| `/admin/*` | `auth` + `role:admin`; beberapa perubahan user memakai `UserPolicy`; unduhan NIB/CV hanya pada controller admin. | `AdminTest` menguji role, kategori, verifikasi, unduhan, dan data dashboard. Operasi admin lain terutama mengandalkan middleware grup, bukan `can:` per aksi. |
| `/recruiter/*` | `auth` + `role:recruiter`; job/company/application controller menggunakan Gate dan membatasi company ownership. | `RecruiterTest` mencakup CRUD lowongan, verifikasi publish, dan alur pelamar. Tes negatif recruiter A vs B belum menyeluruh untuk seluruh route/berkas. |
| `/seeker/*` | `auth` + `role:seeker`; daftar lamaran dibatasi relasi user, detail memakai `ApplicationPolicy`. | `SeekerApplicationTest` mencakup detail milik sendiri dan berkas. Tidak ada Gate apply-job; guard detail lowongan rusak; tes tipe/ukuran upload, deadline, status closed/draft, dan duplikasi race belum memadai. |
| Auth Breeze | Route guest/auth; form memakai CSRF; LoginRequest punya 5 percobaan per key. | Breeze auth tests ada, tetapi tidak mencakup akun nonaktif yang sudah punya sesi. |

Tidak ditemukan `ApiTest`, `FilterTest`, `XssTest`, atau suite `IdorTest` bernama demikian. Ada pengujian parsial untuk sebagian perilaku serupa; 49 tes baseline bukan bukti semua 80 route dan seluruh kombinasi izin sudah diuji.

### Data, mass assignment, dan validasi

- Tabel inti sesuai ERD secara umum: `users`, `job_categories`, `companies`, `applicant_profiles`, `job_listings`, `applications`, `application_status_histories`, `saved_jobs`, `activity_logs`. Queue Laravel menggunakan `jobs`, lowongan menggunakan `job_listings`.
- FK dan cascade/null-on-delete serta UNIQUE lamaran dan saved jobs tersedia. Index status/deadline/company/category tersedia; beberapa index tambahan dapat dipertimbangkan setelah ukur query. Tidak ada tabel Spatie atau notifikasi.
- Role, status, ownership, dan verified status diisi/dikelola controller, bukan field fillable publik. Company website sudah memakai `url:http,https`; URL portofolio belum.
- `SaveJobListingRequest` memakai enum, validasi tanggal/gaji, pesan Indonesia, dan pengecekan perusahaan terverifikasi ketika status diaktifkan. Form Request belum seragam untuk semua resource; banyak validasi berada langsung di controller dan tidak semua pesan/atribut dilokalkan.
- Upload memakai validasi Laravel `mimes`/`image` dan `store()` menghasilkan nama acak, tetapi belum ada service sentral, validasi MIME terpusat, disk configurable di pemanggil, konsistensi limit, atau tes kegagalan storage.

### UI, data, dan performa

- Screenshot Stitch memperlihatkan landing kaya konten, pencarian publik dan sheet mobile, sementara aplikasi saat ini menampilkan hero/CTA sederhana; daftar lowongan hanya ada di workspace seeker yang memerlukan login.
- Dashboard saat ini menghitung angka dari query database. Acuan Stitch memuat perusahaan nyata/angka klaim/fitur yang dinyatakan harus dihapus atau diganti data nyata; jangan menyalin klaim seperti 98%, ISO, Kominfo, atau angka rekaan saat mengimplementasikan layar.
- Route publik daftar/detail perusahaan, `/lowongan` Fetch SPA, modal lamaran, halaman tentang, Inertia workspace, serta error page ramah belum ada.
- UI panel admin/recruiter memiliki navigasi mobile; seeker layout tetap lebar fixed. Audit ini belum menjalankan browser pada ukuran 375/768/1280 px.
- Query eager loading dan indeks dasar sudah ada; belum ada profil performa pada data produksi. Build Vite lulus, namun font ikon 4 MB adalah bottleneck aset paling jelas. Chart.js belum terpasang; statistik saat ini berasal dari query, tanpa implementasi grafik sesuai spesifikasi.

## Kesesuaian Modul 1–7

Penilaian berdasarkan checklist dalam `CLAUDE.md`, karena berkas PDF modul tidak dapat dibaca (A-19).

| Modul | Status | Bukti |
|---|---|---|
| 1 — Laravel MVC/Blade | **Sebagian besar ada** | Layout dan `@include`, komponen `x-avatar`, `x-badge`, `x-status-badge`, `x-stat-card`, `x-job-card`, route named/group, middleware alias, Vite. UI publik Stitch belum dibuat. |
| 2 — Database/Eloquent | **Sebagian besar ada** | Migration, enum/cast, `$fillable`, factory/state, seeder, relasi/scope, `toggle`, eager load/withCount, guard lazy loading. Nilai role berbeda dari spesifikasi; fixture CV tidak ada secara fisik. |
| 3 — CRUD/validasi | **Sebagian** | CRUD admin/recruiter berjalan dan beberapa Form Request berpesan Indonesia. Belum semua entitas memakai Store/Update Form Request; beberapa validasi langsung controller dan batas cover letter tidak cocok dengan skema. |
| 4 — REST API/konsumsi API | **Belum** | Tidak ada route API, Sanctum, ForceJsonResponse, API Resource, klien terpusat atau koleksi Postman. |
| 5 — Autentikasi/RBAC | **Sebagian** | Breeze/session/hash, role enum + middleware, dashboard tiga role dan tes sebagian RBAC. Spatie/permission alias tidak ada; global inactive middleware belum ada; nilai role tidak sama dengan `job_seeker`. |
| 6 — Keamanan/otorisasi | **Sebagian** | CSRF, escaping Blade, binding SQL, ownership Gate, file controller download, validasi upload dasar, dan login rate limiter ada. CV profil public, apply gate tidak ada, URL scheme kurang ketat, limit upload salah, storage tidak production-safe, throttle Vercel tidak persisten. |
| 7 — SPA/CI/CD/deploy | **Sebagian kecil** | `api/index.php`, `vercel.json`, force HTTPS dan konfigurasi PostgreSQL ada. Belum ada API, Fetch SPA, Inertia/Vue, CI workflow; deploy Supabase/Vercel belum diverifikasi. |

## Konfigurasi production yang terverifikasi dan belum terverifikasi

- **Ada:** Vercel runtime `vercel-php@0.8.0`, region `sin1`, rewrite ke `api/index.php`, force HTTPS di production, pilihan PostgreSQL, `DB_SSLMODE`, opsi emulated prepares.
- **Perlu diubah:** `CACHE_STORE=array` di `vercel.json`; default `LOG_CHANNEL` stack/single file; disk S3 tanpa adapter; `.env.example` belum mendokumentasikan `DB_SSLMODE` dan konfigurasi endpoint/credential storage; `.gitignore` belum menutup `storage/app`.
- **Belum dapat diuji:** deployment Vercel, akses Supabase asli, Session/Transaction pooler, TLS, disk Supabase Storage, payload Vercel, logging runtime, cookie/session lintas invocation. Tidak ada link deploy yang diverifikasi.

## Batas audit

Tidak ada kode aplikasi yang diubah pada Tahap 1. Folder desain/screenshots dapat diperiksa; modul PDF tidak terbaca. Manual browser, matrix izin untuk tiap route satu per satu, pengujian MySQL/PostgreSQL, integrasi Jooble, dan deployment akan masuk tahap validasi setelah rencana disetujui dan keputusan pengguna diterima.
