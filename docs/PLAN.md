# Rencana Perbaikan PloyeeHub

Status: Batch A–D selesai dan tervalidasi lokal; Batch E masih direncanakan.
Branch kerja Batch D: `feat/batch-d-inertia-workspace`.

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
- Belum diuji: MySQL/MariaDB, PostgreSQL/Supabase sebenarnya, bucket/credential S3, Vercel, dan perpindahan data production. Font Material Symbols di build masih sekitar 4 MB; optimasi dijadwalkan pada Batch E.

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

**Perubahan yang direncanakan**

- Tambah `.github/workflows/ci.yml`: checkout, setup PHP/Composer, `composer install`, setup Node, `npm ci`, `npm run build`, `php artisan test`; pertimbangkan job migration portability MySQL/PostgreSQL jika runner/dependensi layanan tersedia.
- Periksa eager loading, query statistik/index dengan `EXPLAIN` di database yang tersedia; optimalkan aset Material Symbols dan ukur bundle sebelum/sesudah.
- `DatabaseSeeder`: pertahankan idempotensi, pastikan data perusahaan fiktif, roles/password environment, status history; fixture file demo harus ada hanya pada testing/local bila diperlukan.
- `.env.example`: dokumentasikan semua variable tanpa nilai secret, termasuk storage S3, DB_SSLMODE/pooler, cache/session, logging, `APP_DEBUG`, dan pilihan Jooble bila disetujui.
- Perbarui `README.md`: versi yang diverifikasi, setup lokal, migration/seed, akun demo melalui environment, uji, environment Vercel/Supabase, konfigurasi Storage, workflow deploy, troubleshooting. Cantumkan URL production hanya setelah deployment benar-benar berhasil.
- Buat `docs/REPORT.md` setelah Tahap 5–6 dengan hasil aktual, perubahan, tes, temuan tersisa, langkah deployment mandiri dan keputusan yang diambil.
- Verifikasi ignore/secrets dari file terlacak (`.env`, `storage/app`, `vendor`, `node_modules`), debug production, dan tombol/tautan tanpa aksi.

**Tes**

- CI menjalankan semua Feature/Unit tests dan build Vite dari install bersih.
- Jalankan migration fresh pada SQLite/MySQL dan PostgreSQL yang tersedia; catat versi, command dan output. Jangan klaim dukungan engine yang tidak sempat diuji.
- Jalankan semua tes minimum di `CLAUDE.md`: auth, RBAC, CRUD, apply, IDOR/BOLA, API, XSS, filter/sort/pagination.
- Manual: register/login/logout/throttle/nonaktif, role-vs-route, alur seeker apply -> recruiter update -> tracker, berkas, viewport 375/768/1280, 403/404/419/500.
- Deploy Supabase/Vercel hanya bila kredensial/environment disediakan pengguna melalui dashboard mereka; laporkan hasil nyata dan masalah tersisa.

**Risiko:** dependency/workflow baru, versi runtime GitHub/Vercel, database pooler, dan akses akun tidak tersedia untuk diuji dari repository saja. Jangan mengisi URL hosting atau menyatakan production-ready tanpa bukti deployment.

## Rencana migration data

- Migration lama tidak diubah.
- Storage disk/env dan validasi saja tidak memerlukan perubahan skema.
- Cache/session database sudah memiliki tabel bawaan pada migration users; verifikasi tabel/driver yang dipakai sebelum mengubah env.
- Sanctum memerlukan tabel token melalui migration baru jika API dipilih.
- Spatie memerlukan migration tabel roles/permissions melalui migration baru; tambahkan backfill role existing yang idempotent dan petakan enum `seeker` ke role Spatie `job_seeker`.
- Tidak ada migration untuk fitur Jooble kecuali kebutuhan cache/audit secara eksplisit muncul; gunakan cache yang sudah ada bila memenuhi kebijakan.
- Uji migration up/down pada SQLite, MySQL/MariaDB, dan PostgreSQL sejauh environment tersedia. Data/file production tidak pernah dimigrasi oleh tes lokal.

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

Keputusan Spatie, Supabase Storage, dan Jooble terpisah telah dikonfirmasi. Batch A dapat dilaksanakan; Batch B–E tetap mengikuti gerbang dan validasi yang dijelaskan di atas. Integrasi Jooble sebagai tab terpisah merupakan pekerjaan lanjutan, bukan bagian batch aktif.
