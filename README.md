# 📦 Sistem Inventaris Barang
**PHP + MySQL | v1.0.0**

---

## 🚀 Cara Instalasi

### Persyaratan
- PHP 7.4 atau lebih baru
- MySQL 5.7 / MariaDB 10.3 atau lebih baru
- Web Server: Apache / Nginx / XAMPP / Laragon

---

### Langkah Instalasi

**1. Copy folder ke web server**
```
Letakkan folder `inventaris/` di:
- XAMPP: C:/xampp/htdocs/inventaris/
- Laragon: C:/laragon/www/inventaris/
- Linux: /var/www/html/inventaris/
```

**2. Import database**
```
- Buka phpMyAdmin
- Buat database baru: db_inventaris
- Import file: database.sql
```

**3. Konfigurasi koneksi**
Edit file `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // username MySQL kamu
define('DB_PASS', '');            // password MySQL kamu
define('DB_NAME', 'db_inventaris');
define('BASE_URL', 'http://localhost/inventaris/');
```

**4. Buat folder upload**
```
Pastikan folder assets/img/ dapat ditulis (writable):
chmod 755 assets/img/
```

**5. Akses aplikasi**
```
http://localhost/inventaris/
```

---

## 🔑 Login Default

| Username | Password | Role  |
|----------|----------|-------|
| admin    | admin123 | Admin |

> ⚠️ **Segera ganti password setelah login pertama!**

---

## 📁 Struktur Folder

```
inventaris/
├── index.php              # Dashboard
├── login.php              # Halaman login
├── logout.php             # Logout
├── database.sql           # Schema + seed database
├── .htaccess              # Keamanan Apache
├── includes/
│   ├── config.php         # Konfigurasi & koneksi DB
│   ├── header.php         # Template header + sidebar
│   └── footer.php         # Template footer + scripts
├── pages/
│   ├── barang.php         # CRUD Barang ⭐
│   ├── kategori.php       # Master Kategori
│   ├── supplier.php       # Master Supplier
│   ├── satuan.php         # Master Satuan
│   ├── lokasi.php         # Master Lokasi/Rak
│   ├── stok_masuk.php     # Transaksi Stok Masuk
│   ├── stok_keluar.php    # Transaksi Stok Keluar
│   ├── history.php        # History Transaksi
│   ├── notifikasi.php     # Alert Stok Menipis
│   ├── laporan.php        # Laporan + Export CSV
│   ├── import.php         # Import dari Excel/CSV
│   ├── barcode.php        # Generator Barcode
│   ├── users.php          # Manajemen User
│   ├── log.php            # Activity Log
│   └── profile.php        # Profil User
├── api/
│   └── transaksi.php      # API endpoint
└── assets/
    ├── css/               # CSS custom (opsional)
    ├── js/                # JS custom (opsional)
    └── img/               # Upload foto barang
```

---

## ✅ Fitur Lengkap

| Fitur | Status |
|-------|--------|
| CRUD Barang (tambah, edit, hapus, cari) | ✅ |
| Master: Kategori, Supplier, Satuan, Lokasi | ✅ |
| Stok Masuk (dengan update harga beli) | ✅ |
| Stok Keluar (validasi stok cukup) | ✅ |
| Notifikasi Stok Habis & Menipis | ✅ |
| Barcode Generator + Print | ✅ |
| Laporan Stok / Masuk / Keluar | ✅ |
| Export CSV | ✅ |
| Import dari CSV | ✅ |
| Multi User (Admin / Gudang / Viewer) | ✅ |
| History & Activity Log | ✅ |
| Dashboard dengan statistik | ✅ |
| Responsif (mobile-friendly) | ✅ |

---

## 👥 Role Pengguna

| Role    | Akses                                      |
|---------|--------------------------------------------|
| Admin   | Semua fitur + manajemen user + activity log |
| Gudang  | CRUD barang + transaksi masuk/keluar        |
| Viewer  | Lihat data saja (read-only)                 |

---

## 🛠️ Library yang Digunakan

- **Bootstrap 5.3** – UI framework
- **Bootstrap Icons** – Icon set
- **DataTables** – Tabel interaktif dengan pencarian & paginasi
- **SweetAlert2** – Dialog konfirmasi & notifikasi
- **Select2** – Dropdown dengan pencarian
- **JsBarcode** – Generator barcode

Semua library dimuat via CDN (tidak perlu install npm/composer untuk fitur dasar).

---

## 📝 Catatan

- Data CRUD dikosongkan (tabel `barang`, `kategori`, `supplier`, dll.) sesuai permintaan
- Hanya data user **admin** dan **satuan default** yang diisi otomatis
- Untuk import Excel format `.xlsx`, install PhpSpreadsheet via Composer:
  ```
  composer require phpoffice/phpspreadsheet
  ```
  (Format CSV sudah bisa digunakan tanpa Composer)

---

**© 2025 Sistem Inventaris Barang**
