# Rencana Perbaikan PloyeeHub

Status: Batch A–E diimplementasikan dan lolos quality gates lokal; verifikasi database/hosting production masih tertunda.
Branch kerja Batch E: `feat/batch-e-release-readiness`.

## Prinsip pelaksanaan

1. Pertahankan Laravel dan fitur yang sudah berjalan. Perubahan skema selalu melalui migration baru; jangan mengedit migration lama yang mungkin sudah dijalankan.
2. Selesaikan dan validasi satu batch sebelum memulai batch berikutnya. Setiap batch menjalankan `php artisan test` dan `npm run build`; jika merah, hentikan perpindahan batch.
3. Jangan melakukan deploy/push atau mengisi secret di repository. Semua environment variable hanya didokumentasikan dengan nilai kosong di `.env.example`.
4. Buat tes regresi yang menegaskan perilaku existing dan tes fitur baru sebelum mengklaim selesai.
5. Catat hal yang memerlukan akses eksternal (MySQL/PostgreSQL/Supabase/Vercel/Jooble) sebagai belum diverifikasi sampai benar-benar dijalankan.

## Keputusan pengguna yang telah dikonfirmasi

| Topik | Keputusan | Risiko/konsekuensi |
|---|---|---|---|
| RBAC Modul 5 | Tambahkan Spatie Permission sebagai lapisan RBAC di atas enum/kolom `role` yang dipertahankan, dengan sinkronisasi teruji. `seeker` dipetakan ke role Spatie `job_seeker`. | Sinkronkan registrasi, perubahan role admin, factory, dan seeder; roles/permissions dibuat lewat seeder dan tabel Spatie ditambah melalui migration baru. |
| File production | Supabase Storage melalui adapter S3-compatible. | Gunakan disk/bucket privat terpisah dari disk/bucket publik; credential hanya melalui environment. Pengguna mengatur bucket, endpoint, access key, secret, dan URL publik di dashboard/env tanpa mengirim secret melalui chat. |
| Jooble | Integrasi direncanakan kemudian sebagai bagian/tab terpisah dari lowongan PloyeeHub. API key hanya dibaca dari `.env` `JOOBLE_API_KEY`; jangan meminta key dalam chat. | Bukan bagian Batch A–E saat ini. Integrasi perlu client/service terisolasi, timeout, cache, source label, error handling, dan pengujian; hasil eksternal tidak dicampur ke statistik database. |

## Bukti penyelesaian Batch A

- Upload/download controller memakai `FileStorageService`, disk privat/publik dipilih dari environment, MIME konten dan batas ukuran diperiksa, berkas memakai nama UUID, serta CV/NIB tetap dilayani melalui route terotorisasi.
- Migration Spatie dan backfill role existing ditambahkan sebagai migration baru; enum `seeker` dipetakan ke role `job_seeker`. Middleware akun nonaktif dan Gate lamaran diterapkan.
- `storage:migrate-legacy-files` terdaftar, mendukung `--dry-run`, memeriksa checksum SHA-256 saat pemindahan dan menolak sumber yang hilang. Backup storage/database tetap diperlukan sebelum migrasi production; rollback otomatis tidak disediakan.
- `php artisan test`: 64 tes lulus, 367 assertions. `npm run build`: sukses. Fresh migration SQLite + seed, lalu seed ulang: sukses.
- Laravel Pint `--test` pada berkas PHP Batch A: lulus. Pemeriksaan Pint seluruh repo masih menemukan format lama pada berkas di luar batch.
- Belum diuji: MySQL/MariaDB, PostgreSQL/Supabase sebenarnya, bucket/credential S3, Vercel, dan perpindahan data production. Font Material Symbols masih sekitar 4 MB; Batch E mengevaluasi risikonya tetapi subset ditunda karena ikon kategori dinamis.

## Bukti penyelesaian Batch B

- Sanctum 4.5.0 ditambahkan; API v1 menyediakan 13 route untuk login/logout/me, kategori, pencarian/detail lowongan, CRUD lowongan, perusahaan terverifikasi, lamar, dan simpan.
- Bearer token dan login first-party stateful tersedia; API memakai `ForceJsonResponse`, Form Request, API Resource, whitelist filter/sort, policy/Gate, serta respons pagination `data/links/meta`.
- Koleksi Postman v2.1 berisi placeholder environment saja dan lolos parsing JSON; tidak ada token/credential nyata.
- `ApiTest`: 9 tes / 76 assertions lulus, termasuk status/auth, token, filter/pagination, apply/duplikat, simpan, perusahaan terverifikasi, dan detail draft yang dibatasi owner/admin.
- Suite penuh: 73 tes / 443 assertions lulus. `npm run build` sukses. Laravel Pint `--test` pada berkas PHP Batch B lulus; `git diff --check` bersih.
- Migration token berjalan dalam lingkungan tes SQLite. Uji MySQL/MariaDB, PostgreSQL/Supabase, browser stateful di production, dan Vercel belum dilakukan. Klien JS `apiRequest()` akan dibuat pada Batch C bersama SPA Fetch.

## Urutan batch dan pekerjaan

### Batch A — Critical: storage aman, otorisasi, dan runtime production

**Tujuan:** hilangkan jalur upload yang gagal di Vercel, tutup akses bisnis yang keliru, dan siapkan konfigurasi production aman sebelum API atau halaman baru.

**Perubahan yang direncanakan**

- `composer.json`/`composer.lock`: tambahkan adapter S3 Flysystem dan Spatie Permission sesuai keputusan pengguna.
- `config/filesystems.php`, `.env.example`: definisikan disk privat dan publik terpisah dari `FILESYSTEM_PRIVATE_DISK` dan `FILESYSTEM_PUBLIC_DISK`; dokumentasikan endpoint/region/bucket/credential tanpa nilai secret. Pastikan bucket privat tidak menghasilkan URL publik.
- Tambahkan `app/Services/FileStorageService.php` untuk simpan, hapus, cek ada, dan unduh melalui disk yang sesuai. Simpan dengan nama UUID; gunakan validasi tipe konten/file yang sesuai aturan Laravel dan tangani kegagalan storage secara eksplisit.
- Refactor controller upload/unduh dan tampilan terkait: `SeekerProfileController`, `SeekerApplicationController`, `RecruiterCompanyController`, `RecruiterApplicantController`, `AdminCompanyController`, `AdminApplicationController`, serta URL logo/foto pada view. Logo/foto publik, CV/NIB/dokumen privat. Unduhan privat tetap lewat controller dengan otorisasi pemilik/admin/recruiter sesuai policy.
- Upload baru tidak boleh menghapus file lama sebelum file pengganti berhasil disimpan dan record berhasil diperbarui. Berkas orphan dibersihkan bila alur gagal.
- Samakan limit server dan teks UI dengan spesifikasi: CV/dokumen <=2 MB, foto/logo <=1 MB. Batasi cover letter <=500 karakter, cocokkan Form Request/controller dengan migration yang ada.
- Tambahkan/benahi Gate apply-job: hanya seeker aktif, listing aktif, deadline belum lewat, dan belum pernah melamar. Perbaiki kondisi status di `SeekerJobController`; lindungi daftar/detail, saved-job, form dan POST apply dari listing draft/closed/expired. Tangani constraint unik untuk request paralel.
- Terapkan pemeriksaan akun aktif secara konsisten pada route terautentikasi, termasuk route profil/password, tanpa mengunci proses logout yang diperlukan.
- Tegakkan skema `http/https` untuk URL portofolio pada semua endpoint dan aman untuk tautan lama ketika dirender.
- `vercel.json`, `config/cache.php`, `config/session.php`, `config/logging.php`, `.env.example`: gunakan cache persisten agar limiter berlaku lintas invocation; database session tersedia dari migration users yang ada, atau pilih layanan persisten yang dikonfigurasi. Untuk Vercel dokumentasikan `APP_DEBUG=false`, `LOG_CHANNEL=stderr`, pooler, `DB_SSLMODE`, dan `DB_EMULATE_PREPARES` bila diperlukan. Jangan menganggap deployment berhasil sebelum diuji.
- `.gitignore`: abaikan artefak runtime `storage/app` secara spesifik dan verifikasi tidak ada data/secret terlacak.
- Jangan menambah migration DB untuk perubahan yang hanya menyangkut disk, validasi atau runtime. Tambahkan migration Spatie dan backfill idempotent sebagai migration baru; pertahankan kolom enum `role`.

**Tes yang ditambahkan/diubah**

- Uji upload logo/foto/CV/dokumen/NIB dengan `Storage::fake()` untuk disk privat dan publik; MIME/format/ukuran tepat batas dan di atas batas; nama berkas acak; kegagalan simpan tidak memberi respons sukses dan tidak menghapus file lama.
- IDOR unduhan: seeker lain tidak bisa mengakses CV; recruiter A tidak bisa mengakses CV/dokumen/NIB milik perusahaan B; admin boleh mengunduh sesuai kebijakan; URL langsung file privat tidak tersedia.
- Apply: draft/closed/expired ditolak; active belum lewat deadline diterima; akun nonaktif ditolak; duplikat/parallel unique ditangani; cover letter 500 diterima dan 501 ditolak.
- URL website/portfolio hanya http/https; inactive user yang masih memiliki sesi ditolak dari route terproteksi dan dapat logout.
- Uji rate limit melalui beberapa request terpisah dengan cache store yang production-like.

**Risiko regresi dan mitigasi**

- Path lama berada pada disk/lokasi berbeda dan data lokal mungkin perlu dipindahkan. Command migrasi dapat diulang dan memverifikasi checksum SHA-256; backup database/storage dan prosedur rollback operasional tetap harus disiapkan sebelum migrasi production.
- Tes sebelumnya memakai `Storage::fake('local'/'public')`; ubah fixture agar memakai disk konfigurasi yang sama dan tetap mempertahankan tes kontrak unduhan.
- Perubahan sesi/cache memengaruhi login, password reset, flash message, dan Vercel serverless. Verifikasi request berurutan dan database schema.
- Keputusan Spatie dapat mengubah middleware/seed; implementasi RBAC menunggu pilihan.

### Batch B — API v1 dan koleksi Postman

**Gerbang:** Batch A hijau; keputusan RBAC/file storage sudah diterima.

**Perubahan yang direncanakan**

- Tambah `routes/api.php` dan daftarkan di `bootstrap/app.php`; semua route bernama `v1.*` dengan prefix `/api/v1`.
- Tambah Sanctum + migration token baru yang diperlukan; konfigurasi autentikasi stateful untuk frontend first-party dan Bearer untuk Postman. Jangan simpan token di `localStorage`.
- Buat middleware `ForceJsonResponse`, API controllers, Form Requests, dan API Resources. Patuhi status response 200/201/204/401/403/404/409/422 dan bentuk pagination `data/links/meta`; klien terpusat `apiRequest()` dibuat pada Batch C.
- Terapkan policy/Gate server-side pada create/update/delete/apply/save/download; throttle login API; binding query dan whitelist sort/filter. API publik hanya menampilkan active + belum deadline dan perusahaan verified.
- Tambah `docs/postman/PloyeeHub-API-v1.postman_collection.json` tanpa credential atau token nyata.
- API lamaran menggunakan service storage batch A dan memetakan duplicate ke 409.
- Integrasi Jooble tidak termasuk batch ini; sesuai keputusan pengguna, rencanakan sebagai tab terpisah pada fase lanjutan dengan client/service terisolasi, timeout, cache, source label, error handling, dan filter hasil eksternal.

**Tes**

- `ApiTest`: login/token, me/logout, validasi/filter/pagination, status role, listing owner vs non-owner, verified company, apply status/duplikat/file, saved-job toggle, resource serialization.
- Uji 401 tanpa auth, 403 role/policy, 404 objek tak ada, 409 duplicate, 422 invalid payload, 201 create, 204 delete sesuai endpoint.
- Uji CSRF/stateful flow browser tanpa token localStorage; tes Bearer terpisah.

**Risiko:** middleware web/API dan Sanctum stateful dapat berbeda perilaku di Vercel; route API perlu tetap mematuhi middleware CSRF pada stateful request. Migration token dan key cookie harus diuji di Postman/browser.

### Batch C — Halaman publik, Fetch SPA, dan error page

**Gerbang:** API v1 dan batch A hijau.

**Perubahan yang dilaksanakan**

- Landing database-driven mengganti placeholder; aset logo memakai SVG lokal. Ditambahkan `/lowongan`, detail lowongan, modal lamar multipart, direktori/profil perusahaan terverifikasi, Tentang Kami, dan halaman error 403/404/419/500.
- Pencarian memakai service bersama API/web, dengan fallback hasil server, filter, pagination, simpan lowongan, `history.pushState`/`popstate`, dan helper `apiRequest()`. Hasil Fetch dirender dengan helper escape, sedangkan pesan status memakai `textContent`.
- Route lama `/seeker/jobs` tetap tersedia; tautan formulir lamaran lama tetap berfungsi.
- Menambahkan tes visibilitas halaman publik, modal/apply, XSS server-rendered, serta kombinasi filter, sort, paginasi, dan batas publikasi. Root-page test sekarang menjalankan migration melalui `RefreshDatabase`.
- **Bukti validasi:** `php artisan test`: 80 tes lulus, 497 assertions; targeted `PublicPagesTest|FilterTest|ApiTest`: 16 tes lulus, 130 assertions; `npm run build`: sukses; Laravel Pint `--test` pada berkas PHP Batch C: lulus; `git diff --check`: bersih.
- Browser lokal memverifikasi pencarian Fetch dan update URL, filter tipe (hasil kosong untuk kontrak dan satu hasil untuk kata kunci Backend), Back/history memulihkan kontrol, pembukaan filter mobile, detail lowongan, toggle simpan, serta pengiriman lamaran multipart dengan CV uji. Pengiriman menghasilkan pesan sukses dan lamaran hanya berada di database preview lokal.
- Browser menerima viewport 375/768/1280 px, tetapi lebar layout dokumen terukur 540/1129/1897 px karena skala harness; verifikasi visual responsif pada lebar CSS persis tersebut belum dapat dipastikan.
- Build Material Symbols masih menghasilkan font sekitar 4 MB; optimasi bundle tetap dijadwalkan pada Batch E. MySQL/PostgreSQL, Supabase Storage, Vercel, dan deploy production belum diuji.

**Tes**

- Lengkap dan lulus: `PublicPagesTest`, `FilterTest`, `ApiTest`, seluruh suite, serta flow browser pencarian/simpan/lamar multipart.
- Validasi error API dan kontrak HTTP utama berada pada tes API Batch B; fallback server-side tercakup melalui render awal route `/lowongan`.
- Uji viewport presisi 375/768/1280 px dan tes tampilan menyeluruh tetap menjadi validasi manual lanjutan.

**Risiko:** perubahan route public bisa berbenturan dengan slug/numeric binding atau route lama; tetapkan route order eksplisit dan tes route binding. Data seed harus tetap fiktif.

### Batch D — Workspace seeker Inertia/Vue dan responsivitas

**Gerbang:** Batch C hijau; terpenuhi sebelum implementasi.

**Perubahan yang dilaksanakan**

- Menambahkan Laravel Inertia 3, Vue 3, adapter Vue, plugin Vite, dan entrypoint terpisah untuk layout Blade publik serta workspace Inertia.
- Membuat middleware `HandleInertiaRequests`, root view `resources/views/inertia.blade.php`, dan halaman Vue untuk dashboard, Lamaran Saya, Tersimpan, dan Profil.
- Middleware Inertia diterapkan hanya pada route `/app/*`; route publik dan panel Blade lainnya tetap memakai layout sebelumnya. Login Job Seeker diarahkan ke `/app`; route Blade `/seeker/*` lama tetap tersedia.
- Data dashboard, aplikasi, riwayat status, simpanan, dan kelengkapan profil berasal dari query database. Props hanya mengirim status keberadaan CV, tidak pernah path privatnya.
- Halaman Lamaran Saya menampilkan tracker empat tahap dari `application_status_histories`. Navigasi memakai Inertia `<Link>`; toggle simpan memakai API yang sudah ada.
- Update profil multipart menggunakan POST dengan `_method=put` agar upload CV/foto diproses dengan benar oleh PHP. Redirect update profil tetap kembali ke workspace saat masuk dari Inertia.
- Feature tests mencakup pembatasan role, data/statistik per pemilik, privasi lamaran, simpan/hapus simpanan, properti profil, dan redirect dashboard. Vitest menjalankan test escaping HTML.
- Browser lokal memverifikasi login dan dashboard seeker, tracker, edit profil beserta upload CV, toggle simpan/hapus simpanan. Uji viewport 375/768/1280 mendeteksi navigasi mobile dan sidebar desktop tanpa horizontal overflow pada pengukuran browser; lebar CSS persis terpengaruh skala harness.
- **Bukti validasi final:** `php artisan test`: 85 tes lulus, 561 assertions; `npm test`: 1 test lulus; `npm run build`: sukses; Laravel Pint `--test` pada berkas PHP Batch D: lulus; `git diff --check`: lulus.
- Catatan aset: Material Symbols masih sekitar 4 MB dan optimasinya tetap di Batch E. MySQL/PostgreSQL, Supabase, serta Vercel belum diuji.

**Risiko dan mitigasi**

- Breeze Blade dan Inertia berbagi session/CSRF/Vite. Isolasi middleware dan root view diuji lewat suite penuh, termasuk tes publik/Blade existing.
- Form multipart langsung menggunakan PUT tidak terbaca penuh oleh PHP; alur memakai method spoofing pada POST dan telah diverifikasi dengan tes/browser upload nyata.

### Batch E — CI/CD, performa, dokumentasi, dan kesiapan rilis

**Gerbang:** fitur A–D selesai dan semua tes hijau.

**Perubahan yang dilaksanakan**

- Menambahkan `.github/workflows/ci.yml` untuk pull request/push ke `main` dan pemicu manual. Job memakai PHP 8.4 + SQLite, Node 24, Composer validation/install, `npm ci`, `npm test`, `npm run build`, dan `php artisan test`.
- Memperluas `README.md` dengan fitur, versi terpasang, setup Windows, environment lokal/production, akun demo tanpa password tertulis, API/Postman, storage privat/publik, prosedur Supabase/Vercel, dan batas verifikasi. Tidak ada URL hosting palsu.
- Menambahkan `AWS_URL` kosong pada `.env.example`; variabel secret tetap tidak berisi nilai. Production override (`APP_DEBUG=false`, `LOG_CHANNEL=stderr`, cache/session database, dan secure cookie) dijelaskan di README dan `vercel.json`.
- Menghapus password contoh hard-coded dari `UserFactory` dan tes autentikasi/API/registrasi/profil; tes kini membuat password acak saat runtime.
- Audit repository memastikan `.env`, `vendor`, `node_modules`, dan berkas runtime `storage/app` tidak dilacak; placeholder `.gitignore` storage tetap terlacak. `vercel.json` menetapkan `APP_DEBUG=false` dan `LOG_CHANNEL=stderr`.
- Tidak ada perubahan skema pada Batch E. Migration MySQL/PostgreSQL tidak dapat dijalankan tanpa koneksi database terpisah; pencarian migration tidak menemukan SQL mentah/DDL khusus engine.
- `route:list --except-vendor` saat ini memuat 105 route aplikasi, termasuk 13 route API v1.
- **Optimasi font ikon belum dilakukan:** Material Symbols Outlined tetap 4,025,760 byte (~3.84 MiB). Input ikon kategori Admin menerima nama ikon dinamis; subset hanya untuk ikon saat ini berpotensi menghilangkan glyph valid yang sudah disimpan. Perlu keputusan katalog ikon/migrasi sebelum subset aman.
- **Bukti validasi lokal:** `php artisan test`: 85 tes / 561 assertions lulus; `npm test`: 1 tes lulus; `npm run build`: sukses; `composer validate --strict --no-check-publish`: valid; workflow YAML berhasil diparse dan trigger/job diperiksa; Laravel Pint `--test` pada PHP yang diubah: lulus; `git diff --check`: lulus.
- GitHub Actions belum dieksekusi di GitHub; Supabase, MySQL/PostgreSQL, Vercel, dan upload production belum diverifikasi. PDF di `modul/` masih tidak dapat dibaca sebagai PDF.

**Risiko dan mitigasi**

- Workflow bergantung pada runner GitHub, ekstensi PHP 8.4, dan ketersediaan layanan; validasi lokal tidak membuktikan workflow cloud berhasil. Tinjau hasil run GitHub setelah branch diajukan sebagai PR.
- Tanpa akses DB/hosting, kesiapan deploy belum dapat dinyatakan. Ikuti langkah deploy di README dan hentikan rilis bila migrasi, session, storage privat, atau akses role gagal.

## Rencana migration data

- Migration lama tidak diubah; batch berikutnya tidak menambahkan perubahan skema.
- Storage disk/env dan validasi saja tidak memerlukan perubahan skema.
- Tabel cache/session tersedia dari migration Laravel; production memilih driver database.
- Sanctum personal access token ditambahkan melalui migration baru `2026_12_01_112649_create_personal_access_tokens_table.php`.
- Spatie permission tables dan backfill role existing ditambahkan melalui migration baru `2026_12_01_101408_create_permission_tables.php` dan `2026_12_01_101409_backfill_spatie_roles_for_existing_users.php`; enum `seeker` dipetakan ke role Spatie `job_seeker`.
- Tidak ada migration untuk Jooble karena fitur tersebut ditunda; gunakan cache yang sudah ada bila kebutuhan integrasi muncul.
- Migration/seeding berjalan pada SQLite. Uji up/down pada MySQL/MariaDB dan PostgreSQL belum dilakukan karena koneksi engine tersebut tidak tersedia.

## Risiko lintas batch dan quality gates

| Risiko | Kontrol |
|---|---|
| Memutus behavior dari 49 tes baseline | Jalankan suite penuh setelah tiap batch; tambahkan tes sebelum mengganti kontrak route/storage. |
| File lama tertinggal saat migrasi dari local/public ke S3 | Buat migrator idempotent, dry-run, checksum, jumlah objek, dan prosedur rollback; tidak menjalankan migrasi production tanpa persetujuan. |
| Dual role enum + Spatie berbeda | Satu service transaksi untuk assign role dan tes sinkronisasi; tidak membolehkan input publik mengatur role. |
| Berkas privat bocor sebagai URL publik | Bucket privat, controller authorization, `Content-Disposition: attachment`, tes non-owner, dan audit template/asset URL. |
| PostgreSQL pooler atau SQL tidak portabel | Bind parameter, sort whitelist, tes kedua database, DB_SSLMODE/prepare settings; jangan pakai SQL khusus MySQL. |
| Aset terlalu besar dan tampilan mobile buruk | Ukur output Vite dan tes browser viewport 375/768/1280 px. |
| Dependensi Jooble/credential belum ada | Jangan meminta secret via chat; integrasi optional dan nonaktif sampai environment disetel pengguna. |

## Gerbang pelaksanaan

Keputusan Spatie, Supabase Storage, dan Jooble terpisah telah dikonfirmasi dan diterapkan sesuai cakupan. Batch A–E telah diimplementasikan; verifikasi eksternal untuk MySQL/PostgreSQL/Supabase/Vercel dan integrasi Jooble tetap pekerjaan lanjutan. Integrasi Jooble sebagai tab terpisah bukan bagian batch aktif.
