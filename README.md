# RentCar — Sistem Informasi Rental Mobil

Aplikasi web rental mobil berbasis **Laravel 13** untuk keperluan demo/portfolio. Mendukung tiga role — **customer, staff, dan admin** — dengan alur sewa menyeluruh dari katalog, booking, pembayaran, serah terima, hingga pengembalian dan denda.

**Live demo:** https://rent-car-lake-eight.vercel.app

---

## Latar Belakang

Rental mobil konvensional masih banyak mengandalkan reservasi manual lewat WhatsApp atau telepon — pelanggan harus menanyakan ketersediaan satu per satu, pembayaran sering tidak tercatat dengan rapi, dan jadwal armada rawan bentrok. Aplikasi ini dibuat untuk mendigitalkan proses tersebut secara menyeluruh: pelanggan bisa memesan sendiri kapan saja, pembayaran diverifikasi admin, dan seluruh riwayat (booking, serah terima, denda, ulasan) tercatat dalam satu sistem yang rapi.

Selain itu, aplikasi ini juga dirancang sebagai studi kasus penerapan **role-based access control** (tiga role dengan wewenang berbeda), **audit trail** untuk aksi administratif, serta **deployment modern** di serverless (Vercel) dengan database terkelola (Supabase).

---

## Tech Stack

| Layer | Teknologi |
|---|---|
| Backend | PHP 8.4, Laravel 13 |
| Database | PostgreSQL (Supabase) — produksi, MySQL/SQLite — lokal & testing |
| Frontend | Blade, Tailwind CSS (CDN), Lucide Icons, vanilla JS |
| Storage | Laravel Storage (`public` disk) untuk bukti bayar & foto armada |
| Deployment | Vercel (`vercel-php` runtime) + Vercel Cron |
| Testing | PHPUnit 12 — 60 test, 353 assertions |

---

## Fitur per Role

### Customer
- Jelajahi katalog mobil dengan filter kategori, pencarian, dan cek ketersediaan tanggal
- Booking mobil dengan perhitungan harga otomatis (per hari + biaya antar-jemput)
- Pembayaran via Transfer Bank / QRIS dengan upload bukti (gambar/PDF)
- Lacak status booking real-time: pending → confirmed → ongoing → completed
- Ajukan pengembalian mobil dengan catatan kondisi & odometer
- Bayar denda keterlambatan jika ada
- Beri ulasan & rating setelah rental selesai
- Notifikasi in-app untuk setiap perubahan status

### Staff
- Dashboard operasional harian
- Verifikasi pembayaran masuk
- Proses serah terima (handover) dan pengembalian kendaraan
- Catat kondisi kendaraan, odometer, dan bahan bakar saat serah terima
- Lapor masalah armada (mobil butuh servis) ke admin

### Admin
- Kelola data master: mobil (+ galeri foto & dokumen legalitas STNK/pajak/asuransi/servis), kategori, driver, zona antar-jemput
- Konfirmasi, reschedule (dengan anti-konflik jadwal), dan batalkan booking
- Verifikasi / tolak pembayaran dan pelunasan denda
- Manajemen akun: tambah user, atur role, blacklist customer bermasalah
- **Moderasi ulasan**: tampilkan/sembunyikan ulasan, pilih maksimal 6 ulasan unggulan untuk beranda
- Laporan keuangan & operasional (pendapatan, deposit ditahan, piutang denda) + activity log audit trail
- Pengaturan sistem: biaya denda, denda per hari, info kontak & perusahaan

---

## Alur Bisnis Utama

### 1. Sewa → Bayar → Pakai → Kembali

```
Customer booking (pending)
    → Admin/staff konfirmasi (confirmed)
    → Customer upload bukti bayar → diverifikasi (verified)
    → Handover: mobil diserahkan, status ongoing
    → Customer ajukan pengembalian
    → Staff/admin input kondisi akhir → completed
    → Jika terlambat: denda otomatis dihitung (Rp100.000/hari)
    → Customer bisa ulas setelah selesai
```

### 2. Aturan penting yang ditegakkan sistem

- **Anti double-booking** — tanggal yang bertabrakan ditolak saat booking maupun reschedule
- **Auto-expire** — booking pending yang lewat deadline pembayaran otomatis dibatalkan (via cron harian jam 07:00 WIB)
- **Reschedule aman** — tanggal baru dihitung ulang harganya; ditolak jika pembayaran sudah diverifikasi dan total berubah
- **Blacklist** — customer bermasalah diblokir dari booking baru
- **Dokumen armada** — STNK, pajak, asuransi, dan jadwal servis dipantau; yang expired diberi tanda peringatan
- **Audit trail** — aksi penting admin (verifikasi, reschedule, moderasi ulasan, dll) tercatat di activity log

---

## Setup Lokal

**Prerequisites:** PHP 8.4+, Composer, Node.js, database (MySQL atau PostgreSQL)

```bash
# 1. Clone & install dependencies
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate

# 3. Database — sesuaikan DB_* di .env, lalu:
php artisan migrate --seed   # seed sekaligus data demo (armada, user, booking)

# 4. Storage untuk upload
php artisan storage:link

# 5. Jalankan (terminal terpisah)
php artisan serve     # backend → http://127.0.0.1:8000
npm run dev           # frontend assets (opsional, Tailwind CDN tetap jalan)
```

Akun demo hasil seeder tersedia untuk tiga role utama:

| Role | Email | Password |
|---|---|---|
| Admin | `admin@rentcar.com` | `admin123` |
| Staff | `staff@rentcar.com` | `staff123` |
| Customer 1 | `fio@gmail.com` | `password123` |
| Customer 2 | `rizki@gmail.com` | `password123` |

Akun customer lain (`rizki`, `budi.santoso`, `siti.nur`, `dewi.lestari`, `hendra.wijaya` @gmail.com) tersedia dengan password `password123`. Daftar lengkap ada di `database/seeders/UserSeeder.php`.

---

## Testing

```bash
php artisan test          # 60 test — pakai sqlite in-memory, tanpa DB eksternal
php artisan test --filter=RentalFlowTest   # contoh filter per file
```

Test mencakup: alur rental end-to-end, pembayaran, pengembalian & denda, blacklist, reschedule, activity log, moderasi ulasan, dan smoke test semua route.

---

## Deployment (Vercel + Supabase)

Produksi berjalan di Vercel dengan runtime `vercel-php`, database PostgreSQL di Supabase, region `sin1`.

```bash
# Setelah push ke GitHub, Vercel auto-deploy.
# Build: npm ci && npm run build | Output: public/ | Entry: api/index.php
```

**Yang perlu diset manual di Vercel:**

| Item | Keterangan |
|---|---|
| `DB_*` | Kredensial Supabase (pooler connection string) |
| `APP_KEY`, `APP_URL` | Generate via `php artisan key:generate` |
| `MAIL_*` | SMTP untuk notifikasi email (saat ini notifikasi utama via database/in-app) |
| `CRON_SECRET` | Secret untuk endpoint `/cron/bookings-expire` |

**Cron:** `vercel.json` menjadwalkan `GET /cron/bookings-expire?key=<CRON_SECRET>` harian (`0 0 * * *` ≈ 07:00 WIB) untuk auto-expire booking pending. Isi `path` di `vercel.json` dengan nilai `CRON_SECRET` yang sama.

**Migrasi production:**

```bash
# Set .env sementara ke kredensial Supabase production, lalu:
php artisan migrate --force
# Kembalikan .env ke konfigurasi lokal
```

> Catatan: project ini sempat memakai dua database Supabase berbeda (`postgres` untuk live, `postgress` untuk lokal). Selalu pastikan `migrate --force` dijalankan ke database yang benar.

---

## Struktur Penting

```
app/Http/Controllers/
├── Admin/        # dashboard, rental, payment, fine, car, user, review, report, dll
├── Customer/     # dashboard, rental, payment, return, review, fine
├── Staff/        # dashboard operasional
└── *.php         # homepage, katalog publik, auth, profil, notifikasi

resources/views/
├── homepage.blade.php      # landing page (dark editorial theme)
├── layouts/dashboard.blade.php  # shell dashboard semua role
├── admin/  customer/  staff/    # halaman per role
└── components/               # navbar, footer, car-card, dark-theme

routes/web.php          # semua route web (role middleware per grup)
vercel.json             # konfigurasi deploy + cron
api/index.php           # entry point Vercel PHP runtime
```

**Desain:** tema dark "ops console" — palet `ink` + aksen sky, font Space Grotesk (display) + Inter (body). Halaman cetak (invoice, laporan print) sengaja tetap terang.

---

## Public API (Read-Only)

Semua endpoint di bawah ini bersifat **read-only (`GET`)** tanpa autentikasi, dengan rate limit `60 request/menit` (`throttle:60,1`) dan format response JSON `{"data": ...}`.

| Endpoint | Deskripsi | Parameter Query |
| --- | --- | --- |
| `GET /api/cars` | Daftar mobil tersedia (`status = available`) | `category_id`, `search`, `min_price`, `max_price`, `sort` (`price_asc`\|`price_desc`\|`newest`), `per_page` (default `12`, max `50`) |
| `GET /api/cars/{id}` | Detail mobil tersedia + galeri & maks 10 ulasan terlihat | - |
| `GET /api/categories` | Daftar kategori mobil | - |
| `GET /api/reviews` | Daftar ulasan publik (`is_visible = true`) | `rating` (`1`-`5`), `car_id`, `per_page` |
| `GET /api/settings/public` | Informasi publik (jam operasional, rekening bank, QRIS, denda/hari) | - |

Contoh response `GET /api/cars`:

```json
{
  "data": [
    {
      "id": 1,
      "brand": "Toyota",
      "name": "Avanza",
      "plate_number": "B 1234 ABC",
      "category": { "id": 1, "name": "MPV" },
      "price_per_day": 350000,
      "year": 2023,
      "transmission": "automatic",
      "seats": 7,
      "image_url": "https://.../storage/cars/avanza.jpg",
      "rating_avg": 4.8,
      "reviews_count": 5
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 12,
    "total": 8
  }
}
```
