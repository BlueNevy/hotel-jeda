<?php
require 'config.php';
cek_login('pelanggan');
cek_kadaluarsa($pdo);

$aksi = $_GET['aksi'] ?? '';
$user_id = $_SESSION['user_id'];
$user = $pdo->query("SELECT * FROM users WHERE id=$user_id")->fetch();

if ($aksi === 'pesan') {
    $kamar_ids = $_POST['kamar_ids'] ?? [];
    $check_in = $_POST['check_in'];
    $check_out = $_POST['check_out'];
    $dewasa = (int)$_POST['dewasa'];
    $anak = (int)$_POST['anak'];
    $metode = $_POST['metode'];

    if (empty($kamar_ids)) {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Pilih minimal satu kamar!'];
        header('Location: pelanggan.php?menu=pesan_kamar');
        exit;
    }

    $d1 = new DateTime($check_in);
    $d2 = new DateTime($check_out);
    $malam = $d1->diff($d2)->days;
    if ($malam <= 0) {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Tanggal tidak valid!'];
        header('Location: pelanggan.php?menu=pesan_kamar');
        exit;
    }

    $total_semua = 0;
    $nomor_list = [];
    $kamar_valid = [];

    foreach ($kamar_ids as $kid) {
        $stmt = $pdo->prepare("SELECT * FROM kamar WHERE id=?");
        $stmt->execute([$kid]);
        $k = $stmt->fetch();
        if ($k && $k['status'] === 'Tersedia') {
            $kamar_valid[] = $k;
            $total_semua += $k['harga'] * $malam;
            $nomor_list[] = $k['nomor_kamar'];
        }
    }

    if (empty($kamar_valid)) {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Semua kamar yang dipilih tidak tersedia!'];
        header('Location: pelanggan.php?menu=pesan_kamar');
        exit;
    }

    $batas = date('Y-m-d H:i:s', strtotime('+1 hour'));
    $nomor_tagihan = (strpos($metode, 'Bank') !== false) ? generate_nomor_tagihan() : '';
    $daftar_kamar_str = implode(', ', $nomor_list);
    $kamar_id_utama = $kamar_valid[0]['id']; // untuk kompatibilitas kolom kamar_id

    // Kunci semua kamar yang dipilih
    foreach ($kamar_valid as $k) {
        $pdo->prepare("UPDATE kamar SET status='Menunggu' WHERE id=?")
            ->execute([$k['id']]);
    }

    // Insert pemesanan utama
    $pdo->prepare("INSERT INTO pemesanan (user_id, kamar_id, daftar_kamar, nama_pemesan, no_ktp, no_hp, check_in, check_out, jumlah_orang, jumlah_dewasa, jumlah_anak, metode_pembayaran, nomor_tagihan, total_bayar, batas_bayar, status_pemesanan)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Menunggu Pembayaran')")
        ->execute([
            $user_id,
            $kamar_id_utama,
            $daftar_kamar_str,
            $user['nama'],
            $user['no_ktp'],
            $user['no_hp'],
            $check_in,
            $check_out,
            $dewasa+$anak,
            $dewasa,
            $anak,
            $metode,
            $nomor_tagihan,
            $total_semua,
            $batas
        ]);

    $pemesanan_id = $pdo->lastInsertId();

    // Simpan rincian kamar
    foreach ($kamar_valid as $k) {
        $pdo->prepare("INSERT INTO pemesanan_detail (pemesanan_id, kamar_id, nomor_kamar, tipe_kamar, harga) VALUES (?, ?, ?, ?, ?)")
            ->execute([
                $pemesanan_id,
                $k['id'],
                $k['nomor_kamar'],
                $k['tipe_kamar'],
                $k['harga']
            ]);
    }

    // Kirim ke Spreadsheet (satu baris per kamar atau gabungan)
    kirim_ke_spreadsheet([
        'aksi' => 'insert',
        'nama_pemesan' => $user['nama'],
        'no_ktp' => $user['no_ktp'],
        'no_hp' => $user['no_hp'],
        'nomor_kamar' => $daftar_kamar_str,
        'tipe_kamar' => 'Gabungan (' . count($kamar_valid) . ' kamar)',
        'check_in' => $check_in,
        'check_out' => $check_out,
        'jumlah_dewasa' => $dewasa,
        'jumlah_anak' => $anak,
        'metode_pembayaran' => $metode,
        'nomor_tagihan' => $nomor_tagihan,
        'total_bayar' => $total_semua,
        'status_pemesanan' => 'Menunggu Pembayaran'
    ]);

    $_SESSION['flash'] = ['type' => 'success', 'msg' => "Kamar ($daftar_kamar_str) dikunci! Total Rp " . number_format($total_semua) . " - Selesaikan pembayaran maks 1 jam."];
    header('Location: pelanggan.php?menu=riwayat');
    exit;
}

if ($aksi === 'bayar') {
    $id = $_GET['id'];
    $pdo->prepare("UPDATE pemesanan SET sudah_bayar=1, status_pemesanan='Menunggu Konfirmasi' WHERE id=? AND user_id=?")
        ->execute([$id, $user_id]);
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Pembayaran berhasil dikirim! Menunggu konfirmasi Admin.'];
    header('Location: pelanggan.php?menu=riwayat');
    exit;
}

if ($aksi === 'batal') {
    $id = $_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM pemesanan WHERE id=? AND user_id=?");
    $stmt->execute([$id, $user_id]);
    $p = $stmt->fetch();
    if (!$p || $p['status_pemesanan'] !== 'ACC') {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Pembatalan hanya dapat dilakukan setelah ACC Admin.'];
        header('Location: pelanggan.php?menu=riwayat');
        exit;
    }
    $rek_jenis = $_POST['rekening_jenis'];
    $rek_nama = $_POST['rekening_nama'];
    $rek_nomor = $_POST['rekening_nomor'];
    $rek_pemilik = $_POST['rekening_pemilik'];
    $kembali = (int)(($p['total_bayar'] ?? 0) * 0.7);

    $pdo->prepare("UPDATE pemesanan SET status_pemesanan='Dibatalkan', dana_kembali=?, rekening_jenis=?, rekening_nama=?, rekening_nomor=?, rekening_pemilik=? WHERE id=?")
        ->execute([$kembali, $rek_jenis, $rek_nama, $rek_nomor, $rek_pemilik, $id]);

    // Kembalikan semua kamar ke Tersedia
    $details = $pdo->prepare("SELECT kamar_id FROM pemesanan_detail WHERE pemesanan_id=?");
    $details->execute([$id]);
    $kamar_ids = $details->fetchAll(PDO::FETCH_COLUMN);
    if (!empty($kamar_ids)) {
        foreach ($kamar_ids as $kid) {
            $pdo->prepare("UPDATE kamar SET status='Tersedia' WHERE id=?")
                ->execute([$kid]);
        }
    } else {
        // Fallback jika data detail tidak ada
        $pdo->prepare("UPDATE kamar SET status='Tersedia' WHERE id=?")
            ->execute([$p['kamar_id']]);
    }

    $_SESSION['flash'] = ['type' => 'success', 'msg' => "Pesanan dibatalkan. Dana dikembalikan 70% (Rp " . number_format($kembali) . ") ke $rek_nama $rek_nomor a/n $rek_pemilik."];
    header('Location: pelanggan.php?menu=riwayat');
    exit;
}
?>