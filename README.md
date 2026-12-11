# Inventory Management System — Pertemuan 4 (PHP Native + PDO)

Aplikasi **Inventory Management System** berbasis **PHP Native + PDO** sesuai materi dan checklist **Pertemuan 4**.

## Fitur & Business Rules
- **Relational Database (`database/schema.sql`):** Tabel `users`, `categories`, `suppliers`, `products`, `product_suppliers` (many-to-many), dan `stock_movements` dengan foreign key `ON UPDATE CASCADE ON DELETE RESTRICT`.
- **Keamanan:** Semua query memakai **PDO Prepared Statement**, output HTML di-escape dengan `htmlspecialchars()` (`helpers/escape.php`), password di-hash dengan `password_hash()` / `password_verify()`, dan `session_regenerate_id(true)` saat login.
- **Role Authorization:** `admin` (kelola produk & transaksi) dan `staff` (lihat produk & catat transaksi; akses edit/hapus/tambah produk diblokir dengan `403 Forbidden`).
- **Search, Filter, Sorting, Pagination:** Pencarian nama/SKU, filter kategori, sorting allowlist (`name`, `price`, `stock`, `created_at`), dan pagination `LIMIT/OFFSET`.
- **Transaksi Stok (`IN`/`OUT`):** Menggunakan `beginTransaction()`, `SELECT ... FOR UPDATE`, `commit()`, dan `rollBack()` agar stok tidak pernah negatif. Produk yang memiliki histori stok tidak dapat dihapus.

## Cara Menjalankan
1. Nyalakan **MySQL** di XAMPP.
2. Import file `database/schema.sql` lewat **phpMyAdmin** (`http://localhost/phpmyadmin`) — ini akan otomatis membuat database `inventory_p4`, seluruh tabel, dan data awal.
3. Jalankan server PHP dari dalam folder `pertemuan4-inventory-native`:
   ```powershell
   php -S 127.0.0.1:8081 -t public
   ```
4. Buka **`http://127.0.0.1:8081`** di browser.

## Akun Demo
- **Admin:** username `admin` | password `password`
- **Staff:** username `staff` | password `password`
