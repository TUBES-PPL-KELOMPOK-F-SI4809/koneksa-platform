# Acuan Skema Database Koneksa

Sumber rancangan tunggal adalah [RANCANGAN_ERD_KONEKSA.md](RANCANGAN_ERD_KONEKSA.md) yang mencakup **33 Kelompok Fitur (FR-01-FR-33 / 66 FR)** dan **25 tabel domain** (32 tabel total di `database/migrations/`). Dokumen ini merupakan pengarah teknis dan tidak mendefinisikan ERD atau status alternatif.

## 1. Prinsip Pemeriksaan Skema & Migrasi

1. Baca bagian ERD sesuai FR, lalu periksa migrasi aktual di `database/migrations/`.
2. Rancangan ERD menyatakan target kanonis; berkas migrasi menyatakan struktur yang sudah dikodekan saat ini.
3. Selisih antara kebutuhan fitur (`FR-22`–`FR-32`) dan migrasi baseline (`FR-01`–`FR-21`) wajib diselesaikan melalui **migrasi baru yang bersifat aditif dan backward-compatible**. **Jangan pernah mengedit migrasi lama yang sudah ada.**

## 2. Konvensi Penamaan Tabel & Kolom Kanonis

- **Role Pengguna (`users.role`)**: Menggunakan nilai `'umkm'`, `'mitra'`, `'pemda'`, dan `'admin'` (Superadmin). Jangan menggunakan istilah `'partner'` atau `'government'` sebagai nilai kolom `users.role`.
- **Status Akun (`users.account_status`)**: Menggunakan `'enabled'` dan `'disabled'` (default `'enabled'`), dilengkapi `deleted_at` (*soft delete*), `must_change_password`, dan `current_session_id`.
- **Tabel Domain Baseline (Sudah Dimigrasikan di `database/migrations/`)**:
  - Profil & Referensi: `business_categories`, `cooperation_types`, `businesses`, `partner_profiles`, `partner_cooperation_types`.
  - Operasional UMKM: `products`, `product_variants`, `sales`, `sale_items`, `stock_movements`.
  - Kolaborasi & Solusi Digital: `digital_offerings`, `collaboration_proposals`.
  - Program & Verifikasi Pemda: `programs`, `program_applications`, `verification_requests`.
- **Tabel & Kolom Perluasan Proposal 13 Nov (`FR-22`–`FR-32` via Migrasi Baru)**:
  - Audit & Superadmin (`FR-31`–`FR-32`): `audit_logs` (*append-only*, mencatat `actor_id`, `actor_role`, `module`, `action`, `auditable_type`, `auditable_id`, `description`, `metadata`, `ip_address`, `created_at`).
  - Progres & Mediasi Kemitraan (`FR-25`, `FR-28`): `collaboration_updates` dan `mediation_requests`, serta kolom kesepakatan/hasil pada `collaboration_proposals` (`FR-24`, `FR-30`).
  - Publikasi Performa UMKM (`FR-22`): kolom `public_performance_config` pada `businesses`.
  - Undangan VIP & Partisipasi Mitra pada Program (`FR-14`, `FR-26`, `FR-27`): kolom `target_participant` pada `programs` serta `partner_profile_id`, `entry_type`, dan `invited_by` pada `program_applications`.
- **Tabel & Kolom Perluasan Alur Referensi & Refactor React (Migrasi Desember 2026)**:
  - `2026_12_15_231026_align_schema_with_reference_flows.php`:
    - `businesses`: menambah `slug` (unik, nullable), `city`, `production_capacity`, `founded_year`, `verified_at`.
    - `partner_profiles`: menambah `slug` (unik, nullable), `city`, `partner_kind`, `support_offered`, `published_at`, `verified_at`.
    - `cooperation_types`: menambah `slug` (unik, nullable) untuk kunci stabil dropdown/filter (`distribusi`, `reseller`, `private_label`, `pendanaan`, `pendampingan`, `lainnya`).
    - `products`: menambah detail dagang `min_order_qty`, `wholesale_price`, `net_content`, `shelf_life`, `lead_time_days`.
    - Tabel baru `business_needs`: kebutuhan kerja sama terstruktur milik UMKM (`business_id`, `cooperation_type_id`, `title`, `description`, `volume`, `region`, `budget`, `deadline`, `status` default `open`).
    - `collaboration_proposals`: menambah `business_need_id`, `region`, `volume`, `pricing_terms`, `duration_months`, `target_start`, `responded_by`, `withdrawn_at`, `current_agreement_version`, `completion_round`, `cancelled_at`, `last_activity_at`.
    - `collaboration_results`: menambah `declared_value` (unsignedBigInteger, default `0`) di samping capaian target (`achievement_status`, `achievement_percentage`).
    - Tabel baru `agreement_versions`: riwayat kesepakatan kemitraan berversi (`collaboration_proposal_id`, `version`, `summary`, `scope`, `start_date`, `end_date`, `targets`, `created_by_party`, `created_by`).
    - Tabel baru `partnership_approvals`: persetujuan dua pihak untuk kesepakatan dan penyelesaian kemitraan (`collaboration_proposal_id`, `subject`, `version`, `party`, `user_id`).
  - `2026_12_15_231027_create_notifications_table.php`: tabel `notifications` standar Laravel untuk lonceng notifikasi aplikasi.
  - `2026_12_16_000000_backfill_cooperation_type_slugs.php`: pengisian `cooperation_types.slug` untuk baris lama dan dikombinasikan dengan `CooperationType::idForSlug()` agar FK `cooperation_type_id` selalu terisi aman.
  - `2026_12_25_000000_backfill_business_and_partner_slugs.php`: backfill `slug` unik pada `businesses`/`partner_profiles` (via trait `HasSlug`) serta `businesses.verified_at` dari pengajuan verifikasi disetujui terakhir (mengecualikan yang dicabut via `organization.unverify`).
- **Nama Non-Kanonis yang Tidak Dipakai**: Nama konseptual awal seperti `umkm_profiles`, `transactions`, `transaction_items`, `collaboration_requests`, `digital_initiatives`, atau `program_invitations` (tabel terpisah) tetap dikonsolidasikan ke dalam struktur di atas (`businesses`, `sales`, `sale_items`, `collaboration_proposals`, `digital_offerings`, `program_applications`).

Untuk pemetaan perubahan rute, payload, dan migrasi Jira secara rinci, baca [penyesuaian-jira.md](../penyesuaian-jira.md). Untuk tata cara pembuatan migrasi dan model baru, ikuti [panduan pengembangan fitur](../guidelines/FEATURE-DEVELOPMENT-GUIDE.md).

## Profil Organisasi, Publikasi & Kebutuhan Kerja Sama (`FR-04`, `FR-16`, `FR-22`, `FR-23`)

- **Profil & Publikasi (`OrgController` + `OrgService`)**: `GET /app/profil` (`app.profile`) dan `POST /app/profil` (`app.profile.save`, juga dipakai saat `/onboarding`) mengelola profil UMKM (`businesses`) maupun Mitra (`partner_profiles`). Rute GET lama `/business-profile` dan `/mitra/profile` dialihkan ke `/app/profil`.
- **Identity Lock UMKM (`FR-04.1`)**: Identitas utama UMKM (nama, kategori, alamat) dikunci di backend (`OrgService`) bila usaha memiliki pengajuan verifikasi berstatus `approved`. Kontrol publikasi dijalankan melalui `POST /app/profil/publikasi` (`app.profile.publish`) yang mengatur `published_at`.
- **Visibilitas Performa (`FR-22`, `BR-04`)**: Preferensi publikasi performa (`public_performance_config` JSON pada `businesses`) diatur di form `/app/profil` dan dirender kondisional di `/umkm/{slug}`. Data transaksi individual dan kolom privat (`contact_phone`, `address`) tetap disembunyikan dari publik.
- **Kebutuhan Kerja Sama Terstruktur (`FR-23`, `KSA-84`)**: UMKM mengelola daftar kebutuhan kolaborasi terstruktur pada tabel `business_needs` melalui `GET/POST/PUT /app/kebutuhan` dan `POST /app/kebutuhan/{need}/status`. Direktori publik (`/umkm`, `PublicController@directory`) dan pencarian UMKM bagi Mitra (`/app/cari`, `OrgController@findUmkm`) memfilter usaha terpublikasi milik akun aktif berdasarkan kata kunci, kategori, kota, `needType` (slug `cooperation_types`), dan status verifikasi. Rute lama `/businesses` dan `/direktori` dialihkan ke `/umkm`.

## Katalog dan Arsip Produk (`FR-05.1`, `FR-05.2`, `KSA-19`)

- Katalog produk UMKM dikelola pada `GET /app/produk` (`app.products`), `POST /app/produk`, `PUT /app/produk/{product}`, dan `POST /app/produk/{product}/arsip` (`OrgController` + `OrgService`, halaman React `App/Products.tsx`). Rute GET lama `/umkm/products` dialihkan ke `/app/produk`.
- Produk menyimpan detail dagang (`unit`, `min_order_qty`, `wholesale_price`, `net_content`, `shelf_life`, `lead_time_days`) dan terhubung ke varian (`product_variants`, minimal satu varian default) untuk harga jual (`selling_price`), saldo stok (`stock_quantity`), dan ambang stok rendah (`low_stock_threshold`).
- Pengarsipan mengisi `products.archived_at` secara idempoten. Produk/varian arsip tidak dapat diedit, direstock, atau dipakai pada transaksi baru (`ProductVariant::availableForSale()` & policy `sell`), tetapi riwayat `sale_items` dan ledger `stock_movements` tetap utuh (`BR-03`).

## 3. Kontrak Restock (`FR-06.1`, `KSA-20`)

- `GET /umkm/inventory` (`umkm.inventory.index`) menampilkan stok varian aktif dan riwayat perubahan stok milik akun UMKM yang sedang login. Daftar stok dan riwayat dipaginasi terpisah melalui `stock_page` dan `history_page`; riwayat produk/varian yang diarsipkan tetap tersedia.
- `POST /umkm/inventory/{variant}/restocks` (`umkm.inventory.restocks.store`) menerima `quantity` (bilangan bulat positif) dan `notes` (opsional, maksimal 2.000 karakter). Role UMKM aktif dan kepemilikan produk diperiksa di server; produk/varian yang diarsipkan tidak menerima restock.
- `RestockService` mengunci produk lalu varian dengan `lockForUpdate()` di dalam `DB::transaction`. Penambahan saldo dan pembuatan ledger `type = restock` dilakukan atomik; `performed_by`, `product_variant_id`, dan `quantity_delta` ditentukan server. Kegagalan penyimpanan membatalkan seluruh perubahan.
- Saldo akhir dibatasi maksimal `2.147.483.647` sesuai kolom `INTEGER` bertanda pada migrasi aktif. Tidak ada perubahan skema untuk implementasi ini. Verifikasi konkurensi/penguncian tetap memerlukan database test MySQL; SQLite tidak membuktikan perilaku penguncian baris.

## Stok Otomatis dan Peringatan (`FR-06.2`, `KSA-21`)

- Sumber stok dan ambang tetap `product_variants.stock_quantity` dan `low_stock_threshold`, bukan kolom stok pada `products`. `stock_status` adalah atribut turunan (`out` jika nol, `low` jika positif dan `<=` ambang, `healthy` jika di atas ambang, `archived` untuk varian arsip), tanpa kolom baru. Ambang nol tetap memperingatkan stok habis. Scope `lowStock()` hanya mencakup produk/varian aktif dengan stok `<=` ambang.
- Katalog menampilkan badge ringkas pada produk yang memiliki varian aktif rendah/habis dan status per varian pada Rincian. Persediaan menampilkan status dan ambang setiap varian. Ambang dapat diubah melalui Edit produk yang sudah tersedia; restock atau perubahan ambang langsung tercermin pada pembacaan halaman berikutnya.
- `GET /dashboard` bagi UMKM dan `GET /umkm/dashboard` menampilkan ringkasan jumlah varian aktif, varian yang perlu ditambah (termasuk habis), dan varian habis. Daftar peringatan dibatasi lima varian, diurutkan stok terendah lalu ID, dengan tautan ke Persediaan dan Katalog. Seluruh query dibatasi pemilik; arsip dikecualikan. Dashboard role lain tetap menggunakan perilaku sebelumnya. Dashboard UMKM memakai policy kelayakan pengelolaan produk.
- Karena FR-07 belum tersedia pada basis `dev`, endpoint minimal berikut ditambahkan dalam lingkup KSA-21 yang telah disetujui: `POST /umkm/inventory/sales` (`umkm.inventory.sales.store`). Ini menerima JSON/form `items` berisi 1–50 objek `{product_variant_id, quantity}`; setiap varian hanya sekali dan kuantitas integer positif maksimal 2.147.483.647. `notes` opsional, maksimal 2.000 karakter. Autentikasi sesi dan CSRF tetap berlaku; akun wajib UMKM aktif, email terverifikasi, tidak wajib mengganti password, dan memiliki profil usaha.
- `SaleStockService::record()` merupakan satu pintu pencatatan atomik untuk endpoint ini dan integrasi FR-07 selanjutnya. Service mengunci seluruh produk menurut ID dahulu, lalu seluruh varian menurut ID, mengecek policy `sell` dan stok terbaru, baru menyimpan `sales`, snapshot `sale_items`, saldo, dan ledger `stock_movements.type = sale` dengan delta negatif, ID penjualan, serta pelaksana. Kegagalan mana pun me-rollback seluruh cart; transaksi database mencoba ulang deadlock maksimal tiga kali. Jangan mengurangi stok lagi melalui observer/listener atau writer FR-07 lain.
- Nomor invoice unik dan waktu penjualan ditentukan server. Harga berasal dari varian terkunci; total dihitung dalam satuan sen integer dan dibatasi sesuai `DECIMAL(15,2)` sebelum perkalian untuk menghindari overflow. Payload pemilik/total/status/waktu dari klien tidak digunakan. Harga dalam objek item ditolak. Snapshot nama, varian, satuan, dan harga mempertahankan keadaan saat transaksi.
- Respons sukses: 201 dengan `message` dan `sale` beserta `items`; stok tidak cukup/input invalid: 422; varian hilang: 404; kepemilikan/arsip/kelayakan akun: 403; kegagalan database: 500 dengan pesan umum yang aman. Endpoint ini tidak menyediakan layar kasir, daftar penjualan, pembatalan, atau idempotency key; setiap POST valid merupakan penjualan baru. KSA-23/KSA-24 dapat memakai endpoint/service ini untuk UI dan riwayat tanpa menggandakan mutasi stok.
- Contoh payload: `{"items":[{"product_variant_id":1,"quantity":2}],"notes":"Penjualan toko"}`. Dari browser yang sudah login, `window.axios.post('/umkm/inventory/sales', payload)` menggunakan sesi dan CSRF aplikasi; ID varian diperoleh dari data katalog/persediaan milik sendiri. Muat ulang dashboard/katalog/persediaan setelah respons sukses untuk melihat saldo dan peringatan baru.
- Tidak ada migrasi atau dependensi baru. Test HTTP SQLite mencakup threshold, otorisasi, harga server, stok habis, oversell, rollback ledger, dan batas total. Dua test concurrency memerlukan database MySQL `testing` pada loopback serta `pcntl`; lingkungan CI menyediakan keduanya. Pengujian simultan memeriksa perebutan stok terakhir dan urutan cart terbalik pada koneksi/proses berbeda. Keduanya dilewati pada SQLite/Windows, sehingga hasil lokal tidak mengklaim bukti row-lock MySQL.

## Penjualan Kasir, Dashboard & Rekap Laporan (`FR-07.1`, `FR-07.2`, `FR-08`, `FR-09`, `KSA-23`–`KSA-26`)

- `GET /umkm/sales/create` (`umkm.sales.create`) menampilkan halaman kasir (`Sales/Create.tsx`) dengan daftar varian aktif berstok positif (`availableForSale()` dan `stock_quantity > 0`) milik usaha pengguna login.
- `POST /umkm/sales` (`umkm.sales.store`) menggunakan `StoreStockSaleRequest` dan `SaleStockService::record()` yang sama dengan `KSA-21`, sehingga pengurangan stok, snapshot `sale_items`, serta pencatatan `sales` dan `stock_movements` tetap atomik tanpa menggandakan mutasi stok.
- `GET /umkm/sales` (`umkm.sales.index`) dan `GET /umkm/sales/{sale}` (`umkm.sales.show`) menampilkan riwayat penjualan berpaginasi (15 per halaman) serta detail transaksi milik usaha pengguna login; akses usaha lain ditolak dengan `403`.
- `StockDashboardController` (`GET /umkm/dashboard`) menampilkan ringkasan operasional usaha (`financials`, `salesTrend` 7 hari terakhir, dan peringatan stok rendah) yang dibatasi pada `business_id` pemilik; `GET /dashboard` mengarahkan UMKM/Mitra ke `/app` dan Pemda/Admin ke `/pemda`.
- `GET /umkm/sales/report` (`umkm.sales.report`) dan `GET /umkm/sales/report/export` (`umkm.sales.report.export`) memfilter transaksi `status = recorded` milik usaha pengguna berdasarkan `start_date` dan `end_date` (`Y-m-d`, default awal bulan s.d. hari ini) serta mengalirkan ekspor CSV UTF-8 (dengan BOM) dengan sanitasi `SafeCsv`.

## 4. Kontrak Rute & Alur Terkini (Pasca Refactor React)

Rute profil organisasi, katalog produk, kebutuhan kerja sama, direktori publik, proposal, kemitraan, dan monitoring Pemda telah disatukan ke pola berikut (rute GET lama seperti `/business-profile`, `/mitra/profile`, `/proposals`, `/partnerships`, `/businesses`, `/direktori`, `/umkm/products`, `/pemda/dashboard`, `/pemda/monitoring` dialihkan melalui redirect):

- **Publik (`PublicController`)**: `GET /`, `GET /umkm`, `GET /umkm/{slug}` (hanya profil terpublikasi dengan pemilik aktif; kolom privat `contact_phone`, `address`, dan data penjualan tidak diekspos; indikator performa mengikuti `public_performance_config` FR-22).
- **Onboarding & Organisasi (`OnboardingController`, `OrgController`)**: `GET/POST /onboarding`, `GET /app`, `GET /app/profil`, `POST /app/profil` (menangani profil UMKM + identity lock FR-04 + privasi performa FR-22 maupun profil Mitra), `POST /app/profil/publikasi`, `GET/POST/PUT /app/produk`, `POST /app/produk/{product}/arsip`, `GET/POST/PUT /app/kebutuhan`, `POST /app/kebutuhan/{need}/status`, `GET /app/mitra`, `GET /app/cari`, `GET /app/cari/{slug}`.
- **Proposal & Kemitraan Berversi (`ProposalController`, `Koneksa\PartnershipController`)**: `GET/POST /app/proposal`, `GET /app/proposal/{proposal}`, `POST /app/proposal/{proposal}/respons`, `POST /app/proposal/{proposal}/tarik`; serta `GET /app/kemitraan`, `GET /app/kemitraan/{partnership}`, `POST .../kesepakatan`, `.../kesepakatan/setujui`, `.../progres`, `.../selesai` (mencatat `declaredValueIdr`, `achievementStatus`, `achievementPercentage` FR-30.1), `.../selesai/setujui`, `.../selesai/tolak`, `.../batal`. Pengajuan minat solusi digital UMKM (FR-18.2) juga melalui `POST /app/proposal` dengan `digitalOfferingId`.
- **Monitoring Pemda (`PemdaController`)**: `GET /pemda` (menggabungkan Dashboard Pemda & Monitoring: ringkasan organisasi, tahap akun, proposal, kemitraan, verifikasi FR-19.1, program & peserta FR-19.2, mediasi terbuka, serta kemitraan macet), `GET /pemda/pelaku-usaha`, `GET /pemda/pelaku-usaha/{user}`, `POST /pemda/organisasi/{org}/verifikasi`, `GET /pemda/kemitraan`, `GET /pemda/kemitraan/{partnership}`, `POST /pemda/kemitraan/{partnership}/pengingat`, `GET /pemda/direktori`.
- **Akun & Notifikasi (`AccountController`, `NotificationController`, `UploadController`)**: `GET /app/akun`, `GET /pemda/akun`, `DELETE /akun/sesi`, `DELETE /akun/sesi/{session}`, `GET /notifikasi`, `POST /notifikasi/baca`, `POST /uploads`.
