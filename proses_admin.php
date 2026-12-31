<?php
require 'config.php';
cek_login('admin');

$aksi = $_GET['aksi'] ?? '';

if ($aksi === 'update_status') {
    $kamar_id = $_POST['kamar_id'];
    $status = $_POST['status'];
    $tgl_filter = $_POST['tanggal_filter'] ?? date('Y-m-d');
    $pdo->prepare("UPDATE kamar SET status=? WHERE id=?")
        ->execute([$status, $kamar_id]);
    if ($status === 'Tersedia') {
        $pdo->prepare("UPDATE pemesanan SET status_pemesanan='Checkout' WHERE kamar_id=? AND status_pemesanan='ACC'")
            ->execute([$kamar_id]);
    }
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Status kamar berhasil diubah!'];
    header("Location: admin_dashboard.php?tanggal=$tgl_filter");
    exit;
}

if ($aksi === 'acc' || $aksi === 'tolak') {
    $id = $_GET['id'];
    $stmt = $pdo->prepare(
        "SELECT p.*, k.nomor_kamar, k.tipe_kamar FROM pemesanan p LEFT JOIN kamar k ON p.kamar_id = k.id WHERE p.id=?"
    );
    $stmt->execute([$id]);
    $p = $stmt->fetch();
    if ($p) {
        $nomor_str = $p['daftar_kamar'] ?: $p['nomor_kamar'];
        if ($aksi === 'acc') {
            $pdo->prepare("UPDATE pemesanan SET status_pemesanan='ACC' WHERE id=?")
                ->execute([$id]);

            // Update semua kamar terkait di pemesanan_detail jadi Terisi
            $details = $pdo->prepare("SELECT kamar_id FROM pemesanan_detail WHERE pemesanan_id=?");
            $details->execute([$id]);
            $kamar_ids = $details->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($kamar_ids)) {
                foreach ($kamar_ids as $kid) {
                    $pdo->prepare("UPDATE kamar SET status='Terisi' WHERE id=?")
                        ->execute([$kid]);
                }
            } else {
                $pdo->prepare("UPDATE kamar SET status='Terisi' WHERE id=?")
                    ->execute([$p['kamar_id']]);
            }

            // Update status di Spreadsheet menjadi Lunas
            update_spreadsheet_status([
                'aksi' => 'update_status',
                'nama_pemesan' => $p['nama_pemesan'],
                'no_ktp' => $p['no_ktp'],
                'no_hp' => $p['no_hp'],
                'nomor_kamar' => $nomor_str,
                'tipe_kamar' => $p['daftar_kamar'] ? 'Gabungan' : $p['tipe_kamar'],
                'check_in' => $p['check_in'],
                'check_out' => $p['check_out'],
                'jumlah_dewasa' => $p['jumlah_dewasa'],
                'jumlah_anak' => $p['jumlah_anak'],
                'metode_pembayaran' => $p['metode_pembayaran'],
                'nomor_tagihan' => $p['nomor_tagihan'],
                'total_bayar' => $p['total_bayar'],
                'status_pemesanan' => 'Lunas'
            ]);
            
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Pemesanan di-ACC! Status di Spreadsheet diperbarui menjadi Lunas.'];
        } else {
            $pdo->prepare("UPDATE pemesanan SET status_pemesanan='Ditolak', dana_kembali=? WHERE id=?")
                ->execute([$p['total_bayar'], $id]);
            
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
                $pdo->prepare("UPDATE kamar SET status='Tersedia' WHERE id=?")
                    ->execute([$p['kamar_id']]);
            }

            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Pemesanan ditolak. Semua kamar kembali tersedia.'];
        }
    }
    header('Location: admin_dashboard.php');
    exit;
}
?>