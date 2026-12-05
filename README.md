# Brownies Kelana — Platform E-Commerce & Manajemen Pre-Order UMKM

Aplikasi web pemesanan kue berbasis **Pre-Order (H-1)**, manajemen kuota dapur harian, kalkulasi ongkos kirim berbasis jarak rute jalan, serta pembayaran ganda (**Midtrans Snap** & **QRIS Manual**) untuk **Brownies Kelana** (Sidoarjo & Surabaya).

Dokumentasi ini disusun dalam **2 Perspektif** agar mudah dipahami baik oleh **Owner UMKM / Tim Operasional** (untuk keperluan operasional harian & presentasi bisnis) maupun **Programmer / Pengembang** (untuk keperluan arsitektur sistem, pengujian, dan pemeliharaan kode).

---

## Daftar Isi

- [Bagian I — Perspektif Owner UMKM & Operasional Bisnis](#bagian-i--perspektif-owner-umkm--operasional-bisnis)
  - [1. Ringkasan Bisnis & Masalah yang Diselesaikan](#1-ringkasan-bisnis--masalah-yang-diselesaikan)
  - [2. Alur Pengalaman Pelanggan](#2-alur-pengalaman-pelanggan)
  - [3. Fitur Panel Admin & Dapur (Owner)](#3-fitur-panel-admin--dapur-owner)
  - [4. Skema Pembayaran Ganda & Keamanan Transaksi](#4-skema-pembayaran-ganda--keamanan-transaksi)
  - [5. Sistem Pengiriman, Ongkir Dinamis & Kalibrasi GoSend](#5-sistem-pengiriman-ongkir-dinamis--kalibrasi-gosend)
  - [6. SOP Operasional Harian Owner & Dapur](#6-sop-operasional-harian-owner--dapur)
  - [7. Akun Demo Bawaan (Seeder)](#7-akun-demo-bawaan-seeder)
- [Bagian II — Perspektif Programmer & Arsitektur Teknis](#bagian-ii--perspektif-programmer--arsitektur-teknis)
  - [1. Tech Stack Terverifikasi](#1-tech-stack-terverifikasi)
  - [2. Struktur Proyek & Modul Utama](#2-struktur-proyek--modul-utama)
  - [3. Diagram Arsitektur & Alur Sistem (Mermaid)](#3-diagram-arsitektur--alur-sistem-mermaid)
    - [3.1 Flowchart Alur Pemesanan, Checkout & Pembayaran](#31-flowchart-alur-pemesanan-checkout--pembayaran)
    - [3.2 Sequence Diagram Midtrans Snap & Webhook Server-to-Server](#32-sequence-diagram-midtrans-snap--webhook-server-to-server)
    - [3.3 Entity Relationship Diagram (ERD)](#33-entity-relationship-diagram-erd)
    - [3.4 State Diagram Siklus Hidup Pesanan & Pembayaran](#34-state-diagram-siklus-hidup-pesanan--pembayaran)
  - [4. Aturan Bisnis Inti & Mekanisme Keamanan](#4-aturan-bisnis-inti--mekanisme-keamanan)
  - [5. Instalasi & Menjalankan Lokal](#5-instalasi--menjalankan-lokal)
  - [6. Konfigurasi Environment (`.env`)](#6-konfigurasi-environment-env)
  - [7. Pengujian & Standar Kualitas Kode](#7-pengujian--standar-kualitas-kode)
  - [8. Checklist Rilis Produksi](#8-checklist-rilis-produksi)

---

# Bagian I — Perspektif Owner UMKM & Operasional Bisnis

## 1. Ringkasan Bisnis & Masalah yang Diselesaikan

Brownies Kelana memproduksi kue secara *fresh-made* berdasarkan jadwal pre-order. Sebelum sistem ini dibangun, pencatatan pesanan manual berisiko menimbulkan kelebihan kapasitas oven (*overbooking*), kesalahan hitung ongkos kirim GoSend/kurir, lupa tulisan ucapan di atas kue, serta verifikasi transfer yang memakan waktu.

Platform ini menyelesaikan masalah tersebut melalui:
- **Kontrol Kapasitas Dapur Otomatis:** Sistem otomatis membatasi pemesanan minimal **H-1** (`preorder_min_days`), menutup tanggal hari libur toko/tanggal merah (`holidays`), dan menolak pesanan jika **kuota harian** (`daily_quota`, default `50` pesanan/hari) sudah penuh.
- **Anti-Selisih Ongkos Kirim:** Pelanggan memilih titik peta alamat; server otomatis menghitung jarak rute jalan asli dan menambahkan *safety margin* agar ongkos kirim tidak merugikan toko.
- **Rekap Dapur Sekali Klik:** Admin langsung mendapatkan daftar total loyang/pcs per produk & varian, daftar tulisan kustom di atas kue, serta jadwal slot kirim (*09.00–11.00 WIB* / *13.00–15.00 WIB*) dalam tampilan web maupun file Excel/CSV.
- **Pembayaran Fleksibel & Terlacak:** Mendukung **Midtrans Snap** (otomatis lunas via VA, GoPay/QRIS, e-Wallet) dan **QRIS Manual** (pelanggan unggah bukti bayar, lalu Admin verifikasi atau tolak dengan alasan jelas).

---

## 2. Alur Pengalaman Pelanggan

1. **Eksplorasi Katalog (`/produk`):** Pelanggan melihat produk berdasarkan kategori (*Brownies*, *Camilan*, *Cookies*, dll.), filter label *K3Mart*, produk *Weekend Only*, informasi alergen, galeri foto, serta pilihan varian ukuran/rasa.
2. **Keranjang Selektif (`/keranjang`):** Mendukung pengisian keranjang baik sebelum maupun sesudah login (keranjang tamu otomatis digabung saat login). Pelanggan dapat mencentang item tertentu saja yang ingin dibayar (*checkout selektif*) dan menambahkan catatan khusus/tulisan di atas kue (`custom_note`).
3. **Checkout Terjadwal (`/checkout`):**
   - Memilih metode **Antar ke Alamat (Delivery)** atau **Ambil Sendiri (Pick-up)** di titik lokasi aktif (mis. Dapur Wage Sidoarjo / titik mitra).
   - Memilih tanggal & slot waktu sesuai aturan H-1 dan kuota tersisa.
   - Menggunakan buku alamat tersimpan (`user_addresses`) atau memilih titik lokasi di peta untuk estimasi ongkir otomatis.
   - Memilih metode pembayaran: **QRIS Manual** atau **Midtrans Snap**.
4. **Pembayaran & Pelacakan (`/pembayaran/{order}` & `/pesanan/{orderNumber}`):**
   - Mendapatkan nomor pesanan unik format `BC-XXXX` (mulai `BC-1040`) dengan batas waktu bayar (*payment timeout*, default 30 menit).
   - Pelanggan memantau progres pesanan secara *real-time* dari *Menunggu Pembayaran* hingga *Sampai Tujuan* / *Sudah Diambil* (lengkap dengan info kurir & foto bukti serah terima), serta dapat menulis ulasan berbintang setelah pesanan selesai.

---

## 3. Fitur Panel Admin & Dapur (Owner)

Akses melalui **`/admin/login`** (dilindungi middleware khusus `admin`):

| Menu Admin | Fungsi Utama untuk Owner |
|---|---|
| **Dashboard (`/admin`)** | Ringkasan KPI: total pesanan, tagihan belum dibayar, pesanan perlu tindakan, omzet lunas, jadwal produksi hari ini & besok (jumlah pesanan + total pcs Delivery vs Pickup), serta inbox notifikasi. |
| **Daftar & Detail Pesanan (`/admin/orders`)** | Filter & cari pesanan, lihat bukti bayar QRIS, tombol **Verifikasi Pembayaran Berhasil** / **Tolak Bukti Bayar** (perpanjang tenggat otomatis + kirim email ke pelanggan), perbarui status produksi, input data kurir & unggah foto bukti kirim, cetak **Nota Dapur/Paket (`/admin/orders/{order}/nota`)**, atau batalkan pesanan (opsi tandai *Refund*). |
| **Rekap Produksi (`/admin/rekap-produksi`)** | Mengelompokkan pesanan aktif berdasarkan rentang tanggal & slot jam: ringkasan total qty per produk+varian, daftar *Tulisan di Atas Kue*, serta tombol **Download Rekap CSV** siap cetak/buka di Excel. |
| **Produk & Kategori (`/admin/products`)** | Kelola katalog, kode produk, informasi alergen, varian harga, multi-gambar galeri, toggle status aktif/tersedia, penanda *Featured*, *K3Mart*, *Weekend Only*, dan izin tulisan kustom. |
| **Ulasan Pelanggan (`/admin/reviews`)** | Moderasi ulasan (Setujui / Sembunyikan beserta alasan), balas ulasan sebagai toko, dan pilih ulasan unggulan untuk tampil di halaman depan. |
| **Manajemen Pelanggan (`/admin/customers`)** | Daftar pelanggan (`CUS-XXXX`), riwayat belanja, nonaktifkan/aktifkan akun bermasalah, dan catatan pemulihan akun. |
| **Inbox & Template Notifikasi (`/admin/notifications`)** | Polling inbox notifikasi admin, edit template pesan otomatis per status pesanan, kirim notifikasi manual ke pelanggan, dan pantau riwayat pengiriman. |
| **Pengaturan Toko (`/admin/settings`)** | Atur profil toko, jam operasional 7 hari, slot jam antar, minimal H-1, kuota harian, tanggal libur, titik pick-up, metode ongkir (`flat`, `zone`, `distance`), **Kalibrasi GoSend** (bandingkan tarif riil GoSend vs estimator sistem), batas timeout bayar, serta ubah password admin. |

---

## 4. Skema Pembayaran Ganda & Keamanan Transaksi

1. **Midtrans Snap (`midtrans_snap`):**
   - Pelanggan membayar melalui pop-up Snap (QRIS dinamis, Virtual Account BCA/BNI/BRI/Mandiri, e-Wallet).
   - Server Midtrans mengirim notifikasi *server-to-server* ke `/midtrans/callback`. Sistem otomatis menandai pesanan **Lunas** dan memajukan status pesanan ke **`diproses`** (antrean dapur).
2. **QRIS Manual (`qris_manual`):**
   - Pelanggan memindai gambar QRIS toko, lalu mengunggah foto bukti transfer (`.jpg/.png/.webp`, maks 5 MB) beserta nama pengirim.
   - Status pembayaran berubah menjadi **`menunggu_verifikasi`** dan Admin menerima notifikasi inbox.
   - Admin memeriksa mutasi masuk:
     - **Valid:** Klik *Verifikasi Pembayaran Berhasil* → status menjadi `lunas` & `diproses`.
     - **Tidak Valid:** Klik *Tolak Pembayaran* + isi alasan → status kembali `belum_dibayar`, batas waktu diperpanjang (min. 15 menit / sesuai `payment_timeout_minutes`), pelanggan mendapat email & notifikasi untuk unggah ulang bukti.
3. **Penutupan Otomatis Kedaluwarsa:**
   - Jika pelanggan tidak membayar melewati `payment_deadline_at`, command `orders:expire-unpaid` (berjalan setiap menit) otomatis menutup pesanan menjadi **`kedaluwarsa`** (atau **`dibatalkan`** sesuai pengaturan `auto_cancel_status`).

---

## 5. Sistem Pengiriman, Ongkir Dinamis & Kalibrasi GoSend

Sistem mendukung **4 mode ongkos kirim** yang dapat dipilih Admin di `/admin/settings`:

| Mode | Cara Kerja |
|---|---|
| **`pickup`** | Pelanggan mengambil pesanan sendiri di titik pick-up aktif (`Rp 0`). |
| **`flat`** | Tarif pengiriman tunggal untuk seluruh area (default `Rp 15.000`). |
| **`zone`** | Tarif berdasarkan daftar zona kecamatan/kota aktif (`shipping_zones`). |
| **`distance` / `internal_estimator`** | Dihitung server berdasarkan rute jalan **OpenRouteService** (dengan fallback rumus Haversine × 1.35 jika API tidak tersedia) dan batas radius maksimal (`distance_max_km`, default `25 km`). |

**Rumus Ongkir Mode Jarak (`StoreSetting::calculateShippingFee`):**
1. Jika jarak `<= distance_base_km` (default `3 km`), tarif dasar = `distance_base_fee` (default `Rp 10.000`).
2. Kelebihan jarak: `ceil(jarak - distance_base_km) × distance_per_km_fee` (default `Rp 2.500/km`).
3. Ditambah *safety margin*: `ceil(subtotal × safety_margin_percentage / 100) + safety_margin_flat`.
4. Dibulatkan ke atas sesuai `shipping_rounding` (default kelipatan `Rp 500`).
5. **Kalibrasi GoSend (`gosend_calibrations`):** Admin dapat mencatat perbandingan tarif aktual aplikasi GoSend (*Instant/SameDay*) vs estimasi internal agar parameter *base fee*, *per-km fee*, dan *safety margin* selalu presisi.

---

## 6. SOP Operasional Harian Owner & Dapur

1. **Pagi Hari (08.00 WIB):** Buka `/admin/rekap-produksi` → pilih tanggal hari ini → cetak **Nota Pesanan** (`/admin/orders/{order}/nota`) atau unduh **Rekap CSV** untuk diserahkan ke tim dapur (total loyang, varian, dan tulisan di atas kue).
2. **Pemantauan Pembayaran:** Cek tab pesanan *Menunggu Verifikasi* di `/admin/orders`; cocokkan bukti QRIS dengan mutasi rekening/e-wallet sebelum menekan tombol verifikasi lunas.
3. **Update Progres Produksi:** Ubah status pesanan secara bertahap: `Diproses` → `Dikemas` → `Dalam Pengiriman` (isi nama, HP, plat kurir, dan foto bukti serah terima) atau `Siap Diambil` → `Sampai Tujuan` / `Sudah Diambil`.
4. **Pengaturan Libur & Kuota:** Jika dapur libur mendadak atau menerima pesanan besar (*bulk order* WhatsApp), segera tambahkan tanggal libur atau sesuaikan `daily_quota` di `/admin/settings`.

---

## 7. Akun Demo Bawaan (Seeder)

Menjalankan `php artisan migrate --seed` membuat data contoh lengkap beserta akun berikut:

| Peran | Email | Password | Keterangan |
|---|---|---|---|
| **Admin / Owner** | `admin@kelana.test` | `password` | Akses penuh `/admin` |
| **Pelanggan (Terverifikasi)** | `sinta@example.com` | `password` | `CUS-0046`, memiliki alamat tersimpan & riwayat pesanan |
| **Pelanggan (Terverifikasi)** | `hilmip@example.com` | `password` | `CUS-0043` |
| **Pelanggan (Terverifikasi)** | `nabila@example.com` | `password` | `CUS-0045` |
| **Pelanggan (Belum Verifikasi)** | `sari@example.com` | `password` | `CUS-0044` (`email_verified_at = null`) |

---

# Bagian II — Perspektif Programmer & Arsitektur Teknis

## 1. Tech Stack Terverifikasi

| Lapisan | Teknologi & Versi (`composer.json` / `package.json`) |
|---|---|
| **Backend Framework** | Laravel Framework `^13.17` (terpasang `13.40.0`), PHP `^8.3` |
| **Database** | MySQL 8 (lingkungan lokal Laragon `mysql-8.4.3`), SQLite `:memory:` untuk PHPUnit (`phpunit.xml`) |
| **Frontend & Asset Bundler** | Blade Templates, Tailwind CSS `4.0` (`@tailwindcss/vite: ^4.0.0`), Vite `^8.0.0`, SweetAlert2 `^11.26.25` |
| **Payment Gateway** | `midtrans/midtrans-php: ^2.6` (Snap API + Webhook SHA-512 Verification) & QRIS Manual |
| **Maps & Routing** | OpenRouteService API v2 (`/v2/directions/driving-car`, `/geocode/search`, fallback Photon Komoot, Nominatim OSM, & Haversine × 1.35) |
| **Mail & Queue** | SMTP (`MAIL_SCHEME=smtp`), Laravel Queue (`QUEUE_CONNECTION=database`), Scheduler (`routes/console.php`) |
| **Testing & Code Quality** | PHPUnit `^12.5`, Laravel Pint `^1.24`, Laravel Tinker `^3.0` |

---

## 2. Struktur Proyek & Modul Utama

```text
app/
├── Console/Commands/
│   └── ExpireUnpaidOrders.php          # Command orders:expire-unpaid (jadwal tiap menit)
├── Http/
│   ├── Controllers/
│   │   ├── Auth/                       # AuthController, EmailVerificationController, PasswordResetController
│   │   ├── Admin/                      # AdminAuth, Dashboard, Order, Product, Review, Customer, Notification, Setting
│   │   ├── CartController.php          # Keranjang tamu/user, seleksi item, catatan kue, batas qty 1-50
│   │   ├── CheckoutController.php      # Validasi H-1, kuota, geocoding, kalkulasi ongkir server-side, transaksi order
│   │   ├── CustomerDashboardController.php
│   │   ├── HomeController.php          # Landing page & halaman informasi statis
│   │   ├── OrderController.php         # Detail pesanan, pembatalan customer, ulasan berbintang
│   │   ├── PaymentController.php       # Halaman bayar, regenerate Snap token, upload bukti QRIS, webhook Midtrans
│   │   └── ProductController.php       # Katalog, filter kategori/K3Mart, detail produk
│   └── Middleware/
│       ├── AdminMiddleware.php         # Guard role === 'admin' & is_active
│       └── EnsureActiveUser.php        # Blokir & logout otomatis akun nonaktif
├── Models/                             # 20 Eloquent Model (Order, Payment, PaymentNotificationLog, StoreSetting, dll.)
├── Notifications/                      # OrderLifecycleNotification, VerifyEmailNotification, ResetPasswordNotification
└── Services/
    ├── MidtransService.php             # Snap token builder, signature SHA-512, mapping status Midtrans -> internal
    └── OpenRouteService.php            # Driving route, forward/reverse geocode + cache 24 jam (86400s)

bootstrap/app.php                       # Alias middleware (admin, active), pengecualian CSRF midtrans/callback, guest redirect
routes/web.php                          # 121 definisi rute (Publik, Auth, Pelanggan, Admin)
routes/console.php                      # Schedule::command('orders:expire-unpaid')->everyMinute()->withoutOverlapping()
database/migrations/                    # 28 file migrasi skema & hardening
```

---

## 3. Diagram Arsitektur & Alur Sistem (Mermaid)

### 3.1 Flowchart Alur Pemesanan, Checkout & Pembayaran

```mermaid
flowchart TD
    A[Pengunjung / Pelanggan<br/>Pilih Produk & Varian] --> B[Keranjang Belanja<br/>Tamu atau Login]
    B -->|Login: gabung cart tamu| C[Centang Item Terpilih<br/>& Catatan Kue]
    C --> D[Halaman Checkout /checkout]
    D --> E{Validasi Jadwal H-1,<br/>Hari Tutup & Kuota Harian}
    E -->|Tidak Tersedia| D1[Tolak & Tampilkan Alasan]
    E -->|Tersedia| F{Metode Pengiriman}
    F -->|pickup| G1[Ongkir Rp 0]
    F -->|flat / zone| G2[Tarif Flat atau Zona Aktif]
    F -->|distance| G3[Server Hitung Rute via ORS<br/>Fallback Haversine x1.35 + Margin]
    G3 --> G4{Jarak <= distance_max_km?}
    G4 -->|Melebihi Batas| D1
    G4 -->|Dalam Jangkauan| H[DB Transaction:<br/>Buat Order BC-XXXX & Payment]
    G1 --> H
    G2 --> H

    H --> I{Metode Pembayaran}
    I -->|midtrans_snap| J[MidtransService::createSnapTransaction<br/>Pelanggan Bayar via Snap Popup]
    I -->|qris_manual| K[Tampil Gambar QRIS Toko<br/>Pelanggan Unggah Bukti Bayar]

    J --> L[POST /midtrans/callback<br/>Verifikasi SHA-512 & Gross Amount]
    L -->|settlement / capture| M[Order Lunas & Status: diproses]
    L -->|Signature / Nominal Salah| L1[HTTP 400 + Log Audit]

    K --> N[Status: menunggu_verifikasi<br/>Notifikasi Inbox Admin]
    N --> O{Keputusan Admin}
    O -->|Verifikasi Lunas| M
    O -->|Tolak + Alasan| P[Status: belum_dibayar<br/>Perpanjang Tenggat + Email Pelanggan]
    P --> K

    H -.->|Melewati payment_deadline_at| Q[Scheduler orders:expire-unpaid<br/>Status: kedaluwarsa / dibatalkan]
    M --> R[Rekap Produksi Dapur -> Pengiriman/Pickup<br/>-> Selesai -> Ulasan Pelanggan]
```

### 3.2 Sequence Diagram Midtrans Snap & Webhook Server-to-Server

```mermaid
sequenceDiagram
    autonumber
    actor Customer as Pelanggan (Browser)
    participant App as Checkout / PaymentController
    participant MS as MidtransService
    participant DB as MySQL Database
    participant MT as Midtrans API (Snap)

    Customer->>App: POST /checkout (payment_method = midtrans_snap)
    App->>DB: DB::transaction() buat Order + OrderItems + Payment(pending)
    App->>MS: createSnapTransaction(order)
    MS->>MT: Snap::createTransaction(payload + expiry)
    MT-->>MS: {token, redirect_url}
    MS->>DB: Update payments (snap_token, midtrans_order_id)
    App-->>Customer: Redirect ke /pembayaran/{order}

    Customer->>MT: Konfirmasi bayar di Snap Popup (VA / QRIS / e-Wallet)
    MT-->>Customer: Callback UI (pending / success)

    Note over MT,App: Notifikasi Server-to-Server (tanpa CSRF)
    MT->>App: POST /midtrans/callback (JSON payload + signature_key)
    App->>DB: Insert payment_notification_logs (status: received)
    App->>MS: verifyWebhookSignature(payload, signature_key)
    alt Signature SHA-512 Tidak Valid
        App->>DB: Update log (signature_failed)
        App-->>MT: 400 Invalid signature
    else Signature Valid
        App->>DB: Cari Payment & cek gross_amount == payment.amount
        alt Nominal Tidak Cocok
            App->>DB: Update log (amount_mismatch)
            App-->>MT: 400 Amount mismatch
        else Sudah Final (selain settlement -> refund)
            App->>DB: Update log (already_processed)
            App-->>MT: 200 Already processed
        else Valid & Siap Diproses
            App->>DB: lockForUpdate() Payment & Order<br/>Update payment_status = lunas, order_status = diproses<br/>Catat OrderLog & Log (processed)
            App-->>MT: 200 OK
        end
    end
```

### 3.3 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ USER_ADDRESSES : "memiliki"
    USERS ||--o| CARTS : "memiliki"
    USERS ||--o{ ORDERS : "memesan"
    USERS ||--o{ REVIEWS : "menulis"
    USERS ||--o{ USER_NOTIFICATIONS : "menerima"
    USERS ||--o{ GOSEND_CALIBRATIONS : "mencatat"

    CATEGORIES ||--o{ PRODUCTS : "mengelompokkan"
    PRODUCTS ||--o{ PRODUCT_VARIANTS : "memiliki"
    PRODUCTS ||--o{ PRODUCT_IMAGES : "memiliki"

    CARTS ||--o{ CART_ITEMS : "berisi"
    PRODUCTS ||--o{ CART_ITEMS : "dirujuk"
    PRODUCT_VARIANTS ||--o{ CART_ITEMS : "dipilih"

    PICKUP_LOCATIONS ||--o{ ORDERS : "lokasi_ambil"
    SHIPPING_ZONES ||--o{ ORDERS : "zona_kirim"

    ORDERS ||--o{ ORDER_ITEMS : "terdiri_dari"
    ORDERS ||--o{ ORDER_LOGS : "mencatat"
    ORDERS ||--o{ PAYMENTS : "dibayar_via"
    ORDERS ||--o| REVIEWS : "diulas"

    PAYMENTS ||--o{ PAYMENT_NOTIFICATION_LOGS : "diaudit_oleh"

    STORE_SETTINGS {
        bigint id PK
        string store_name
        decimal store_latitude
        decimal store_longitude
        int preorder_min_days
        int daily_quota
        string shipping_method
        bigint flat_shipping_fee
        decimal distance_base_km
        bigint distance_base_fee
        bigint distance_per_km_fee
        int safety_margin_percentage
        int shipping_rounding
        int payment_timeout_minutes
    }

    HOLIDAYS {
        bigint id PK
        date date
        string reason
    }

    NOTIFICATION_TEMPLATES {
        bigint id PK
        string event_key
        string title
        text body
    }

    USERS {
        bigint id PK
        string customer_code UK
        string name
        string email UK
        string role
        boolean is_active
    }

    ORDERS {
        bigint id PK
        string order_number UK
        bigint user_id FK
        string delivery_type
        bigint pickup_location_id FK
        bigint shipping_zone_id FK
        date scheduled_date
        string scheduled_time_slot
        bigint subtotal
        bigint shipping_fee
        bigint total_amount
        string order_status
        string payment_status
        timestamp payment_deadline_at
    }

    PAYMENTS {
        bigint id PK
        bigint order_id FK
        string gateway
        string midtrans_order_id UK
        string snap_token
        string proof_path
        bigint amount
        string status
        bigint verified_by FK
    }

    PAYMENT_NOTIFICATION_LOGS {
        bigint id PK
        bigint payment_id FK
        bigint order_id FK
        string midtrans_order_id
        string transaction_status
        bigint gross_amount
        string processing_status
    }
```

### 3.4 State Diagram Siklus Hidup Pesanan & Pembayaran

```mermaid
stateDiagram-v2
    [*] --> menunggu_pembayaran : Checkout dibuat (payment_status = belum_dibayar)

    state menunggu_pembayaran {
        [*] --> belum_dibayar
        belum_dibayar --> menunggu_verifikasi : Pelanggan unggah bukti QRIS
        menunggu_verifikasi --> belum_dibayar : Admin tolak bukti + alasan
    }

    menunggu_pembayaran --> kedaluwarsa : Melewati payment_deadline_at (auto_cancel_status = kedaluwarsa)
    menunggu_pembayaran --> dibatalkan : Batal oleh Pelanggan / Admin / Timeout (auto_cancel_status = dibatalkan)
    menunggu_pembayaran --> diproses : Midtrans settlement/capture OR Admin verifikasi QRIS Lunas

    diproses --> dikemas : Admin update status produksi
    dikemas --> dalam_pengiriman : Delivery (Admin input kurir & status)
    dikemas --> siap_diambil : Pickup (Pesanan siap di lokasi)

    dalam_pengiriman --> sampai_tujuan : Kurir tiba + foto bukti serah terima
    siap_diambil --> sudah_diambil : Pelanggan mengambil pesanan

    sampai_tujuan --> [*] : Pesanan selesai (bisa beri ulasan)
    sudah_diambil --> [*] : Pesanan selesai (bisa beri ulasan)
    dibatalkan --> [*]
    kedaluwarsa --> [*]
```

---

## 4. Aturan Bisnis Inti & Mekanisme Keamanan

- **Pengecualian & Keamanan Webhook Midtrans:**
  - Route `POST /midtrans/callback` dikecualikan dari CSRF di `bootstrap/app.php`.
  - Verifikasi signature wajib: `hash('sha512', order_id . status_code . gross_amount . server_key)` dibandingkan dengan `hash_equals()`.
  - Validasi nominal (`gross_amount` harus persis sama dengan `payments.amount`), transaksi `fraud_status === 'challenge'` tidak langsung melunasi pesanan, status final (`settlement`, `expire`, `cancel`, `failure`, `refund`) bersifat idempoten (tidak ditimpa ulang kecuali `settlement -> refund`), dan seluruh payload dicatat di tabel `payment_notification_logs`.
- **Anti-Race Condition & Anti-Manipulasi Client:**
  - Kalkulasi harga item, ketersediaan varian, cek kuota harian, pembuatan nomor `BC-XXXX`, serta pembaruan webhook memakai `DB::transaction()` dengan `lockForUpdate()`.
  - Ongkos kirim jarak dihitung ulang sepenuhnya di server (`CheckoutController::store` → `OpenRouteService::getDrivingRoute` + `StoreSetting::calculateShippingFee`); input jarak atau biaya dari sisi browser diabaikan.
- **Proteksi Akses (Authorization & IDOR):**
  - Rute `/admin/*` dilindungi `auth` + `AdminMiddleware` (`role === 'admin'` dan `is_active === true`).
  - Rute pelanggan memakai middleware `active` (`EnsureActiveUser`); seluruh operasi cart item, checkout, pembayaran, dan detail pesanan memeriksa kepemilikan `user_id === Auth::id()` (mengembalikan `403` jika tidak cocok).
  - Rute login, daftar, checkout, upload bukti bayar, geocoding, dan cek status dilengkapi `throttle` rate-limiter.

---

## 5. Instalasi & Menjalankan Lokal

### Prasyarat
- PHP `^8.3` + ekstensi standar Laravel (`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`/`exif`)
- Composer & Node.js + NPM
- MySQL 8

### Langkah Instalasi

```bash
# 1. Instal dependensi PHP, buat .env, generate APP_KEY, migrasi DB, instal NPM & build aset
composer setup

# Atau langkah manual:
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan storage:link
```

### Menjalankan Aplikasi (3 Proses)

```bash
# Cara cepat (menjalankan php artisan serve, queue:listen, & vite secara paralel):
composer dev

# Atau jalankan terpisah:
php artisan serve
php artisan queue:work
php artisan schedule:work   # Wajib agar orders:expire-unpaid berjalan tiap menit
```

---

## 6. Konfigurasi Environment (`.env`)

| Variabel | Fungsi & Catatan |
|---|---|
| `APP_URL` | URL publik aplikasi (penting untuk tautan email verifikasi, reset password, dan callback) |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Kredensial MySQL 8 |
| `QUEUE_CONNECTION` | Gunakan `database` agar pengiriman email & notifikasi berjalan di background |
| `MAIL_SCHEME`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Konfigurasi SMTP (contoh `.env.example`: `smtp`, `smtp.gmail.com`, port `587`) |
| `MIDTRANS_IS_PRODUCTION` | `false` untuk Sandbox, `true` untuk Production |
| `MIDTRANS_MERCHANT_ID`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_SERVER_KEY` | Kredensial Midtrans Snap & verifikasi webhook |
| `ORS_API_KEY`, `ORS_TIMEOUT` | API key OpenRouteService (default timeout `5` detik; jika kosong otomatis fallback ke Haversine × 1.35) |
| `GOOGLE_MAPS_API_KEY` | API key Google Maps (Opsional: mengaktifkan Places Autocomplete, Interactive Pinpoint Picker, & Geocoding saat checkout) |

---

## 7. Pengujian & Standar Kualitas Kode

Suite pengujian menggunakan **SQLite `:memory:`**, `MAIL_MAILER=array`, dan `QUEUE_CONNECTION=sync` sesuai `phpunit.xml`.

```bash
# Menjalankan seluruh automated test suite (PHPUnit)
composer test
# atau:
php artisan test

# Memeriksa & merapikan format kode sesuai standar Laravel Pint
./vendor/bin/pint --test
# atau (Windows PowerShell):
.\vendor\bin\pint.bat --dirty --test

# Build aset frontend produksi
npm run build
```

Cakupan test di `tests/Feature/`:
- `StorefrontAndCatalogTest.php`: beranda, katalog, filter kategori/K3Mart, detail produk.
- `AuthAndVerificationTest.php`: register, login, verifikasi email signed URL, reset password, penggabungan cart tamu.
- `CartAndCheckoutShippingTest.php` & `CartEdgeCaseTest.php`: CRUD keranjang, batas kuantitas, seleksi item, anti-IDOR (`403`), validasi H-1, hari tutup, libur, kuota harian, serta 4 mode ongkir (termasuk anti-manipulasi jarak).
- `ZeroCostMapsAndShippingTest.php`: geocoding, reverse-geocoding, OpenRouteService caching & Haversine fallback, kalibrasi GoSend, alamat tersimpan.
- `OrderAndMidtransPaymentTest.php` & `MidtransCallbackGuardTest.php`: upload bukti QRIS, penolakan/verifikasi admin, kedaluwarsa otomatis, webhook Midtrans (validasi signature SHA-512, nominal mismatch, challenge, idempotensi), pembatalan, dan ulasan.
- `AdminPanelTest.php`: guard middleware admin, pengelolaan order, rekap produksi CSV, produk, ulasan, pelanggan, dan pengaturan toko.

---

## 8. Checklist Rilis Produksi

1. Set `APP_ENV=production`, `APP_DEBUG=false`, dan `APP_URL` ke domain HTTPS aktif.
2. Jalankan migrasi & optimasi cache:
   ```bash
   php artisan migrate --force
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   npm run build
   ```
3. Isi kredensial produksi pada `.env`: SMTP valid, `MIDTRANS_IS_PRODUCTION=true` + Server/Client Key produksi, serta `ORS_API_KEY`.
4. Daftarkan URL Notification Webhook `https://<domain-anda>/midtrans/callback` pada Dashboard Midtrans (MAP).
5. Pastikan proses **Queue Worker** (`php artisan queue:work --tries=3`) dan **Cron Scheduler** (`* * * * * php /path/artisan schedule:run >> /dev/null 2>&1`) aktif di server agar job email dan command `orders:expire-unpaid` berjalan otomatis.
6. Pastikan direktori `storage/` dan `bootstrap/cache/` memiliki izin tulis bagi web server, serta jadwalkan backup database MySQL secara berkala.
