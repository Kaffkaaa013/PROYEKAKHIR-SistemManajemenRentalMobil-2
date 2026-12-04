# RentCar — Sistem Informasi Rental Mobil

[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php)](https://php.net)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Supabase-336791?logo=postgresql)](https://supabase.com)
[![Vercel](https://img.shields.io/badge/Vercel-Deploy-000000?logo=vercel)](https://vercel.com)
[![Tests](https://img.shields.io/badge/tests-71%20passing-brightgreen)](#testing)

Aplikasi web rental mobil full-stack berbasis **Laravel 13** — dari katalog armada, pemesanan online, verifikasi pembayaran manual, serah terima unit, pengembalian dengan perhitungan denda otomatis, hingga pelunasan denda dan moderasi ulasan. Tiga role (**Customer, Petugas/Staff, Admin**) dengan wewenang yang tegas dipisah, audit trail untuk aksi administratif, dan deployment serverless modern.

**Live demo:** https://rent-car-lake-eight.vercel.app

---

## Daftar Isi

- [Latar Belakang](#latar-belakang)
- [Tech Stack](#tech-stack)
- [Arsitektur & Struktur Proyek](#arsitektur--struktur-proyek)
- [Role & Hak Akses](#role--hak-akses)
- [Fitur per Role](#fitur-per-role)
- [Alur Bisnis & State Machine](#alur-bisnis--state-machine)
- [Skema Database](#skema-database)
- [Public API](#public-api)
- [Keamanan](#keamanan)
- [Notifikasi](#notifikasi)
- [Setup Lokal](#setup-lokal)
- [Testing](#testing)
- [Deployment](#deployment)
- [Desain UI](#desain-ui)
- [Akun Demo](#akun-demo)
- [Catatan Operasional](#catatan-operasional)

---

## Latar Belakang

Rental mobil konvensional di Indonesia masih banyak mengandalkan reservasi manual lewat WhatsApp atau telepon: pelanggan harus menanyakan ketersediaan unit satu per satu, pembayaran sering tidak tercatat rapi, bukti transfer menyebar di chat pribadi, dan jadwal armada rawan bentrok — terutama saat unit yang seharusnya kembali telat belum diproses.

Aplikasi ini mendigitalkan seluruh rantai tersebut:

- **Pelanggan** memesan sendiri kapan saja — harga, denda, dan syarat dihitung/ditegakkan server-side
- **Petugas** menjalankan operasional harian: verifikasi bayar, serah terima, pengembalian
- **Admin** memegang kendali data master, moderasi konten, keuangan, dan audit trail

Sebagai studi kasus, aplikasi ini juga dirancang untuk menunjukkan penerapan pola enterprise pada skala kecil: **RBAC 3 level**, **optimistic concurrency control** pada penjualan unit, **state machine** booking yang konsisten, **audit logging**, dan **deployment serverless** (Vercel + Supabase).

---

## Tech Stack

| Layer | Teknologi | Keterangan |
|---|---|---|
| Backend | PHP 8.4 · Laravel 13 | Monolith server-rendered (Blade) |
| Database | PostgreSQL 15+ (Supabase) | Produksi; SQLite in-memory untuk testing |
| Frontend | Blade · Tailwind CSS (CDN) · Lucide Icons · vanilla JS | Tanpa SPA framework — ringan & cepat |
| File Storage | Laravel Storage abstraction | `public` disk lokal / **Supabase Storage (S3)** di produksi via `PublicStorageService` |
| Notifikasi | Laravel Notifications | Channel `database` (in-app) + `mail` otomatis aktif jika SMTP valid |
| Deployment | Vercel (`vercel-php@0.8`) + Vercel Cron | Region `sin1`, entry point `api/index.php` |
| Testing | PHPUnit 12 · `RefreshDatabase` | 71 test / 416+ assertions, tanpa DB eksternal |

---

## Arsitektur & Struktur Proyek

```
┌─────────────────────────────────────────────────────────────┐
│                        PRESENTATION                          │
│   Blade views (dark "ops console") + Tailwind CDN + Lucide   │
│   layouts/dashboard.blade.php — shell bersama 3 role         │
└──────────────────────────┬──────────────────────────────────┘
                           │ HTTP (session auth + CSRF)
┌──────────────────────────▼──────────────────────────────────┐
│                     HTTP LAYER                               │
│  routes/web.php  — 105 route, middleware role per grup       │
│  routes/api.php  — 5 endpoint public read-only (JSON)        │
│  Middleware: RoleMiddleware · DisablePageCache · throttle    │
└──────────────────────────┬──────────────────────────────────┘
                           │
┌──────────────────────────▼──────────────────────────────────┐
│                   CONTROLLERS                                │
│  Admin/     — master data, operasional, keuangan, moderasi    │
│  Customer/  — booking, bayar, denda, ulasan, laporan masalah  │
│  Staff/     — dashboard operasional                           │
│  Api/       — resource publik read-only                       │
└──────────────────────────┬──────────────────────────────────┘
                           │
┌──────────────────────────▼──────────────────────────────────┐
│              DOMAIN LAYER (Models + Services)                │
│  Booking (state machine, conflict detection, pricing,        │
│    late-fee calc, expireOverdue)                             │
│  Payment · CarReturn (deposit & fine settlement)             │
│  DeliveryFeeService · PublicStorageService                   │
│  AdminActivityLog · BookingStatusNotification                │
└──────────────────────────┬──────────────────────────────────┘
                           │ Eloquent + Transactions
┌──────────────────────────▼──────────────────────────────────┐
│                   PostgreSQL (Supabase)                      │
│   bookings · payments · returns · cars · drivers · reviews   │
│   car_reports · delivery_zones · settings · notifications    │
│   admin_activity_logs                                        │
└─────────────────────────────────────────────────────────────┘
```

### Pohon direktori penting

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/          # Dashboard, Rental, Payment, Fine, Car,
│   │   │                   # Category, Driver, User, Review, Report,
│   │   │                   # CarReport, Setting, ActivityLog
│   │   ├── Customer/       # Dashboard, Rental, Payment, Fine,
│   │   │                   # Review, CarReport, Return
│   │   ├── Staff/          # Dashboard operasional
│   │   ├── Api/            # CarController, CategoryController,
│   │   │                   # ReviewController, SettingController
│   │   └── *.php           # Homepage, CarCatalog, Auth, Profile,
│   │                       # EmailVerification, Notification
│   └── Middleware/         # RoleMiddleware, DisablePageCache
├── Models/                 # 12 model domain (lihat Skema Database)
├── Notifications/          # BookingStatusNotification (database + mail)
└── Services/               # DeliveryFeeService, PublicStorageService

resources/views/
├── homepage.blade.php          # Landing (dark editorial, search, stats, testimonial)
├── layouts/dashboard.blade.php # Shell dashboard + navigasi per role
├── auth/                       # login, register, forgot/reset, verify-email
├── admin|customer|staff/       # halaman per role
├── cars/  invoices/  notifications/  legal/  components/
└── errors/                     # 403/404/500 custom dark theme

database/
├── migrations/    # 20+ migrasi (users → admin_activity_logs)
└── seeders/       # User, CarCategory, Car, CarImage, Driver,
                   # Booking, Payment, Return, Review (data demo kaya)

routes/
├── web.php         # seluruh route web + grouping middleware role
├── api.php         # public read-only API
└── console.php     # command bookings:expire + storage:sync-to-s3

tests/Feature/      # 9 file test — flow bisnis, RBAC, audit, smoke route
```

---

## Role & Hak Akses

Akses ditegakkan **di server** oleh `RoleMiddleware` (`role:admin`, `role:admin,staff`, `role:customer`) — bukan sekadar menyembunyikan menu. Setiap endpoint customer juga memverifikasi **kepemilikan data** (`$booking->user_id !== $user->id → 403`) untuk mencegah IDOR.

| Kemampuan | Customer | Petugas (staff) | Admin |
|---|:-:|:-:|:-:|
| Jelajah katalog & detail mobil | ✅ | ✅ | ✅ |
| Booking mobil (self-drive / with-driver / antar) | ✅ | — | ✅ (atas nama customer) |
| Lihat booking sendiri | ✅ | — | ✅ |
| Verifikasi / tolak pembayaran | — | ✅ | ✅ |
| Serah terima & pengembalian unit | — | ✅ | ✅ |
| Reschedule, ganti unit, batalkan booking | — | ✅ | ✅ |
| Input ongkos antar luar Jabodetabek | — | — | ✅ |
| Ubah status booking manual | — | — | ✅ |
| Bayar pelunasan denda | ✅ | — | verifikasi |
| Beri ulasan (booking completed) | ✅ | — | moderasi |
| Lapor masalah mobil (unit yang disewa) | ✅ | — | ✅ |
| Lapor masalah mobil (unit bebas, pilih langsung) | — | ✅ | ✅ |
| Daftar & selesaikan laporan masalah | — | — | ✅ |
| Kelola mobil, kategori, driver, zona antar | — | — | ✅ |
| Kelola akun user & blacklist | — | — | ✅ |
| Laporan keuangan, activity log, pengaturan | — | — | ✅ |

---

## Fitur per Role

### Customer

- **Katalog interaktif** — filter kategori, pencarian, cek ketersediaan tanggal, rating & jumlah ulasan per unit
- **Booking terpandu** — pilih tanggal (dengan peringatan bentrok), layanan *lepas kunci* / *dengan sopir* / antar-jemput, zona antar, upload bukti bayar
- **Syarat & ketentuan digital** — wajib centang kebijakan privasi + S&K + persetujuan aturan denda; tersimpan `terms_accepted_at`
- **Lacak status real-time** — `pending → confirmed → ongoing → completed` (+ `cancelled`, `overdue` sebagai turunan)
- **Invoice digital** — struk resmi dengan nomor invoice unik (`INV-YYYYMM-#####`), siap cetak/PDF setelah pembayaran terverifikasi
- **Manajemen pembayaran** — upload/ulang bukti transfer/e-wallet, instruksi bank & QRIS dari pengaturan admin
- **Pengembalian & denda** — catat kondisi kendaraan, ajukan pengembalian, bayar denda telat/kerusakan dengan upload bukti
- **Ulasan** — rating bintang + komentar setelah sewa selesai; masuk **antrean moderasi admin** sebelum tampil publik
- **Lapor masalah mobil** — pelanggan dapat melaporkan kerusakan unit yang sedang/selah disewa; unit otomatis `maintenance` dan hilang dari katalog
- **Notifikasi in-app** — lonceng notifikasi untuk setiap perubahan status booking, pembayaran, denda
- **Profil** — data diri, telepon, alamat, ganti password

### Petugas (Staff)

- **Dashboard operasional** — antrean verifikasi pembayaran, unit siap serah terima, sewa berjalan, tunggakan denda, konflik jadwal sopir
- **Verifikasi pembayaran** — setujui/tolak bukti; pesanan tunai dikonfirmasi terpisah dari penerimaan uang
- **Serah terima unit** — input odometer awal, BBM, foto; penugasan sopir; mode "terima tunai & serahkan" untuk pembayaran tunai
- **Pengembalian** — input kondisi aktual, odometer akhir, BBM akhir; sistem menghitung denda telat & kerusakan otomatis
- **Reschedule & reassign** — ubah jadwal (harga dihitung ulang, ditolak jika sudah dibayar & total berubah), ganti unit mobil untuk booking pending/confirmed
- **Lapor masalah armada** — laporkan unit bermasalah yang ditemukan di lapangan; mobil langsung `maintenance`
- **Konfirmasi pembatalan** yang diajukan customer untuk booking ongoing

### Admin

- **Master data armada** — mobil (harga, denda/hari, transmisi, kursi, tahun), kategori, sopir, zona antar-jemput + biaya
- **Dokumen legalitas armada** — STNK, pajak, asuransi, jadwal servis; kedaluwarsa diberi penanda peringatan
- **Booking lanjutan** — buat booking atas nama customer, reschedule, ganti unit (reassign), batalkan dengan alasan, ubah status manual
- **Keuangan** — verifikasi pembayaran, verifikasi pelunasan denda, laporan pendapatan & piutang, ekspor & halaman cetak laporan
- **Moderasi konten** — tampilkan/sembunyikan ulasan, tandai maksimal **6 ulasan unggulan** untuk beranda, kelola laporan masalah armada
- **Manajemen akun** — CRUD user semua role, blacklist customer
- **Audit trail** — `admin_activity_logs` mencatat aksi penting (verifikasi, reschedule, ganti unit, pengaturan, moderasi)
- **Pengaturan sistem** — biaya denda/hari, deposit, biaya sopir, ongkos antar (mode tetap/manual), info perusahaan, rekening bank, QRIS, jam operasional

---

## Alur Bisnis & State Machine

### Status Booking

```
                 ┌──────────┐
                 │ pending  │── expired_at lewat ──→ cancelled (otomatis)
                 └────┬─────┘        atau customer batalkan
        bayar diverifikasi / tunai disetujui admin
                      │
                      ▼
               ┌────────────┐    handover    ┌─────────┐   returnCar   ┌───────────┐
               │ confirmed │───────────────→│ ongoing │─────────────→│ completed │
               └─────┬──────┘               └────┬────┘               └───────────┘
                     │        admin batalkan      │   customer minta batal
                     └──────────────────────────→│   → admin konfirmasi → cancelled
                                                 │   (deposit forfeit jika ongoing)
```

### Detail alur sewa

```
1. CUSTOMER BOOKING
   - Pilih mobil + tanggal → sistem cek overlap di SQL (bukan di browser)
   - Harga dihitung server: hari × harga/hari + sopir + ongkir
   - Wajib: S&K, persetujuan denda, bukti bayar (non-tunai)
   -expired_at = deadline bayar / verifikasi

2. VERIFIKASI (admin/staff)
   - Bukti transfer/e-wallet dicek manual → verified → booking confirmed
   - Pesanan tunai → confirmed tapi payment tetap unpaid sampai serah terima
   - Ongkos antar luar Jabodetabek → admin input nominal dulu (status pending)

3. SERAH TERIMA (admin/staff)
   - Wajib: foto, odometer awal, BBM awal, sopir (jika with-driver)
   - Tunai: "terima pembayaran & serahkan" → payment verified + deposit held
   - Customer dapat notifikasi + bisa konfirmasi/klaim kondisi awal

4. PENGGUNAAN
   - Booking ongoing yang melewati end_date → status turunan "overdue"
   - Unit overdue tetap "menahan" jadwal sampai OVERDUE_HOLD_HOURS
   - Customer bisa catat kondisi, ajukan pembatalan, atau lapor masalah

5. PENGEMBALIAN (admin/staff)
   - Input: tanggal aktual, kondisi, kerusakan, odometer/BBM akhir, foto
   - Denda telat = hari_terlambat × denda_per_hari (dihitung server, ceil per detik)
   - Deposit: direfund / forfeit otomatis terbagi untuk denda
   - Sisa tagihan → fine_amount_due → muncul di menu Denda customer

6. PASCA-SEWA
   - Ulasan (moderasi admin) · invoice final · laporan masalah unit
```

### Aturan yang ditegakkan sistem

| Aturan | Implementasi |
|---|---|
| Anti double-booking | `lockForUpdate()` baris mobil + cek overlap SQL dalam transaksi — race-condition safe |
| Harga & denda server-side | `Booking::calculatePricing()` & `calculateLateFee()` — input client tidak dipercaya |
| Auto-expire booking | `expired_at` + `Booking::expireOverdue()` (lazy di halaman + cron harian) |
| Blokir tunggakan denda | `User::FINE_BLOCK_THRESHOLD` — customer menunggak tidak bisa booking baru |
| Blacklist customer | flag di user → ditolak saat booking |
| Driver conflict | `driverHasConflict()` — sopir tidak bisa double-booking tanggal sama |
| Overdue hold | unit telat tetap terkunci sampai masa tunggu habis |
| Deposit lifecycle | `unpaid → held → refunded / forfeited` dengan `fine_amount_due` akurat |
| Satu ulasan per booking | `firstOrCreate` + `wasRecentlyCreated` — race-safe |
| Ulasan termoderasi | `is_visible=false` default → admin approve via toggle |
| Maks 6 ulasan unggulan | `Admin\ReviewController@toggleFeatured` menegakkan batas |
| Laporan masalah | unit → `maintenance`, keluar katalog; resolve mengembalikan `available` bila tak ada laporan open lain |
| Audit trail | `AdminActivityLog::log()` pada aksi sensitif admin |

---

## Skema Database

20 tabel domain (di luar tabel bawaan Laravel & Supabase Auth):

| Tabel | Isi |
|---|---|
| `users` | Akun semua role + `email_verified_at`, blacklist, telepon/alamat |
| `car_categories` | Kategori armada (MPV, SUV, City Car, dst) |
| `cars` | Unit armada: harga/hari, denda/hari, dokumen legalitas, status (`available`/`maintenance`/`unavailable`), soft delete |
| `car_images` | Galeri foto per mobil |
| `drivers` | Data sopir: SIM, status (`available`/`on_duty`/`inactive`) |
| `bookings` | Inti transaksi: tanggal, harga, deposit, sopir, antar, status, `expired_at`, nomor invoice, S&K timestamps |
| `payments` | Pembayaran per booking: metode, nominal, bukti, status (`pending`/`verified`/`rejected`) |
| `returns` | Pengembalian: kondisi, odometer/BBM akhir, hari telat, denda, status pelunasan denda |
| `reviews` | Ulasan: rating, komentar, `is_visible` (moderasi), `is_featured` (unggulan) |
| `car_reports` | Laporan masalah armada dari customer/petugas + status penyelesaian |
| `delivery_zones` | Zona antar-jemput + tarif per zona |
| `settings` | Key-value konfigurasi global (fee, deposit, bank info, QRIS, jam operasional) |
| `notifications` | Notifikasi in-app Laravel (database channel) |
| `admin_activity_logs` | Audit trail aksi admin |

Relasi kunci: `Booking → User, Car, Driver, Payment (1:1), CarReturn (1:1), Review (1:1)` — booking adalah agregat root yang mengikat seluruh siklus sewa.

---

## Public API

Kelima endpoint di bawah **read-only (`GET`)**, tanpa autentikasi, rate limit `60 request/menit`, response JSON `{"data": ...}`.

| Endpoint | Deskripsi | Parameter Query |
|---|---|---|
| `GET /api/cars` | Daftar mobil `available` + rating | `category_id`, `search`, `min_price`, `max_price`, `sort` (`price_asc`/`price_desc`/`newest`), `per_page` (12, max 50) |
| `GET /api/cars/{id}` | Detail mobil + galeri + maks 10 ulasan terlihat | — |
| `GET /api/categories` | Kategori aktif | — |
| `GET /api/reviews` | Ulasan `is_visible` | `rating` (1–5), `car_id`, `per_page` |
| `GET /api/settings/public` | Info publik: jam operasional, bank, QRIS, denda/hari | — |

Contoh `GET /api/cars`:

```json
{
  "data": [
    {
      "id": 1, "brand": "Toyota", "name": "Avanza",
      "plate_number": "B 1234 ABC",
      "category": { "id": 1, "name": "MPV" },
      "price_per_day": 350000, "year": 2023,
      "transmission": "automatic", "seats": 7,
      "image_url": "https://.../storage/cars/avanza.jpg",
      "rating_avg": 4.8, "reviews_count": 5
    }
  ],
  "meta": { "current_page": 1, "last_page": 1, "per_page": 12, "total": 8 }
}
```

> API sengaja tidak mengekspos data privat (email/telepon user, nominal pembayaran, deposit, data internal). Endpoint tulis tetap lewat web routes dengan session + CSRF — pemisahan yang tepat untuk skala ini.

---

## Keamanan

| Aspek | Implementasi |
|---|---|
| Autentikasi | Session auth Laravel, bcrypt, rate limit login (5x/5 mnt), register (3x/mnt), reset password |
| Otorisasi | `RoleMiddleware` per grup route + cek kepemilikan (`user_id`) di **setiap** endpoint customer |
| CSRF | Middleware `web` default di semua form POST/PUT/PATCH/DELETE |
| Input validation | Validasi inline dengan pesan error Bahasa Indonesia di semua form |
| Upload file | Whitelist `image` + mime `jpg/jpeg/png/webp` + maks 2MB |
| SQL injection | Eloquent parameterized — tidak ada raw query dari input |
| XSS | Blade `{{ }}` escaping; tidak ada output HTML mentah dari user |
| Mass assignment | `$fillable` ketat per model; `Setting` pakai whitelist key eksplisit |
| Session cookie | `SESSION_SECURE_COOKIE` auto-true saat `APP_URL` HTTPS |
| Proxy | `TRUSTED_PROXIES` env-driven (default `*` untuk Vercel) |
| Cron endpoint | `hash_equals` timing-safe + `CRON_SECRET` env |
| Email verification | `MustVerifyEmail` + signed URL + rate limit kirim ulang (tidak wajib untuk booking — mode demo) |
| Audit | `admin_activity_logs` untuk aksi sensitif |

---

## Notifikasi

Satu class `BookingStatusNotification` dipakai untuk semua event. Channel ditentukan dinamis di `via()`:

- **`database` — selalu aktif** → tampil di `/notifications` (in-app, real-time)
- **`mail` — kondisional** → hanya jika `MAIL_MAILER` bukan `log`/`array` **dan** kredensial SMTP valid (bukan placeholder). Kalau SMTP belum diset, notifikasi tetap jalan via in-app tanpa error.

Event yang memicu notifikasi: booking baru, pembayaran diverifikasi/ditolak, pesanan tunai dikonfirmasi, serah terima, pengembalian selesai, denda diterbitkan/terverifikasi, jadwal diubah, unit diganti, pembatalan, laporan masalah, ulasan baru.

---

## Setup Lokal

**Prerequisites:** PHP 8.4+, Composer, Node.js 20+, PostgreSQL atau MySQL

```bash
# 1. Clone & install
git clone <repo-url> && cd ProjectUAS-Kel2-PBWL
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Database — sesuaikan DB_* di .env, lalu:
php artisan migrate --seed   # seed data demo lengkap (armada, user, booking berbagai status)

# 4. Storage untuk upload foto/bukti
php artisan storage:link

# 5. Jalankan (terminal terpisah)
php artisan serve     # → http://127.0.0.1:8000
npm run dev           # opsional — Tailwind CDN sudah cukup
```

### Environment variables penting

| Variable | Fungsi |
|---|---|
| `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database (pgsql produksi / sqlite test) |
| `APP_KEY`, `APP_URL`, `APP_DEBUG` | `APP_DEBUG=false` wajib di produksi |
| `UPLOAD_DISK` | `public` lokal / `s3` untuk Supabase Storage produksi |
| `AWS_*` / `AWS_BUCKET` | Kredensial S3 Supabase Storage (jika `UPLOAD_DISK=s3`) |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD` | SMTP — kosongkan jika belum siap (notifikasi in-app tetap jalan) |
| `CRON_SECRET` | Secret endpoint `/cron/bookings-expire` |
| `TRUSTED_PROXIES` | Daftar proxy tepercaya (kosong/`*` = semua, untuk Vercel) |
| `SESSION_SECURE_COOKIE` | Auto-true jika `APP_URL` HTTPS |

---

## Testing

```bash
php artisan test                              # seluruh suite (sqlite in-memory)
php artisan test --filter=RentalFlowTest      # per file
php artisan test --filter=test_customer_can_book_car_and_prevent_date_conflict
```

**71 test / 416+ assertions** mencakup:

| File | Cakupan |
|---|---|
| `RentalFlowTest` | Booking end-to-end, anti double-booking, verify→handover→return+denda, CRUD master, profil |
| `RentalEnhancementsTest` | Ongkos antar, deposit, reschedule, reassign unit, laporan masalah (customer & staff), sinkronisasi status |
| `BusinessRulesAuditTest` | Aturan bisnis level lanjut: cash payment, fine block, blacklist, dokumen armada, invoice |
| `RoleAndFeatureTest` | RBAC per role, IDOR, review flow + moderasi |
| `OperationalFeaturesTest` | Notifikasi, activity log, driver management |
| `AuthTest` | Login/register/reset/verify email |
| `RouteSmokeTest` | Smoke test semua route GET per role |

---

## Deployment

Produksi: **Vercel** (`vercel-php@0.8.0`, region `sin1`) + **Supabase PostgreSQL** + **Supabase Storage (S3)**.

```bash
# Push ke GitHub → Vercel auto-deploy
# Build: npm ci && npm run build | Output: public/ | Entry: api/index.php
```

**Checklist environment Vercel:**

- `DB_*` → connection string Supabase (pooler)
- `APP_KEY`, `APP_URL=https://...`, `APP_DEBUG=false`
- `UPLOAD_DISK=s3` + kredensial `AWS_*` Supabase Storage
- `CRON_SECRET` → isi juga `path` cron di `vercel.json`
- `MAIL_*` → isi saat SMTP siap (saat ini notifikasi in-app)

**Cron:** `vercel.json` menjadwalkan `GET /cron/bookings-expire?key=<CRON_SECRET>` harian (`0 0 * * *`) untuk auto-cancel booking pending kedaluwarsa. Endpoint ini juga dipanggil lazy dari halaman-halaman utama, jadi sistem tetap konsisten walau cron telat.

**Migrasi production:**

```bash
DB_DATABASE=postgres php artisan migrate --force   # via env override, tanpa ubah .env
```

> **Catatan penting:** project ini pernah memakai dua database Supabase (`postgres` untuk live, `postgress` untuk lokal). Setiap migrasi baru **wajib dijalankan ke keduanya** — pakai env override `DB_DATABASE=postgres` untuk live.

**Storage production:** foto armada & upload user disimpan di Supabase Storage via disk `s3`. Untuk sinkronisasi massal file lama:

```bash
php artisan storage:sync-to-s3   # upload semua storage/app/public → S3
```

---

## Desain UI

Tema dark **"ops console"** yang konsisten di seluruh aplikasi:

- **Palet:** `ink` (near-black biru) + aksen sky `brand`, teks slate
- **Tipografi:** Space Grotesk (display) + Inter (body)
- **Komponen:** kartu `bg-ink-850` border tipis `white/[0.07]`, badge status berwarna per state, icon Lucide
- **Navigasi:** sidebar per role dengan pengelompokan menu (Ringkasan / Operasional / Master)
- **Pengecualian:** halaman cetak (invoice, laporan print) tetap terang untuk hasil cetak yang baik
- **Responsif:** mobile-first, sidebar drawer di layar kecil

---

## Akun Demo

| Role | Email | Password |
|---|---|---|
| Admin | `admin@rentcar.com` | `admin123` |
| Petugas | `staff@rentcar.com` | `staff123` |
| Customer | `fio@gmail.com` | `password123` |
| Customer | `rizki@gmail.com` | `password123` |

5 akun customer tambahan (`budi.santoso`, `siti.nur`, `dewi.lestari`, `hendra.wijaya` @gmail.com) dengan password `password123`. Database demo juga berisi booking dalam berbagai status (ongoing, confirmed, pending, completed+denda, cancelled), ulasan unggulan, dan laporan armada — lihat `database/seeders/`.

---

## Catatan Operasional

- **Dual database** — lokal `postgress`, live `postgres`; migrasi harus ke keduanya (lihat Deployment)
- **SMTP** — saat ini notifikasi utama via in-app; email verification & notifikasi email aktif otomatis begitu SMTP valid diisi
- **Payment gateway** — belum integrasi; verifikasi pembayaran manual oleh admin (arsitektur sudah siap untuk Midtrans/Xendit)
- **Serverless constraint** — Laravel scheduler tidak berjalan di Vercel; `bookings:expire` dipicu via cron endpoint + lazy-expire di controller
- **Review moderation** — ulasan baru `is_visible=false` sampai admin approve; ini disengaja untuk kualitas konten publik

## Roadmap / Pengembangan Lanjut

- Integrasi payment gateway (Midtrans Snap / Xendit) dengan webhook
- API write (booking via API) + autentikasi token (Sanctum) untuk mobile app
- Notifikasi email aktif setelah SMTP production
- Role petugas dengan scope data lebih granular
- Dashboard analytics real-time untuk admin

---

## Lisensi

Project ini dibuat untuk keperluan studi/portfolio — bebas digunakan untuk pembelajaran.
