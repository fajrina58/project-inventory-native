# 📚 Kala & Kata — Inventory Management System (Pertemuan 4: PHP Native + PDO)

Aplikasi **Inventory Management System** berbasis **PHP Native + PDO** yang dibangun sesuai materi dan checklist **Pertemuan 4**.

---

## ✨ Fitur & Business Rules
- **Relational Database (`database/schema.sql`):** Tabel `users`, `categories`, `suppliers`, `products` (kolom `sku` unik), `product_suppliers` (many-to-many), dan `stock_movements` dengan foreign key `ON UPDATE CASCADE ON DELETE RESTRICT`.
- **Keamanan Aplikasi:**
  - Seluruh query menggunakan **PDO Prepared Statement** (tanpa string concatenation dari input user).
  - Output HTML di-escape dengan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` (`helpers/escape.php`).
  - Password disimpan dalam bentuk hash (`password_hash` / `password_verify`) dan `session_regenerate_id(true)` saat login.
  - Validasi input server-side (`helpers/validation.php`): SKU unik, harga dan stok tidak boleh negatif.
- **Autentikasi & Role Authorization:**
  - **Admin:** Melihat dashboard, mengelola produk (CRUD), dan mencatat transaksi stok.
  - **Staff:** Melihat dashboard/daftar produk dan mencatat transaksi stok (akses tambah/edit/hapus produk diblokir di server dengan `403 Forbidden`).
- **Search, Filter, Sorting & Pagination:** Pencarian berdasarkan nama produk atau SKU, filter kategori, sorting allowlist (`name`, `price`, `stock`, `created_at`), dan pagination `LIMIT / OFFSET` yang mempertahankan parameter filter.
- **Transaksi Stok (`IN` / `OUT`):** Menggunakan `beginTransaction()`, `SELECT ... FOR UPDATE`, `commit()`, dan `rollBack()` agar stok selalu konsisten dan tidak pernah negatif. Produk yang sudah memiliki histori transaksi tidak dapat dihapus.
- **Dashboard Laporan Agregat:** Menampilkan total produk, nilai inventory (`SUM(stock * price)`), produk stok rendah, total barang masuk/keluar, serta laporan stok per produk.

---

## 📁 Struktur Folder
```text
├── config/database.php       # Koneksi PDO ke MySQL
├── database/schema.sql       # Schema tabel + foreign key + data awal
├── helpers/
│   ├── auth.php              # Session, login guard, dan role check
│   ├── escape.php            # Helper output escaping & format rupiah
│   └── validation.php        # Validasi input produk (syntactic & semantic)
├── public/
│   ├── index.php             # Redirect ke dashboard / login
│   ├── login.php             # Halaman login
│   ├── logout.php            # Proses logout
│   ├── dashboard.php         # Ringkasan & laporan agregat inventory
│   ├── products/             # CRUD produk (index, create, edit, delete)
│   └── stock/index.php       # Transaksi barang masuk/keluar & riwayat
└── views/
    ├── header.php            # Layout header & navigasi
    └── footer.php            # Layout footer
```

---

## 🚀 Cara Menjalankan Proyek

1. **Nyalakan MySQL & Apache** di XAMPP.
2. **Import Database:**
   - Buka **phpMyAdmin** (`http://localhost/phpmyadmin`).
   - Klik tab **Import**, pilih file `database/schema.sql`, lalu klik **Import / Go**.
   - File ini otomatis membuat database `inventory_p4`, seluruh tabel, relasi, dan data awal.
3. **Cek Konfigurasi Database (Opsional):**
   - Pengaturan default ada di `config/database.php` (`host=127.0.0.1`, `dbname=inventory_p4`, `username=root`, `password=''`). Sesuaikan jika MySQL lokal menggunakan password.
4. **Jalankan Server PHP:**
   ```bash
   php -S 127.0.0.1:8081 -t public
   ```
5. **Buka di Browser:**
   Akses **`http://127.0.0.1:8081`** dan login menggunakan akun demo di bawah.

---

## 🔑 Akun Demo
| Role  | Username | Password   | Hak Akses                                      |
| ----- | -------- | ---------- | ---------------------------------------------- |
| Admin | `admin`  | `password` | Kelola produk (CRUD) & catat transaksi stok    |
| Staff | `staff`  | `password` | Lihat produk & catat transaksi barang masuk/keluar |
