-- =============================================
-- SISTEM INVENTARIS BARANG
-- Database Schema
-- =============================================

CREATE DATABASE IF NOT EXISTS db_inventaris CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_inventaris;

-- Tabel Users (Multi User)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    role ENUM('admin','gudang','viewer') DEFAULT 'viewer',
    foto VARCHAR(255) DEFAULT NULL,
    last_login DATETIME,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabel Kategori
CREATE TABLE kategori (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    kode VARCHAR(20) UNIQUE NOT NULL,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Supplier
CREATE TABLE supplier (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(150) NOT NULL,
    kode VARCHAR(20) UNIQUE NOT NULL,
    telepon VARCHAR(20),
    email VARCHAR(100),
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Lokasi / Rak
CREATE TABLE lokasi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(100) NOT NULL,
    kode VARCHAR(20) UNIQUE NOT NULL,
    deskripsi VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Satuan
CREATE TABLE satuan (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama VARCHAR(50) NOT NULL,
    singkatan VARCHAR(10) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Barang (CRUD Utama)
CREATE TABLE barang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_barang VARCHAR(50) UNIQUE NOT NULL,
    barcode VARCHAR(100) UNIQUE,
    nama VARCHAR(200) NOT NULL,
    kategori_id INT,
    satuan_id INT,
    supplier_id INT,
    lokasi_id INT,
    harga_beli DECIMAL(15,2) DEFAULT 0,
    harga_jual DECIMAL(15,2) DEFAULT 0,
    stok INT DEFAULT 0,
    stok_minimum INT DEFAULT 0,
    stok_maksimum INT DEFAULT 0,
    deskripsi TEXT,
    gambar VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL,
    FOREIGN KEY (satuan_id) REFERENCES satuan(id) ON DELETE SET NULL,
    FOREIGN KEY (supplier_id) REFERENCES supplier(id) ON DELETE SET NULL,
    FOREIGN KEY (lokasi_id) REFERENCES lokasi(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Tabel Transaksi Masuk
CREATE TABLE transaksi_masuk (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_transaksi VARCHAR(50) UNIQUE NOT NULL,
    tanggal DATE NOT NULL,
    supplier_id INT,
    total_item INT DEFAULT 0,
    total_nilai DECIMAL(15,2) DEFAULT 0,
    keterangan TEXT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplier_id) REFERENCES supplier(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Detail Transaksi Masuk
CREATE TABLE detail_masuk (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaksi_masuk_id INT NOT NULL,
    barang_id INT NOT NULL,
    jumlah INT NOT NULL,
    harga_satuan DECIMAL(15,2) DEFAULT 0,
    subtotal DECIMAL(15,2) DEFAULT 0,
    keterangan VARCHAR(255),
    FOREIGN KEY (transaksi_masuk_id) REFERENCES transaksi_masuk(id) ON DELETE CASCADE,
    FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE
);

-- Tabel Transaksi Keluar
CREATE TABLE transaksi_keluar (
    id INT PRIMARY KEY AUTO_INCREMENT,
    no_transaksi VARCHAR(50) UNIQUE NOT NULL,
    tanggal DATE NOT NULL,
    tujuan VARCHAR(200),
    total_item INT DEFAULT 0,
    total_nilai DECIMAL(15,2) DEFAULT 0,
    keterangan TEXT,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Detail Transaksi Keluar
CREATE TABLE detail_keluar (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaksi_keluar_id INT NOT NULL,
    barang_id INT NOT NULL,
    jumlah INT NOT NULL,
    harga_satuan DECIMAL(15,2) DEFAULT 0,
    subtotal DECIMAL(15,2) DEFAULT 0,
    keterangan VARCHAR(255),
    FOREIGN KEY (transaksi_keluar_id) REFERENCES transaksi_keluar(id) ON DELETE CASCADE,
    FOREIGN KEY (barang_id) REFERENCES barang(id) ON DELETE CASCADE
);

-- History / Log Aktivitas
CREATE TABLE activity_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    aksi VARCHAR(100) NOT NULL,
    tabel VARCHAR(50),
    record_id INT,
    data_lama TEXT,
    data_baru TEXT,
    ip_address VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =============================================
-- DATA AWAL (Seed)
-- =============================================

-- ── Users ────────────────────────────────────────────────────────────────────
-- admin / admin123
INSERT INTO users (nama, username, password, email, role) VALUES
('Administrator',   'admin',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye0P8pTpttbl5/v5YIxtyYEMA53oZosCO', 'admin@inventaris.com',   'admin'),
('Budi Santoso',    'gudang1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye0P8pTpttbl5/v5YIxtyYEMA53oZosCO', 'budi@inventaris.com',    'gudang'),
('Siti Rahayu',     'gudang2', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye0P8pTpttbl5/v5YIxtyYEMA53oZosCO', 'siti@inventaris.com',    'gudang'),
('Dian Permata',    'viewer1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye0P8pTpttbl5/v5YIxtyYEMA53oZosCO', 'dian@inventaris.com',    'viewer');

-- ── Satuan ───────────────────────────────────────────────────────────────────
INSERT INTO satuan (nama, singkatan) VALUES
('Piece',       'Pcs'),
('Unit',        'Unit'),
('Kilogram',    'Kg'),
('Gram',        'gr'),
('Liter',       'Ltr'),
('Mililiter',   'ml'),
('Meter',       'Mtr'),
('Centimeter',  'Cm'),
('Box',         'Box'),
('Karton',      'Ktn'),
('Lusin',       'Lsn'),
('Rim',         'Rim'),
('Lembar',      'Lbr'),
('Botol',       'Btl'),
('Kaleng',      'Klg'),
('Pak',         'Pak'),
('Rol',         'Rol'),
('Set',         'Set'),
('Pasang',      'Psg'),
('Buah',        'Bh');

-- ── Kategori ─────────────────────────────────────────────────────────────────
INSERT INTO kategori (nama, kode, deskripsi) VALUES
('Alat Tulis Kantor',       'ATK',   'Perlengkapan tulis-menulis dan administrasi kantor'),
('Elektronik & Komputer',   'ELEKT', 'Perangkat elektronik, komputer, dan aksesoris'),
('Peralatan Rumah Tangga',  'PRT',   'Peralatan dan perlengkapan rumah tangga'),
('Makanan & Minuman',       'MAMIN', 'Produk makanan, minuman, dan bahan pangan'),
('Kesehatan & Kebersihan',  'KES',   'Produk kesehatan, obat-obatan, dan kebersihan'),
('Pakaian & Fashion',       'FASHION','Pakaian, aksesoris, dan produk fashion'),
('Otomotif & Spare Part',   'OTO',   'Suku cadang kendaraan dan aksesori otomotif'),
('Bahan Bangunan',          'BB',    'Material dan bahan-bahan konstruksi bangunan'),
('Peralatan Industri',      'IND',   'Mesin, tools, dan peralatan industri'),
('Furnitur & Dekorasi',     'FUR',   'Furniture, dekorasi interior dan eksterior'),
('Olahraga & Outdoor',      'SPORT', 'Peralatan olahraga dan perlengkapan outdoor'),
('Mainan & Hobi',           'TOY',   'Mainan anak-anak dan perlengkapan hobi');

-- ── Supplier ─────────────────────────────────────────────────────────────────
INSERT INTO supplier (nama, kode, telepon, email, alamat) VALUES
('PT Maju Jaya Abadi',        'SUP00001', '021-5551234', 'order@majujaya.co.id',    'Jl. Raya Bekasi No. 45, Bekasi Barat, Jawa Barat'),
('CV Sumber Makmur',          'SUP00002', '022-8887766', 'cs@sumbermakmur.com',     'Jl. Soekarno-Hatta No. 12, Bandung, Jawa Barat'),
('UD Karya Mandiri',          'SUP00003', '031-4443322', 'info@karyamandiri.id',    'Jl. Rungkut Industri No. 8, Surabaya, Jawa Timur'),
('PT Global Techno Indonesia','SUP00004', '021-7778899', 'sales@globaltechno.co.id','Jl. TB Simatupang No. 20, Jakarta Selatan'),
('Toko Berkah Sejahtera',     'SUP00005', '0274-556677', 'toko.berkah@gmail.com',   'Jl. Malioboro No. 88, Yogyakarta, DIY'),
('CV Prima Distribusi',       'SUP00006', '024-3334455', 'prima.dist@yahoo.com',    'Jl. Pemuda No. 15, Semarang, Jawa Tengah'),
('PT Nusantara Supply',       'SUP00007', '061-6667788', 'order@nusantara-supply.id','Jl. Gatot Subroto No. 33, Medan, Sumatera Utara'),
('UD Mitra Usaha',            'SUP00008', '0711-223344', 'mitrausaha@gmail.com',    'Jl. Sudirman No. 5, Palembang, Sumatera Selatan');

-- ── Lokasi / Rak ─────────────────────────────────────────────────────────────
INSERT INTO lokasi (nama, kode, deskripsi) VALUES
('Rak A1',          'RAK-A1',  'Rak utama baris A kolom 1 – ATK dan alat kantor'),
('Rak A2',          'RAK-A2',  'Rak utama baris A kolom 2 – Elektronik kecil'),
('Rak B1',          'RAK-B1',  'Rak utama baris B kolom 1 – Makanan & minuman kemasan'),
('Rak B2',          'RAK-B2',  'Rak utama baris B kolom 2 – Produk kebersihan'),
('Rak C1',          'RAK-C1',  'Rak baris C kolom 1 – Spare part dan otomotif'),
('Lemari Besi 1',   'LEM-01',  'Lemari besi tertutup untuk barang berharga / elektronik mahal'),
('Lemari Besi 2',   'LEM-02',  'Lemari besi tertutup untuk dokumen dan aksesoris'),
('Gudang Utama',    'GDG-01',  'Area gudang utama – barang bulk / karton besar'),
('Gudang Cadangan', 'GDG-02',  'Gudang cadangan untuk stok berlebih'),
('Freezer 1',       'FRZ-01',  'Freezer untuk produk makanan beku dan minuman dingin'),
('Lantai A',        'LNT-A',   'Area lantai untuk barang besar / furnitur'),
('Meja Packing',    'PKG-01',  'Area meja packing dan persiapan pengiriman');

-- ── Barang ───────────────────────────────────────────────────────────────────
-- Kategori: ATK (id=1), Elektronik (2), PRT (3), Mamin (4), Kesehatan (5),
--           Fashion (6), Otomotif (7), Bahan Bangunan (8), Industri (9), Furnitur (10), Sport (11), Mainan (12)
-- Satuan: Pcs=1,Unit=2,Kg=3,gr=4,Ltr=5,ml=6,Mtr=7,Cm=8,Box=9,Ktn=10,Lsn=11,Rim=12,Lbr=13,Btl=14,Klg=15,Pak=16,Rol=17,Set=18,Psg=19,Bh=20
-- Supplier: 1-8 (sesuai urutan insert)
-- Lokasi: 1-12 (sesuai urutan insert)

INSERT INTO barang (kode_barang, barcode, nama, kategori_id, satuan_id, supplier_id, lokasi_id, harga_beli, harga_jual, stok, stok_minimum, stok_maksimum, deskripsi, created_by) VALUES

-- === ATK (kategori 1) ===
('BRG00001', '8991234560001', 'Pulpen Pilot G2 Hitam',               1, 1,  1, 1,   3500,   7000,  150, 30, 300, 'Pulpen gel hitam, tinta lancer dan tahan lama',            1),
('BRG00002', '8991234560002', 'Pensil 2B Faber Castell',             1, 1,  1, 1,   2000,   4500,  200, 50, 400, 'Pensil 2B untuk menulis dan menggambar',                   1),
('BRG00003', '8991234560003', 'Buku Tulis 58 Lembar',                1, 1,  1, 1,   4000,   8000,  300, 50, 500, 'Buku tulis 58 halaman garis, kertas putih',                1),
('BRG00004', '8991234560004', 'Staples HD-10',                       1, 2,  1, 1,  18000,  35000,    8, 10, 100, 'Staples standar untuk penggunaan dokumen harian',          1),
('BRG00005', '8991234560005', 'Isi Staples No. 10',                  1, 9,  1, 1,   3000,   6000,   80, 20, 200, 'Isi staples no. 10, isi 1000 buah per box',               1),
('BRG00006', '8991234560006', 'Map Plastik Bening A4',               1, 1,  1, 1,   2500,   5000,  120, 30, 250, 'Map plastik transparan untuk menyimpan dokumen A4',        1),
('BRG00007', '8991234560007', 'Kertas HVS A4 70gr',                 1, 12, 1, 1,  45000,  65000,    7, 10, 100, 'Kertas HVS putih A4 70 gram, 500 lembar per rim',          1),
('BRG00008', '8991234560008', 'Tinta Printer Canon Black',           1, 14, 4, 2,  28000,  55000,    0,  5,  80, 'Tinta printer Canon PG-810 hitam, kapasitas 9ml',          1),
('BRG00009', '8991234560009', 'Spidol Snowman Hitam',               1, 1,  1, 1,   4500,   9000,   90, 20, 200, 'Spidol permanen warna hitam, ujung lancip',                1),
('BRG00010', '8991234560010', 'Penggaris Besi 30cm',                1, 1,  1, 1,   7000,  14000,   55, 10, 100, 'Penggaris logam anti karat 30 cm',                         1),

-- === Elektronik (kategori 2) ===
('BRG00011', '8991234560011', 'Mouse Wireless Logitech M235',        2, 2,  4, 2,  185000, 350000,  28,  5,  50, 'Mouse wireless 2.4GHz, baterai AA, jangkauan 10m',         1),
('BRG00012', '8991234560012', 'Keyboard USB Standar',                2, 2,  4, 2,   75000, 145000,  22,  5,  40, 'Keyboard USB full size layout Indonesia',                  1),
('BRG00013', '8991234560013', 'Flashdisk Sandisk 32GB',             2, 2,  4, 6,   55000,  95000,  40, 10,  80, 'Flashdisk USB 3.0 kecepatan baca 100MB/s',                 1),
('BRG00014', '8991234560014', 'Kabel USB Type-C 1m',                2, 2,  4, 2,   15000,  35000,  65, 15, 120, 'Kabel data + charging Type-C, nilon braided',              1),
('BRG00015', '8991234560015', 'Power Bank Xiaomi 10000mAh',         2, 2,  4, 6,  195000, 365000,   2,  3,  30, 'Power bank 10000mAh dual output, fast charging 18W',       1),
('BRG00016', '8991234560016', 'Lampu LED 12W Philips',              2, 2,  4, 2,   28000,  52000,  75, 20, 150, 'Lampu LED 12 Watt kuning/putih, base E27',                 1),
('BRG00017', '8991234560017', 'Stop Kontak 4 Lubang',               2, 2,  5, 2,   45000,  85000,  30, 10,  60, 'Stop kontak 4 lubang dengan kabel 1.5m dan saklar',        1),
('BRG00018', '8991234560018', 'Baterai AA Energizer (2pcs)',        2, 9,  5, 2,   18000,  35000,  50, 10, 100, 'Baterai alkaline AA, tahan lama hingga 10 tahun',          1),
('BRG00019', '8991234560019', 'Headset JBL T110',                   2, 2,  4, 6,  145000, 275000,   0,  3,  30, 'Headset in-ear dengan mikrofon, konektor 3.5mm',           1),
('BRG00020', '8991234560020', 'Webcam Full HD 1080p',               2, 2,  4, 6,  220000, 420000,   1,  2,  20, 'Webcam 1080p dengan mikrofon built-in, plug and play',     1),

-- === Peralatan Rumah Tangga (kategori 3) ===
('BRG00021', '8991234560021', 'Ember Plastik 15 Liter',             3, 2,  3, 8,   12000,  22000,  40, 10,  80, 'Ember plastik tebal 15 liter dengan pegangan',             1),
('BRG00022', '8991234560022', 'Sapu Ijuk Handle Kayu',              3, 2,  3, 8,   25000,  45000,  30,  5,  60, 'Sapu ijuk alam dengan gagang kayu 120cm',                  1),
('BRG00023', '8991234560023', 'Kain Lap Microfiber (3pcs)',         3, 9,  3, 4,   18000,  35000,  55, 10, 100, 'Kain lap serbaguna microfiber, 30x30cm, set 3 pcs',        1),
('BRG00024', '8991234560024', 'Panci Stainless 24cm',               3, 2,  6, 8,   65000, 120000,  20,  5,  40, 'Panci stainless steel 24cm dengan tutup kaca',             1),
('BRG00025', '8991234560025', 'Wajan Anti Lengket 28cm',            3, 2,  6, 8,   85000, 155000,  18,  5,  35, 'Wajan teflon anti lengket 28cm, handle ergonomis',         1),

-- === Makanan & Minuman (kategori 4) ===
('BRG00026', '8991234560026', 'Air Mineral Aqua 600ml',             4, 14, 7, 3,   3000,   5000, 240, 48, 500, 'Air mineral botol 600ml, produk Aqua/Danone',              1),
('BRG00027', '8991234560027', 'Mie Instan Indomie Goreng',         4, 9,  7, 3,  100000, 130000,  80, 24, 200, 'Mie goreng instant, 1 box isi 40 pcs',                    1),
('BRG00028', '8991234560028', 'Kopi Kapal Api Spesial 165gr',      4, 16, 7, 3,   15000,  24000,  10, 12, 120, 'Kopi bubuk robusta 165 gram kemasan foil',                 1),
('BRG00029', '8991234560029', 'Gula Pasir 1 Kg',                   4, 3,  7, 3,   14000,  18000, 100, 20, 200, 'Gula pasir putih premium, 1 kg per kemasan',              1),
('BRG00030', '8991234560030', 'Minyak Goreng Bimoli 2L',           4, 14, 7, 3,   28000,  38000,  70, 15, 150, 'Minyak goreng premium 2 liter per botol',                 1),
('BRG00031', '8991234560031', 'Teh Celup Sosro 25s',               4, 9,  7, 3,   11000,  17000,  90, 20, 200, 'Teh celup original 25 sachet per kotak',                  1),
('BRG00032', '8991234560032', 'Snack Chiki Balls 60gr',            4, 1,  7, 3,    5000,   9000, 150, 30, 300, 'Cemilan bola jagung rasa keju 60 gram',                   1),

-- === Kesehatan & Kebersihan (kategori 5) ===
('BRG00033', '8991234560033', 'Sabun Mandi Lifebuoy 110gr',        5, 2,  2, 4,    6000,  10000, 120, 30, 250, 'Sabun mandi antibakteri 110 gram, wangi segar',            1),
('BRG00034', '8991234560034', 'Shampo Pantene 170ml',              5, 14, 2, 4,   22000,  38000,  70, 15, 150, 'Shampo perawatan rambut 170ml, formula anti rontok',       1),
('BRG00035', '8991234560035', 'Hand Sanitizer 500ml',              5, 14, 5, 4,   35000,  58000,  45, 10,  90, 'Hand sanitizer alkohol 70%, dengan moisturizer',           1),
('BRG00036', '8991234560036', 'Masker Medis 3 Ply (50pcs)',       5, 9,  5, 4,   30000,  55000,   8, 10, 120, 'Masker medis 3 lapis earloop, SNI certified',              1),
('BRG00037', '8991234560037', 'Tisu Paseo 250 lembar',             5, 9,  2, 4,   12000,  20000,  85, 20, 170, 'Tisu facial lembut 250 lembar, hypoallergenic',            1),
('BRG00038', '8991234560038', 'Sabun Cuci Piring Sunlight 800ml', 5, 14, 2, 4,   16000,  28000,  55, 12, 110, 'Sabun cuci piring 800ml, formula anti lemak',              1),
('BRG00039', '8991234560039', 'Odol Pepsodent 190gr',              5, 2,  2, 4,   12000,  20000,  90, 20, 180, 'Pasta gigi anti cavity 190 gram, rasa mint segar',         1),
('BRG00040', '8991234560040', 'Detergent Rinso 800gr',             5, 16, 2, 4,   20000,  33000,  75, 15, 150, 'Deterjen bubuk 800gr, formula bersih sempurna',            1),

-- === Otomotif (kategori 7) ===
('BRG00041', '8991234560041', 'Oli Mesin Shell Helix 1L',          7, 14, 6, 5,   55000,  95000,  40,  8,  80, 'Oli mesin mineral 15W-40, cocok untuk bensin & diesel',   1),
('BRG00042', '8991234560042', 'Kampas Rem Depan Honda Beat',       7, 2,  6, 5,   35000,  65000,   4,  5,  50, 'Kampas rem cakram depan Honda Beat, OEM quality',         1),
('BRG00043', '8991234560043', 'Busi NGK CR7HSA',                   7, 2,  6, 5,   18000,  35000,  50, 10, 100, 'Busi standar NGK tipe CR7HSA untuk motor 100-125cc',      1),
('BRG00044', '8991234560044', 'Filter Udara Universal',            7, 2,  6, 5,   22000,  42000,   6,  8,  70, 'Filter udara motor universal, bahan busa berkualitas',     1),
('BRG00045', '8991234560045', 'Cairan Radiator 1L',                7, 14, 6, 5,   28000,  50000,   0,  5,  60, 'Cairan pendingin radiator ready mix, warna hijau',         1),

-- === Bahan Bangunan (kategori 8) ===
('BRG00046', '8991234560046', 'Cat Tembok Dulux 5kg Putih',        8, 3,  8, 8,  145000, 230000,   3,  5,  40, 'Cat tembok interior warna putih, 5 kg per kaleng',        1),
('BRG00047', '8991234560047', 'Semen Portland Tiga Roda 40kg',     8, 3,  8, 8,   52000,  80000,  50, 10, 100, 'Semen portland abu abu 40kg per sak',                     1),
('BRG00048', '8991234560048', 'Paku Beton 3 Inch (1kg)',           8, 3,  8, 8,   18000,  32000,  60, 15, 120, 'Paku beton 3 inch 1 kg, baja keras anti karat',           1),
('BRG00049', '8991234560049', 'Lem Castol Power 70gr',             8, 2,  8, 8,   12000,  22000,  45, 10,  90, 'Lem super kuat serbaguna, tahan air dan panas',           1),
('BRG00050', '8991234560050', 'Lakban Hitam 4.8cm x 10m',         8, 2,  8, 1,    8000,  15000,  80, 20, 160, 'Lakban hitam tebal 4.8cm x 10 meter, tahan kuat',         1),

-- === Peralatan Industri (kategori 9) ===
('BRG00051', '8991234560051', 'Obeng Set 12 Pcs',                  9, 18, 3, 1,   55000, 105000,  20,  5,  40, 'Set obeng plus minus 12 pcs, handle anti slip',            1),
('BRG00052', '8991234560052', 'Tang Kombinasi 8 Inch',             9, 2,  3, 1,   35000,  65000,  25,  5,  50, 'Tang kombinasi baja CRV 8 inch, grip karet',               1),
('BRG00053', '8991234560053', 'Meteran Besi 5m',                   9, 2,  3, 1,   22000,  42000,  30,  5,  60, 'Meteran gulung otomatis 5 meter, lebar 16mm',              1),
('BRG00054', '8991234560054', 'Cutter Besar L-500',                9, 2,  3, 1,   15000,  28000,  40, 10,  80, 'Cutter besi besar L-500 dengan pengunci blade',            1),
('BRG00055', '8991234560055', 'Sarung Tangan Safety (1 psg)',      9, 19, 3, 1,   12000,  22000,  60, 15, 120, 'Sarung tangan keselamatan kerja, latex anti slip',         1),

-- === Sport (kategori 11) ===
('BRG00056', '8991234560056', 'Bola Futsal Adidas',               11, 2,  5, 11,  155000, 285000,   1,  2,  20, 'Bola futsal ukuran 4, material PU tahan lama',            1),
('BRG00057', '8991234560057', 'Kaos Kaki Olahraga (3 psg)',      11, 9,  5, 11,   35000,  65000,  25,  5,  50, 'Kaos kaki sport anti slip 3 pasang, bahan cotton',        1),
('BRG00058', '8991234560058', 'Raket Badminton Yonex',            11, 2,  5, 11,  350000, 625000,    0,  2,  15, 'Raket badminton YY B4000, carbon frame, full set',        1),
('BRG00059', '8991234560059', 'Shuttlecock Yonex Mavis 300',      11, 9,  5, 11,   55000,  95000,  20,  5,  40, 'Kok bulu/nylon 12 pcs per box, standard tournament',      1),
('BRG00060', '8991234560060', 'Matras Yoga 6mm',                  11, 2,  5, 11,   95000, 175000,  12,  3,  25, 'Matras yoga 6mm anti slip, ukuran 183x61cm',              1);

-- ── Transaksi Masuk (Contoh) ─────────────────────────────────────────────────
INSERT INTO transaksi_masuk (no_transaksi, tanggal, supplier_id, total_item, total_nilai, keterangan, user_id) VALUES
('TM202501010001', '2025-01-10', 1, 500, 2500000, 'Pembelian rutin ATK bulan Januari', 2),
('TM202501150001', '2025-01-15', 4, 80,  5800000, 'Restock barang elektronik', 2),
('TM202502010001', '2025-02-01', 7, 620, 1980000, 'Pembelian makanan & minuman bulk', 3),
('TM202502200001', '2025-02-20', 2, 300, 4200000, 'Restock produk kebersihan', 3),
('TM202503050001', '2025-03-05', 6, 100, 3100000, 'Pembelian peralatan industri', 2);

INSERT INTO detail_masuk (transaksi_masuk_id, barang_id, jumlah, harga_satuan, subtotal) VALUES
(1, 1, 100, 3500, 350000),
(1, 2, 100, 2000, 200000),
(1, 3, 100, 4000, 400000),
(1, 7,  50, 45000, 2250000),
(1, 9, 150, 4500, 675000),
(2, 11, 20, 185000, 3700000),
(2, 13, 30, 55000, 1650000),
(2, 16, 30, 28000, 840000),
(3, 26,120, 3000, 360000),
(3, 27, 40, 100000, 4000000),
(3, 29, 50, 14000, 700000),
(3, 30, 35, 28000, 980000),
(4, 33, 60, 6000, 360000),
(4, 34, 40, 22000, 880000),
(4, 37, 50, 12000, 600000),
(4, 40, 40, 20000, 800000),
(5, 51, 10, 55000, 550000),
(5, 52, 15, 35000, 525000),
(5, 53, 20, 22000, 440000),
(5, 55, 30, 12000, 360000);

-- ── Transaksi Keluar (Contoh) ────────────────────────────────────────────────
INSERT INTO transaksi_keluar (no_transaksi, tanggal, tujuan, total_item, total_nilai, keterangan, user_id) VALUES
('TK202501200001', '2025-01-20', 'Departemen HRD',         30, 420000,  'Kebutuhan ATK bulanan HRD', 2),
('TK202502100001', '2025-02-10', 'Departemen IT',          15, 875000,  'Kebutuhan aksesoris IT', 2),
('TK202502250001', '2025-02-25', 'Kantin Karyawan',        80, 520000,  'Stok minuman & snack kantin', 3),
('TK202503010001', '2025-03-01', 'Departemen Maintenance', 20, 480000,  'Kebutuhan peralatan perbaikan', 3);

INSERT INTO detail_keluar (transaksi_keluar_id, barang_id, jumlah, harga_satuan, subtotal) VALUES
(1, 1, 10, 7000, 70000),
(1, 3, 10, 8000, 80000),
(1, 7, 5,  65000, 325000),
(1, 9, 5,  9000, 45000),
(2, 11, 2, 350000, 700000),
(2, 14, 5, 35000, 175000),
(3, 26,30, 5000, 150000),
(3, 32,30, 9000, 270000),
(3, 31,20, 17000, 340000),
(4, 51, 2, 105000, 210000),
(4, 55, 5, 22000, 110000),
(4, 50, 5, 15000, 75000);

-- ── Update stok berdasarkan transaksi (selisih masuk-keluar) ─────────────────
-- Setelah insert barang stok awal sudah ada, kita update ke nilai final yang konsisten
-- Stok di tabel barang sudah merupakan stok SAAT INI (sudah termasuk transaksi di atas)
