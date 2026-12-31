<?php
require 'config.php';

$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nama TEXT NOT NULL,
    email TEXT UNIQUE NOT NULL,
    password TEXT NOT NULL,
    role TEXT DEFAULT 'pelanggan',
    no_ktp TEXT,
    no_hp TEXT
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS kamar (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nomor_kamar TEXT NOT NULL,
    lantai INTEGER NOT NULL,
    tipe_kamar TEXT NOT NULL,
    harga INTEGER NOT NULL,
    status TEXT DEFAULT 'Tersedia',
    foto_url TEXT
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS pemesanan (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    kamar_id INTEGER,
    daftar_kamar TEXT,
    nama_pemesan TEXT,
    no_ktp TEXT,
    no_hp TEXT,
    check_in DATE,
    check_out DATE,
    jumlah_orang INTEGER,
    jumlah_dewasa INTEGER DEFAULT 1,
    jumlah_anak INTEGER DEFAULT 0,
    metode_pembayaran TEXT,
    nomor_tagihan TEXT,
    total_bayar INTEGER DEFAULT 0,
    batas_bayar DATETIME,
    sudah_bayar INTEGER DEFAULT 0,
    dana_kembali INTEGER DEFAULT 0,
    rekening_jenis TEXT,
    rekening_nama TEXT,
    rekening_nomor TEXT,
    rekening_pemilik TEXT,
    status_pemesanan TEXT DEFAULT 'Menunggu Pembayaran'
)");

// Cek apakah kolom daftar_kamar sudah ada; jika belum, tambahkan
$cols = $pdo->query("PRAGMA table_info(pemesanan)")->fetchAll();
$col_names = array_column($cols, 'name');
if (!in_array('daftar_kamar', $col_names)) {
    $pdo->exec("ALTER TABLE pemesanan ADD COLUMN daftar_kamar TEXT");
}

$pdo->exec("CREATE TABLE IF NOT EXISTS pemesanan_detail (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    pemesanan_id INTEGER,
    kamar_id INTEGER,
    nomor_kamar TEXT,
    tipe_kamar TEXT,
    harga INTEGER
)");

$cek = $pdo->query("SELECT * FROM users WHERE role='admin'")->fetch();
if (!$cek) {
    $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)")
        ->execute(['Admin Jeda', 'admin@jedahotel.com', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
}

$count = $pdo->query("SELECT COUNT(*) FROM kamar")->fetchColumn();
if ($count == 0) {
    $foto_deluxe = 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?w=500';
    $foto_exec = 'https://images.unsplash.com/photo-1582719478250-c89cae4dc85b?w=500';
    $foto_corner = 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=500';
    $foto_tentrem = 'https://images.unsplash.com/photo-1590490360182-c33d57733427?w=500';
    $foto_grand = 'https://images.unsplash.com/photo-1566665797739-1674de7a421a?w=500';
    $foto_pres = 'https://images.unsplash.com/photo-1578683010236-d716f9a3f461?w=500';

    $stmt = $pdo->prepare("INSERT INTO kamar (nomor_kamar, lantai, tipe_kamar, harga, status, foto_url) VALUES (?, ?, ?, ?, 'Tersedia', ?)");

    for ($lt = 1; $lt <= 2; $lt++) {
        for ($no = 1; $no <= 20; $no++) {
            $stmt->execute([sprintf("%d%02d", $lt, $no), $lt, 'Deluxe Room', 1200000, $foto_deluxe]);
        }
    }

    for ($no = 1; $no <= 20; $no++) {
        $stmt->execute([sprintf("3%02d", $no), 3, 'Executive Room', 1800000, $foto_exec]);
    }

    for ($no = 1; $no <= 10; $no++) {
        $stmt->execute([sprintf("4%02d", $no), 4, 'Corner Suite', 2500000, $foto_corner]);
    }

    for ($no = 11; $no <= 20; $no++) {
        $stmt->execute([sprintf("4%02d", $no), 4, 'Tentrem Suite', 3500000, $foto_tentrem]);
    }

    for ($no = 1; $no <= 10; $no++) {
        $stmt->execute([sprintf("5%02d", $no), 5, 'Grand Suite', 5000000, $foto_grand]);
    }

    for ($no = 11; $no <= 20; $no++) {
        $stmt->execute([sprintf("5%02d", $no), 5, 'Presidential Suite', 8500000, $foto_pres]);
    }

    $today = date('Y-m');
    $tgl_5 = $today . '-05';
    $tgl_7 = $today . '-07';
    $pdo->prepare("INSERT INTO pemesanan (user_id, kamar_id, daftar_kamar, nama_pemesan, no_ktp, no_hp, check_in, check_out, jumlah_orang, jumlah_dewasa, jumlah_anak, metode_pembayaran, total_bayar, sudah_bayar, status_pemesanan)
                   VALUES (1, 1, '101', 'Budi Santoso', '3401012345670001', '08123456789', ?, ?, 2, 2, 0, 'QRIS', 2400000, 1, 'ACC')")
        ->execute([$tgl_5, $tgl_7]);
    $pdo->exec("UPDATE kamar SET status='Terisi' WHERE id=1");
}
echo "<h2>Database siap! <a href='index.php'>Ke Halaman Login</a></h2>";
?>