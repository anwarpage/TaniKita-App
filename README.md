# TaniKita — Omnichannel Fresh Store & Kebutuhan Dapur

Aplikasi web **Laravel 13 + Blade + Tailwind CSS + Alpine.js + MySQL + Midtrans (QRIS/VA/E-Wallet)** dengan konsep *Neighborhood Fresh Minimarket + Online Store* (terinspirasi dari Segari & Blibli Ranch Market).

## Fitur Utama
- **Multi-Cabang Omnichannel:** Pilih cabang TaniKita Store terdekat (stok & ongkir menyesuaikan cabang).
- **Katalog 3 Lapis Produk:** Segar Harian (40%), Kebutuhan Dapur (30%), Siap Masak & Private Label TaniKita (30%).
- **Tebus Segar Sore (Zero-Waste Flash Sale):** Promo diskon harian untuk menekan *food waste*.
- **Click & Collect & Slot Delivery:** Pilih antar cepat/slot jam atau **Ambil di Toko (Rp 0)**.
- **Pembayaran Midtrans:** Mendukung **QRIS, GoPay, ShopeePay, Virtual Account (BCA/BNI/BRI/Mandiri)** + endpoint webhook `/midtrans/webhook` terverifikasi SHA-512 (dilengkapi mode simulasi saat API Key belum diisi).
- **Kotak Panen Mingguan:** Paket langganan bahan segar rutin.
- **Dashboard Admin Store (`/admin`):** Pantau omzet, proses status pesanan, atur stok per cabang & toggle Tebus Segar Sore, serta tambah produk baru.

## Cara Menjalankan di Lokal (Laragon / XAMPP)

1. **Aktifkan MySQL** di Laragon/XAMPP lalu buat database `tanikita`.
2. **Atur file `.env`**:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=tanikita
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   *(Secara default saat ini `.env` diarahkan ke SQLite agar bisa langsung dicoba bahkan sebelum MySQL dinyalakan.)*
3. **Isi API Key Midtrans Sandbox** (dari [dashboard.sandbox.midtrans.com](https://dashboard.sandbox.midtrans.com)):
   ```env
   MIDTRANS_MERCHANT_ID=Gxxxxxxxxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxxxxx
   MIDTRANS_SERVER_KEY=SB-Mid-server-xxxxxx
   MIDTRANS_IS_PRODUCTION=false
   ```
4. **Migrasi & Seed Database:**
   ```bash
   php artisan migrate:fresh --seed
   ```
5. **Jalankan Aplikasi:**
   ```bash
   npm run build
   php artisan serve
   ```
   Buka `http://localhost:8000`.

## Akun Demo (Hasil Seeder)
- **Admin Toko:** `admin@tanikita.id` / `password`
- **Pelanggan:** `pelanggan@tanikita.id` / `password`
