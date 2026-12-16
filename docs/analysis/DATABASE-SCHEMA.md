# Acuan Skema Database Koneksa

Sumber rancangan tunggal adalah [RANCANGAN_ERD_KONEKSA.md](RANCANGAN_ERD_KONEKSA.md) yang mencakup **32 Kelompok Fitur (FR-01–FR-32 / 64 FR)** sesuai Proposal PPL terbaru (revisi 13 November 2026). Dokumen ini merupakan pengarah teknis dan tidak mendefinisikan ERD atau status alternatif.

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
- **Nama Non-Kanonis yang Tidak Dipakai**: Nama konseptual awal seperti `umkm_profiles`, `transactions`, `transaction_items`, `collaboration_requests`, atau `program_invitations` (tabel terpisah) tetap dikonsolidasikan ke dalam struktur di atas.

Untuk pemetaan perubahan rute, payload, dan migrasi Jira secara rinci, baca [penyesuaian-jira.md](../penyesuaian-jira.md). Untuk tata cara pembuatan migrasi dan model baru, ikuti [panduan pengembangan fitur](../guidelines/FEATURE-DEVELOPMENT-GUIDE.md).

## Profil Usaha (`FR-04.1`, `KSA-15`)

- `GET /business-profile` (`business-profile.edit`) menampilkan profil milik akun UMKM yang sedang login, daftar kategori, dan `identityLocked`. Nilai ini mengikuti pemeriksaan backend yang sudah ada: identitas terkunci jika profil tersebut pernah memiliki pengajuan verifikasi berstatus `approved`.
- `PUT /business-profile` (`business-profile.update`) membuat atau memperbarui satu profil milik akun melalui `BusinessProfileService`, dengan validasi server dan penguncian dalam transaksi. Data identitas mencakup nama, kategori, deskripsi, alamat, kecamatan, kelurahan, serta telepon usaha.
- UI mengunci nama, kategori, dan alamat sesuai `identityLocked`; pemeriksaan server tetap berlaku. Kebutuhan dan publikasi mengikuti kontrak FR-04.2 di bawah.

## Kebutuhan dan Publikasi Profil (`FR-04.2`, `KSA-16`)

- Form profil yang sama menerima `business_needs` (opsional, teks maksimal 10.000 karakter; kosong menjadi `null`) dan `is_published` (boolean). Jika `is_published` tidak dikirim, status publikasi lama dipertahankan. Profil baru berstatus draft secara default.
- `is_published` hanya merupakan input form: `true` mengisi `businesses.published_at` dengan waktu server ketika pertama dipublikasikan, `false` mengosongkannya. Penyimpanan ulang profil publik mempertahankan waktu publikasi. Klien tidak boleh menentukan `user_id`, ID usaha, atau `published_at` melalui form ini.
- Kolom `business_needs` dan `published_at` sudah ada pada migrasi baseline. Permintaan kolom `is_published` pada subtiket KSA-41 mengacu pada konsep publikasi; tidak dibuat kolom boolean kedua atau tabel kebutuhan terpisah. **FR-23 / KSA-84 wajib memakai `businesses.business_needs` dan status `published_at` yang sama** untuk pencarian/filter peluang; kebutuhan tetap satu sumber data.
- UI menampilkan status tersimpan, ringkasan kebutuhan, daftar informasi yang dibagikan, serta dialog konfirmasi sebelum perubahan publik/draft disimpan. Konfirmasi ikut menyimpan seluruh isian form. Kebutuhan/publikasi tetap dapat diubah setelah identitas terverifikasi; perubahan identitas terkunci menggagalkan seluruh penyimpanan.
- Endpoint baca yang sudah ada, `GET /umkm/business/{business}`, mengembalikan model lengkap hanya kepada pemilik. Pembaca UMKM lain hanya menerima `id`, `business_category_id`, `name`, `description`, `address`, `district`, `subdistrict`, `contact_phone`, `logo_path`, dan `business_needs`. Draft dan profil pemilik nonaktif/terhapus ditolak oleh policy. Akses monitoring Pemda tetap melalui endpoint berwenangnya.
- Publikasi profil tidak membuka data akun, transaksi, keuangan, proposal, atau izin performa. Izin indikator performa berada pada FR-22 / KSA-80. Direktori/detail publik guest (FR-10/FR-11) dan filter kebutuhan (FR-23) belum diimplementasikan oleh tiket ini; integrasinya harus mengikuti status publikasi, daftar field aman, serta syarat pemilik aktif dan belum terhapus.
- Tidak ada migrasi atau dependensi baru. Test lokal memakai SQLite terisolasi; hasilnya tidak membuktikan konkurensi row-lock MySQL.

## Publikasi Kebutuhan dan Filter Peluang (`FR-23.1`, `FR-23.2`, `KSA-84`)

- Publikasi dan perubahan kebutuhan tetap melalui `PUT /business-profile` dengan `business_needs` dan `is_published` sesuai kontrak FR-04.2. Form memberi panduan penyebutan jenis kebutuhan dan tautan ke profil publik tersimpan. Tidak ada tabel `business_needs`, migrasi, atau dependensi baru; judul subtiket KSA-85 memakai istilah rancangan lama.
- `GET /businesses` (`businesses.index`) dan alias `/direktori` menerima filter `need=distribusi|modal|produksi|pasar`. Filter dicocokkan tanpa membedakan huruf besar/kecil pada teks `businesses.business_needs`: distribusi/distributor, modal/pendanaan, produksi, serta pasar/pemasaran. Ini pencocokan kata dalam teks bebas, bukan klasifikasi atau interpretasi maksud kalimat; UMKM perlu menyebutkan kebutuhan secara jelas.
- Filter kebutuhan digabung dengan pencarian nama `search` (teks maksimal 150 karakter) dan `category_id` (ID kategori yang tersedia). `page` opsional berupa integer minimal 1. Filter tidak valid menghasilkan 422 untuk JSON atau error validasi Inertia. `need` kosong/tidak dikirim tidak membatasi kebutuhan.
- Payload menambahkan `filters.need`; respons JSON dan Inertia memakai daftar field publik yang sama. Paginasi tetap 12 profil, mempertahankan query filter, dan diurutkan `published_at DESC, id DESC`. UI menyediakan loading, keadaan kosong, reset seluruh filter, serta sinkronisasi pilihan dengan filter server. Menu dashboard dan profil Mitra menyediakan tautan Cari peluang UMKM ke direktori yang sama.
- Direktori tetap tersedia bagi publik dan Mitra sesuai FR-10/FR-11. Filter hanya mencakup profil terpublikasi dengan pemilik aktif dan belum dihapus, termasuk saat sinonim cocok. Draft, kebutuhan kosong/tidak cocok, data akun pemilik, transaksi, keuangan privat, serta proposal tidak dibuka oleh filter. Penarikan publikasi/perubahan kebutuhan langsung berlaku pada pembacaan berikutnya.

## Katalog dan Arsip Produk (`FR-05.1`, `FR-05.2`, `KSA-19`)

- `GET /umkm/products` (`umkm.products.index`) menampilkan produk milik akun UMKM, dengan pencarian nama (`search`, maksimal 150 karakter), filter `status=active|archived|all` (default `active`), dan paginasi 12 produk. Ringkasan jumlah selalu mencakup katalog milik sendiri, terlepas dari filter pencarian.
- `POST /umkm/products` dan `PUT /umkm/products/{product}` (`umkm.products.store/update`) menerima `name` (maksimal 150), `description` (opsional, maksimal 10.000), `unit` (maksimal 50), serta 1–50 `variants`. Setiap varian memiliki `variant_key`, `selling_price` (nol atau positif, maksimal 13 digit dan 2 desimal), `low_stock_threshold` (integer 0–2.147.483.647), dan opsional `sku`, `size`, `color`. Gunakan `default` untuk produk tanpa varian ukuran/warna.
- `business_id` ditentukan dari akun login; harga mengikuti kolom kanonis `product_variants.selling_price`. Tidak ada kolom `umkm_id`, `products.price`, atau `is_active` baru, serta tidak ada dependensi/migrasi tambahan. Subtask Jira yang memakai nama tersebut mengacu pada konsep lama; implementasi mengikuti ERD dan migrasi aktif.
- `ProductPolicy` membatasi akses pada UMKM aktif, terverifikasi email, dan tidak wajib mengganti password. Produk akun lain mendapat 404. Akun tanpa profil usaha dapat membaca keadaan kosong, tetapi tidak dapat membuat produk. Branch ini berdiri di atas `dev`; penyelesaian profil usaha tetap pada PR KSA-15.
- `ProductService` menyimpan produk dan varian atomik. Pembaruan mengunci produk lalu varian, mempertahankan seluruh ID varian dan saldo stok. Nama varian tersimpan tidak dapat diganti; varian baru boleh ditambahkan, tetapi varian lama tidak dihapus melalui form. Stok varian baru selalu nol; barang masuk dicatat melalui restock, bukan form katalog.
- `POST /umkm/products/{product}/archive` (`umkm.products.archive`) mengisi `products.archived_at` secara idempoten di bawah penguncian produk. Produk arsip tidak dapat diedit atau direstock. Tidak ada penghapusan produk/varian, mutasi saldo, atau perubahan snapshot `sale_items` dan ledger `stock_movements`; riwayat tetap dapat dibaca.
- Kontrak pemilihan produk untuk transaksi baru disediakan oleh `ProductVariant::availableForSale()` dan policy `sell`, yang menolak produk maupun varian arsip serta kepemilikan lain. Query stok aktif menggunakan scope yang sama. Endpoint penjualan minimal KSA-21 di bawah memakai policy ini dan memeriksa status produk/varian lagi di dalam transaksi dengan urutan lock produk → varian. Layar kasir dan riwayat penjualan tetap pada FR-07.
- UI memakai `UmkmLayout`, `StatCard`, `StatusBadge`, modal dan form Inertia yang sudah tersedia: tiga ringkasan, daftar ringkas dengan rincian lipat, modal tambah/edit, serta konfirmasi arsip. Panduan katalog terdiri atas tiga langkah, dan panduan restock tetap menjadi default halaman Persediaan.
- Pengujian SQLite terisolasi tidak membuktikan konkurensi row-lock MySQL; CI MySQL memeriksa suite aplikasi, sedangkan verifikasi race antar-koneksi memerlukan pengujian konkurensi tersendiri.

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
