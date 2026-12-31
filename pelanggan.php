<?php
require 'config.php';
cek_login('pelanggan');
cek_kadaluarsa($pdo);

$active = $_GET['menu'] ?? 'home';
$user_id = $_SESSION['user_id'];
$user = $pdo->query("SELECT * FROM users WHERE id=$user_id")->fetch();

$kamar_tersedia = null;
$check_in = $check_out = $dewasa = $anak = null;

if ($active === 'pesan_kamar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $check_in = $_POST['check_in'] ?? '';
    $check_out = $_POST['check_out'] ?? '';
    $dewasa = (int)($_POST['dewasa'] ?? 1);
    $anak = (int)($_POST['anak'] ?? 0);
    if ($check_in && $check_out && $check_in < $check_out) {
        $kamar_tersedia = $pdo->query("SELECT * FROM kamar WHERE status='Tersedia' ORDER BY CAST(nomor_kamar AS INTEGER)")->fetchAll();
    } else {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Tanggal check-out harus setelah check-in!'];
        header('Location: pelanggan.php?menu=pesan_kamar');
        exit;
    }
}

$riwayat = [];
if ($active === 'riwayat') {
    $stmt = $pdo->prepare("SELECT p.*, k.nomor_kamar, k.tipe_kamar, k.harga FROM pemesanan p LEFT JOIN kamar k ON p.kamar_id = k.id WHERE p.user_id=? ORDER BY p.id DESC");
    $stmt->execute([$user_id]);
    $riwayat = $stmt->fetchAll();
}

$pesanan_batal = null;
$dana_70 = 0;

if ($active === 'batal' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT p.*, k.nomor_kamar, k.tipe_kamar FROM pemesanan p LEFT JOIN kamar k ON p.kamar_id = k.id WHERE p.id=? AND p.user_id=?");
    $stmt->execute([$_GET['id'], $user_id]);
    $pesanan_batal = $stmt->fetch();

    if (!$pesanan_batal || $pesanan_batal['status_pemesanan'] !== 'ACC') {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Pembatalan hanya dapat dilakukan setelah pesanan terkonfirmasi (ACC) oleh Admin.'];
        header('Location: pelanggan.php?menu=riwayat');
        exit;
    }

    $dana_70 = (int)(($pesanan_batal['total_bayar'] ?? 0) * 0.7);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Jeda - Pelanggan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .filter-box {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            background: #f0f9ff;
            padding: 12px 16px;
            border-radius: 10px;
            border: 1px solid #bae6fd;
            margin-bottom: 20px;
        }
        .filter-box label {
            font-weight: bold;
            color: #0284c7;
            font-size: 15px;
        }
        .filter-box select {
            padding: 10px 18px;
            font-size: 15px;
            border-radius: 8px;
            border: 2px solid #38bdf8;
            background: white;
            min-width: 220px;
            font-weight: bold;
            color: #0f172a;
            cursor: pointer;
        }
        .check-kamar {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #e0f2fe;
            padding: 8px 12px;
            border-radius: 8px;
            margin-bottom: 10px;
            font-weight: bold;
            color: #0369a1;
        }
        .check-kamar input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        .ringkasan-pilih {
            background: #e0f2fe;
            border: 1px solid #7dd3fc;
            padding: 15px;
            border-radius: 8px;
            margin-top: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }
        .ringkasan-pilih h3 {
            color: #0284c7;
            font-size: 20px;
        }
        .welcome-card {
            background: linear-gradient(135deg, #38bdf8, #0284c7);
            color: white;
        }
        .booking-grid {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }
        .booking-field {
            flex: 1;
            min-width: 150px;
        }
        .booking-field input,
        .booking-field select {
            width: 100%;
            padding: 10px;
        }
    </style>
</head>
<body>
<aside class="sidebar">
    <h2>Hotel Jeda</h2>
    <a href="pelanggan.php?menu=home" class="<?= $active=='home'?'active':'' ?>">Halaman Utama</a>
    <a href="pelanggan.php?menu=pesan_kamar" class="<?= $active=='pesan_kamar'?'active':'' ?>">Pesan Kamar</a>
    <a href="pelanggan.php?menu=riwayat" class="<?= $active=='riwayat'||$active=='batal'?'active':'' ?>">Riwayat</a>
    <a href="logout.php" class="logout-btn">Logout</a>
</aside>

<main class="main-content">
    <?php if (isset($_SESSION['flash'])): ?>
        <div class="alert alert-<?= $_SESSION['flash']['type'] ?>"><?= $_SESSION['flash']['msg'] ?></div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <?php if ($active === 'home'): ?>
        <div class="card welcome-card">
            <h1>Selamat Datang di Hotel Jeda, <?= htmlspecialchars($_SESSION['nama']) ?>!</h1>
            <p>"Jeda" bermakna waktu untuk berhenti sejenak dari hiruk-pikuk kesibukan, menikmati ketenangan, dan memulihkan energi dengan pelayanan istimewa khas Yogyakarta.</p>
        </div>
        <div class="card">
            <h2 class="section-title">Tentang Hotel Jeda</h2>
            <p>Hotel Jeda hadir sebagai destinasi peristirahatan mewah di jantung Kota Yogyakarta. Mengusung konsep kenyamanan modern berpadu budaya lokal, kami menyediakan berbagai pilihan kamar mulai dari Deluxe Room, Executive Room, hingga Presidential Suite.</p>
            <p>Nikmati fasilitas kolam renang, restoran fine dining, spa, dan akses mudah menuju Malioboro serta candi-candi bersejarah.</p>
        </div>
        <div class="card">
            <h2 class="section-title">Lokasi Hotel Jeda</h2>
            <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3953.256885393698!2d110.372838314776!3d-7.783389994409!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e7a5796a6c5d1f1%3A0x6b6f6e6f6f6f6f6f!2sHotel%20Tentrem%20Yogyakarta!5e0!3m2!1sid!2sid!4v1700000000000" width="100%" height="300" style="border:0;border-radius:10px;" allowfullscreen="" loading="lazy"></iframe>
            <p style="margin-top:10px;">Jl. Gowongan Kidul No.11, Gowongan, Jetis, Kota Yogyakarta</p>
            <a href="pelanggan.php?menu=pesan_kamar" class="btn-primary" style="margin-top:15px;">Pesan Kamar Sekarang</a>
        </div>

    <?php elseif ($active === 'pesan_kamar'): ?>
        <div class="card">
            <h2 class="section-title">Pesan Kamar - Langkah 1: Pilih Tanggal & Jumlah Tamu</h2>
            <form method="POST">
                <div class="booking-grid">
                    <div class="booking-field">
                        <label for="check_in">Check-in</label>
                        <input type="date" id="check_in" name="check_in" required>
                    </div>
                    <div class="booking-field">
                        <label for="check_out">Check-out</label>
                        <input type="date" id="check_out" name="check_out" required>
                    </div>
                    <div class="booking-field">
                        <label for="dewasa">Dewasa</label>
                        <select id="dewasa" name="dewasa" required>
                            <option value="1">1</option>
                            <option value="2">2</option>
                        </select>
                    </div>
                    <div class="booking-field">
                        <label for="anak">Anak</label>
                        <select id="anak" name="anak" required>
                            <option value="0">0</option>
                            <option value="1">1</option>
                            <option value="2">2</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn-primary">Cari Kamar Tersedia</button>
            </form>
        </div>

        <?php if ($kamar_tersedia !== null): ?>
        <div class="card">
            <h2 class="section-title">Langkah 2: Pilih Kamar (Bisa Lebih dari 1) & Metode Pembayaran</h2>
            <p>Tanggal: <strong><?= $check_in ?> s/d <?= $check_out ?></strong> | Tamu: <strong><?= $dewasa ?> Dewasa, <?= $anak ?> Anak</strong></p>
            <p style="color:#e74c3c;font-weight:bold;">*Batas pembayaran dan konfirmasi dari pihak hotel maks 1 jam setelah pemesanan.</p>

            <div class="filter-box">
                <label for="filterTipe">Filter Tipe Kamar:</label>
                <select id="filterTipe" onchange="filterTipeKamar()">
                    <option value="Semua">Semua Tipe Kamar</option>
                    <option value="Deluxe Room">Deluxe Room</option>
                    <option value="Executive Room">Executive Room</option>
                    <option value="Corner Suite">Corner Suite</option>
                    <option value="Tentrem Suite">Tentrem Suite</option>
                    <option value="Grand Suite">Grand Suite</option>
                    <option value="Presidential Suite">Presidential Suite</option>
                </select>
            </div>

            <form method="POST" action="proses_pelanggan.php?aksi=pesan" id="formPesan">
                <input type="hidden" name="check_in" id="hidden_check_in" value="<?= $check_in ?>">
                <input type="hidden" name="check_out" id="hidden_check_out" value="<?= $check_out ?>">
                <input type="hidden" name="dewasa" value="<?= $dewasa ?>">
                <input type="hidden" name="anak" value="<?= $anak ?>">

                <div class="kamar-grid" id="kamarContainer">
                    <?php foreach ($kamar_tersedia as $k): ?>
                    <div class="kamar-card kamar-item" data-tipe="<?= $k['tipe_kamar'] ?>">
                        <label class="check-kamar">
                            <input type="checkbox" name="kamar_ids[]" value="<?= $k['id'] ?>"
                                   data-harga="<?= (int)$k['harga'] ?>"
                                   onchange="hitungTotal()">
                            Pilih Kamar Ini
                        </label>
                        <img src="<?= $k['foto_url'] ?>">
                        <h4>Kamar <?= $k['nomor_kamar'] ?> - <?= $k['tipe_kamar'] ?></h4>
                        <p>Rp <?= number_format($k['harga']) ?>/malam</p>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="ringkasan-pilih">
                    <div>
                        <h3 id="labelTotal">Total: Rp 0</h3>
                        <small id="labelJumlahKamar">0 kamar dipilih</small>
                    </div>
                    <div>
                        <select name="metode" required style="padding:10px 14px;border-radius:6px;border:1px solid #38bdf8;margin-right:10px;">
                            <option value="">-- Pilih Metode Pembayaran --</option>
                            <option value="QRIS">QRIS</option>
                            <option value="GoPay">GoPay</option>
                            <option value="DANA">DANA</option>
                            <option value="OVO">OVO</option>
                            <option value="Bank BNI">Bank BNI</option>
                            <option value="Bank Mandiri">Bank Mandiri</option>
                            <option value="Bank BRI">Bank BRI</option>
                        </select>
                        <button type="submit" class="btn-primary">Pesan & Bayar Semua Kamar</button>
                    </div>
                </div>
            </form>
        </div>
        <?php endif; ?>

    <?php elseif ($active === 'riwayat'): ?>
        <div class="card">
            <h2 class="section-title">Riwayat Pemesanan</h2>
            <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Kamar</th><th>Tanggal</th><th>Tamu</th><th>Total</th><th>Metode</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($riwayat as $r): ?>
                <tr>
                    <td><?= $r['daftar_kamar'] ? "Kamar: " . htmlspecialchars($r['daftar_kamar']) : ($r['nomor_kamar'] . ' (' . $r['tipe_kamar'] . ')') ?></td>
                    <td><?= $r['check_in'] ?> s/d <?= $r['check_out'] ?></td>
                    <td><?= $r['jumlah_dewasa'] ?> Dewasa, <?= $r['jumlah_anak'] ?> Anak</td>
                    <td>Rp <?= number_format($r['total_bayar'] ?? 0) ?></td>
                    <td><?= $r['metode_pembayaran'] ?: '-' ?></td>
                    <td>
                        <?php if ($r['status_pemesanan'] === 'Menunggu Pembayaran'): ?>
                            <span class="status-badge status-wait">Menunggu Pembayaran</span>
                            <div class="timer-box" data-batas="<?= $r['batas_bayar'] ?>">Menghitung waktu...</div>
                            <div class="payment-box">
                                <?php if ($r['metode_pembayaran'] === 'QRIS'): ?>
                                    <h5>Scan QRIS:</h5><div class="qris-mock">[ QRIS SIMULASI ]</div>
                                <?php elseif (in_array($r['metode_pembayaran'], ['GoPay','DANA','OVO'])): ?>
                                    <h5>Kirim ke <?= $r['metode_pembayaran'] ?>:</h5><div class="code">0812-3456-7890</div>
                                <?php else: ?>
                                    <h5>Nomor Tagihan:</h5><div class="code"><?= $r['nomor_tagihan'] ?></div>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($r['status_pemesanan'] === 'Menunggu Konfirmasi'): ?>
                            <span class="status-badge status-wait">Menunggu Konfirmasi Admin</span>
                            <div class="timer-box" data-batas="<?= $r['batas_bayar'] ?>">Menghitung waktu...</div>
                        <?php elseif ($r['status_pemesanan'] === 'ACC'): ?>
                            <span class="status-badge status-acc">ACC / Terkonfirmasi</span>
                        <?php elseif ($r['status_pemesanan'] === 'Dibatalkan'): ?>
                            <span class="status-badge status-reject">Dibatalkan</span><br>
                            <small>Dana Kembali (70%): Rp <?= number_format($r['dana_kembali'] ?? 0) ?></small>
                        <?php else: ?>
                            <?= $r['status_pemesanan'] ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($r['status_pemesanan'] === 'Menunggu Pembayaran'): ?>
                        <form method="POST" action="proses_pelanggan.php?aksi=bayar&id=<?= $r['id'] ?>">
                            <button type="submit" class="btn-pay">Saya Sudah Bayar</button>
                        </form>
                        <?php endif; ?>
                        <?php if ($r['status_pemesanan'] === 'ACC'): ?>
                        <a href="pelanggan.php?menu=batal&id=<?= $r['id'] ?>" class="btn-cancel">Batalkan Pesanan</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            <p style="margin-top:10px;font-size:13px;color:#64748b;">*Pembatalan setelah pembayaran akan dikenakan potongan 30% (dana kembali 70%).</p>
        </div>

    <?php elseif ($active === 'batal' && $pesanan_batal): ?>
        <div class="card">
            <h2 class="section-title">Formulir Pembatalan & Pengembalian Dana</h2>
            <p>Kamar: <strong><?= $pesanan_batal['daftar_kamar'] ?: $pesanan_batal['nomor_kamar'] ?></strong><br>
               Total Bayar: <strong>Rp <?= number_format($pesanan_batal['total_bayar'] ?? 0) ?></strong><br>
               Dana Kembali (70%): <strong style="color:#16a34a;">Rp <?= number_format($dana_70) ?></strong></p>
            <form method="POST" action="proses_pelanggan.php?aksi=batal&id=<?= $pesanan_batal['id'] ?>">
                <label>Jenis Pengembalian</label>
                <select name="rekening_jenis" id="rekening_jenis" onchange="updatePilihanRekening()" required style="width:100%;padding:10px;margin-bottom:10px;">
                    <option value="">-- Pilih --</option><option value="Bank">Bank</option><option value="E-Wallet">E-Wallet</option>
                </select>
                <label>Nama Bank / E-Wallet</label>
                <select name="rekening_nama" id="rekening_nama" required style="width:100%;padding:10px;margin-bottom:10px;">
                    <option value="">-- Pilih Jenis Dulu --</option>
                </select>
                <label>Nomor Rekening / E-Wallet</label>
                <input type="text" name="rekening_nomor" required style="width:100%;padding:10px;margin-bottom:10px;">
                <label>Nama Pemilik Rekening</label>
                <input type="text" name="rekening_pemilik" required style="width:100%;padding:10px;margin-bottom:10px;">
                <button type="submit" class="btn-cancel">Konfirmasi Pembatalan</button>
                <a href="pelanggan.php?menu=riwayat" class="btn-primary">Kembali</a>
            </form>
        </div>
    <?php endif; ?>
</main>

<script>
function hitungMalam() {
    const inEl = document.getElementById('hidden_check_in');
    const outEl = document.getElementById('hidden_check_out');
    if (!inEl || !outEl) return 1;
    const valIn = inEl.value.trim();
    const valOut = outEl.value.trim();
    if (!valIn || !valOut) return 1;
    const d1 = new Date(valIn + 'T00:00:00');
    const d2 = new Date(valOut + 'T00:00:00');
    if (isNaN(d1.getTime()) || isNaN(d2.getTime())) return 1;
    const malam = Math.round((d2.getTime() - d1.getTime()) / (1000 * 60 * 60 * 24));
    return malam > 0 ? malam : 1;
}
function hitungTotal() {
    const malam = hitungMalam();
    let total = 0;
    let jumlahKamar = 0;
    document.querySelectorAll('input[name="kamar_ids[]"]:checked').forEach(cb => {
        const hargaRaw = cb.getAttribute('data-harga');
        const harga = parseInt(hargaRaw, 10);
        if (!isNaN(harga)) {
            total += harga * malam;
            jumlahKamar++;
        }
    });
    const elTotal = document.getElementById('labelTotal');
    const elJumlah = document.getElementById('labelJumlahKamar');
    if (elTotal) elTotal.innerText = 'Total: Rp ' + total.toLocaleString('id-ID');
    if (elJumlah) elJumlah.innerText = jumlahKamar + ' kamar dipilih (' + malam + ' malam)';
}
function updateTimers() {
    const timers = document.querySelectorAll('.timer-box');
    const now = new Date().getTime();
    timers.forEach(el => {
        const batasStr = el.getAttribute('data-batas');
        if (!batasStr) return;
        const batasDate = new Date(batasStr.replace(' ', 'T')).getTime();
        const selisih = batasDate - now;
        if (selisih <= 0) { el.innerText = "Waktu Habis"; el.style.background = "#fee2e2"; el.style.color = "#991b1b"; }
        else {
            const jam = Math.floor(selisih / (1000*60*60));
            const menit = Math.floor((selisih % (1000*60*60)) / (1000*60));
            const detik = Math.floor((selisih % (1000*60)) / 1000);
            el.innerText = `Sisa Waktu: ${String(jam).padStart(2,'0')}:${String(menit).padStart(2,'0')}:${String(detik).padStart(2,'0')}`;
        }
    });
}
setInterval(updateTimers, 1000);
updateTimers();
function filterTipeKamar() {
    const tipe = document.getElementById('filterTipe').value;
    document.querySelectorAll('.kamar-item').forEach(item => {
        item.style.display = (tipe === 'Semua' || item.getAttribute('data-tipe') === tipe) ? '' : 'none';
    });
}
function updatePilihanRekening() {
    const jenis = document.getElementById('rekening_jenis');
    const namaSelect = document.getElementById('rekening_nama');
    if (!jenis || !namaSelect) return;
    const pilihanBank = ['BNI','Mandiri','BRI','BCA'];
    const pilihanEwallet = ['GoPay','DANA','OVO'];
    namaSelect.innerHTML = '';
    if (jenis.value === 'Bank') {
        namaSelect.innerHTML = '<option value="">-- Pilih Bank --</option>' + pilihanBank.map(b => `<option value="${b}">${b}</option>`).join('');
    } else if (jenis.value === 'E-Wallet') {
        namaSelect.innerHTML = '<option value="">-- Pilih E-Wallet --</option>' + pilihanEwallet.map(e => `<option value="${e}">${e}</option>`).join('');
    } else {
        namaSelect.innerHTML = '<option value="">-- Pilih Jenis Dulu --</option>';
    }
}
</script>
</body>
</html>