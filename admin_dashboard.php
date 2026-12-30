<?php
require 'config.php';
cek_login('admin');
cek_kadaluarsa($pdo);

$filter_tgl = $_GET['tanggal'] ?? date('Y-m-d');

$total_kamar = $pdo->query("SELECT COUNT(*) FROM kamar")->fetchColumn();
$kamar_terisi = $pdo->query("SELECT COUNT(*) FROM kamar WHERE status IN ('Terisi','Menunggu')")->fetchColumn();
$kamar_kosong = $total_kamar - $kamar_terisi;
$orang_menginap = $pdo->query("SELECT SUM(jumlah_orang) FROM pemesanan WHERE status_pemesanan='ACC'")->fetchColumn() ?: 0;

$pemesanan_acc = $pdo->query("SELECT * FROM pemesanan WHERE status_pemesanan IN ('ACC','Menunggu Konfirmasi')")->fetchAll();
$kalender_data = [];
foreach ($pemesanan_acc as $p) {
    $start = new DateTime($p['check_in']);
    $end = new DateTime($p['check_out']);
    $end->modify('+1 day');
    foreach (new DatePeriod($start, new DateInterval('P1D'), $end) as $dt) {
        $kalender_data[$dt->format('Y-m-d')][] = $p['nama_pemesan'];
    }
}

$laporan = $pdo->query("SELECT p.*, k.nomor_kamar, k.tipe_kamar FROM pemesanan p LEFT JOIN kamar k ON p.kamar_id = k.id ORDER BY p.id DESC")->fetchAll();
$konfirmasi_list = $pdo->query("SELECT p.*, k.nomor_kamar, k.tipe_kamar FROM pemesanan p LEFT JOIN kamar k ON p.kamar_id = k.id WHERE p.status_pemesanan='Menunggu Konfirmasi'")->fetchAll();

$stmt_terpakai = $pdo->prepare("SELECT DISTINCT kamar_id FROM pemesanan WHERE status_pemesanan IN ('ACC','Menunggu Konfirmasi','Menunggu Pembayaran') AND check_in <= ? AND check_out > ?");
$stmt_terpakai->execute([$filter_tgl, $filter_tgl]);
$terpakai = $stmt_terpakai->fetchAll(PDO::FETCH_COLUMN);
$kamar_id_terpakai = array_flip($terpakai);

$lantai_data = [];
for ($lt = 1; $lt <= 5; $lt++) {
    $stmt = $pdo->prepare("SELECT * FROM kamar WHERE lantai=? ORDER BY CAST(nomor_kamar AS INTEGER)");
    $stmt->execute([$lt]);
    $rows = $stmt->fetchAll();
    foreach ($rows as &$r) {
        $r['status_tampil'] = isset($kamar_id_terpakai[$r['id']]) ? 'Terisi' : 'Tersedia';
    }
    $lantai_data[$lt] = $rows;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Hotel Jeda</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .calendar-nav { display: flex; align-items: center; gap: 15px; margin-bottom: 10px; flex-wrap: wrap; }
        .calendar-nav button { background: #0284c7; color: white; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .calendar-nav select { padding: 8px 14px; font-size: 15px; border-radius: 8px; border: 2px solid #38bdf8; font-weight: bold; background: white; color: #0f172a; }
        .calendar-nav label { font-weight: bold; color: #0284c7; }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>Hotel Jeda</h2>
    <a href="#" onclick="bukaMenu('dashboard')" id="nav-dashboard" class="active">Dashboard</a>
    <a href="#" onclick="bukaMenu('kamar')" id="nav-kamar">Kamar</a>
    <a href="#" onclick="bukaMenu('laporan')" id="nav-laporan">Laporan Pemesanan</a>
    <a href="#" onclick="bukaMenu('konfirmasi')" id="nav-konfirmasi">Konfirmasi</a>
    <a href="logout.php" class="logout-btn">Logout</a>
</div>
<div class="main-content">
    <?php if (isset($_SESSION['flash'])): ?>
        <div class="alert alert-<?= $_SESSION['flash']['type'] ?>"><?= $_SESSION['flash']['msg'] ?></div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <!-- DASHBOARD -->
    <div id="section-dashboard" class="card">
        <h2 class="section-title">Dashboard</h2>
        <div class="summary-boxes">
            <div class="box"><h3><?= $orang_menginap ?></h3><p>Orang Menginap</p></div>
            <div class="box"><h3><?= $kamar_terisi ?></h3><p>Kamar Terisi/Menunggu</p></div>
            <div class="box"><h3><?= $kamar_kosong ?></h3><p>Kamar Kosong</p></div>
            <div class="box"><h3><?= $total_kamar ?></h3><p>Total Kamar</p></div>
        </div>

        <div class="calendar-nav">
            <label for="pilihBulan">Pilih Bulan:</label>
            <select id="pilihBulan" onchange="pilihBulanTahun()">
                <option value="0">Januari</option>
                <option value="1">Februari</option>
                <option value="2">Maret</option>
                <option value="3">April</option>
                <option value="4">Mei</option>
                <option value="5">Juni</option>
                <option value="6">Juli</option>
                <option value="7">Agustus</option>
                <option value="8">September</option>
                <option value="9">Oktober</option>
                <option value="10">November</option>
                <option value="11">Desember</option>
            </select>

            <label for="pilihTahun">Tahun:</label>
            <select id="pilihTahun" onchange="pilihBulanTahun()"></select>
        </div>

        <p style="font-size:13px;color:#64748b;margin-bottom:10px;">*Merah = Terisi, Hijau = Kosong</p>
        <div class="calendar-grid" id="calendar" data-kalender='<?= json_encode($kalender_data) ?>'></div>
    </div>

    <!-- KAMAR -->
    <div id="section-kamar" class="card" style="display:none;">
        <h2 class="section-title">Manajemen Kamar (100 Kamar)</h2>
        <form method="GET" class="filter-tanggal-box">
            <label for="tanggal">Filter Tanggal Ketersediaan:</label>
            <input type="date" id="tanggal" name="tanggal" value="<?= $filter_tgl ?>">
            <button type="submit">Tampilkan</button>
            <span style="font-size:13px;color:#475569;">Menampilkan status kamar pada tanggal: <strong><?= $filter_tgl ?></strong></span>
        </form>
        <div class="filter-lantai">
            <label>Pilih Lantai:</label>
            <select id="pilihLantai" onchange="tampilkanLantai()">
                <option value="1">Lantai 1 - Deluxe Room (101 - 120)</option>
                <option value="2">Lantai 2 - Deluxe Room (201 - 220)</option>
                <option value="3">Lantai 3 - Executive Room (301 - 320)</option>
                <option value="4">Lantai 4 - Corner & Tentrem Suite (401 - 420)</option>
                <option value="5">Lantai 5 - Grand & Presidential Suite (501 - 520)</option>
            </select>
        </div>
        <?php foreach ($lantai_data as $lt => $kamars): ?>
        <div class="lantai-group" id="lt-<?= $lt ?>" style="display:<?= $lt == 1 ? 'block' : 'none' ?>;">
            <div class="kamar-grid">
                <?php foreach ($kamars as $k): ?>
                <div class="kamar-card">
                    <img src="<?= htmlspecialchars($k['foto_url']) ?>" alt="Kamar">
                    <h4>Kamar <?= $k['nomor_kamar'] ?></h4>
                    <p><strong><?= $k['tipe_kamar'] ?></strong></p>
                    <p>Rp <?= number_format($k['harga']) ?>/malam</p>
                    <p>Status (<?= $filter_tgl ?>):
                        <strong class="<?= $k['status_tampil'] === 'Terisi' ? 'badge-terisi' : 'badge-tersedia' ?>">
                            <?= $k['status_tampil'] ?>
                        </strong>
                    </p>
                    <form method="POST" action="proses_admin.php?aksi=update_status">
                        <input type="hidden" name="kamar_id" value="<?= $k['id'] ?>">
                        <input type="hidden" name="tanggal_filter" value="<?= $filter_tgl ?>">
                        <select name="status">
                            <option value="Tersedia" <?= $k['status']=='Tersedia'?'selected':'' ?>>Tersedia (Checkout)</option>
                            <option value="Terisi" <?= $k['status']=='Terisi'?'selected':'' ?>>Terisi</option>
                            <option value="Menunggu" <?= $k['status']=='Menunggu'?'selected':'' ?>>Menunggu</option>
                        </select>
                        <button type="submit">Ubah</button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- LAPORAN -->
    <div id="section-laporan" class="card" style="display:none;">
        <h2 class="section-title">Laporan Pemesanan</h2>
        <table class="table">
            <thead>
                <tr><th>Nama</th><th>No KTP</th><th>No HP</th><th>Kamar</th><th>Check In</th><th>Check Out</th><th>Jml Orang</th><th>Total</th><th>Metode</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php foreach ($laporan as $row): ?>
                <tr>
                    <td><?= htmlspecialchars($row['nama_pemesan']) ?></td>
                    <td><?= htmlspecialchars($row['no_ktp']) ?></td>
                    <td><?= htmlspecialchars($row['no_hp']) ?></td>
                    <td><?= $row['daftar_kamar'] ?: ($row['nomor_kamar'] . ' (' . $row['tipe_kamar'] . ')') ?></td>
                    <td><?= $row['check_in'] ?></td>
                    <td><?= $row['check_out'] ?></td>
                    <td><?= $row['jumlah_orang'] ?></td>
                    <td>Rp <?= number_format($row['total_bayar'] ?? 0) ?></td>
                    <td><?= $row['metode_pembayaran'] ?: '-' ?></td>
                    <td>
                        <strong><?= $row['status_pemesanan'] ?></strong>
                        <?php if ($row['status_pemesanan'] === 'Dibatalkan'): ?>
                        <div class="refund-info">
                            <strong>Pengembalian Dana (70%):</strong> Rp <?= number_format($row['dana_kembali'] ?? 0) ?><br>
                            <?php if ($row['rekening_nomor']): ?>
                                <strong>Metode:</strong> <?= $row['rekening_jenis'] ?> - <?= $row['rekening_nama'] ?><br>
                                <strong>No. Rek/E-Wallet:</strong> <?= $row['rekening_nomor'] ?><br>
                                <strong>Atas Nama:</strong> <?= $row['rekening_pemilik'] ?>
                            <?php else: ?>
                                <em>Belum ada informasi rekening pengembalian.</em>
                            <?php endif; ?>
                        </div>
                        <?php elseif ($row['status_pemesanan'] === 'Ditolak' && $row['dana_kembali']): ?>
                        <div class="refund-info"><strong>Dana Dikembalikan:</strong> Rp <?= number_format($row['dana_kembali']) ?></div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- KONFIRMASI -->
    <div id="section-konfirmasi" class="card" style="display:none;">
        <h2 class="section-title">Konfirmasi Pemesanan (Menunggu ACC)</h2>
        <table class="table">
            <thead><tr><th>Nama Pemesan</th><th>Kamar</th><th>Tanggal</th><th>Total</th><th>Metode</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($konfirmasi_list as $k): ?>
                <tr>
                    <td><?= htmlspecialchars($k['nama_pemesan']) ?></td>
                    <td><?= $k['daftar_kamar'] ?: ($k['nomor_kamar'] . ' - ' . $k['tipe_kamar']) ?></td>
                    <td><?= $k['check_in'] ?> s/d <?= $k['check_out'] ?></td>
                    <td>Rp <?= number_format($k['total_bayar'] ?? 0) ?></td>
                    <td><?= $k['metode_pembayaran'] ?></td>
                    <td>Menunggu Konfirmasi</td>
                    <td style="display:flex;gap:5px;">
                        <form method="POST" action="proses_admin.php?aksi=acc&id=<?= $k['id'] ?>">
                            <button type="submit" class="btn-acc">ACC</button>
                        </form>
                        <form method="POST" action="proses_admin.php?aksi=tolak&id=<?= $k['id'] ?>">
                            <button type="submit" style="background:#ef4444;color:white;border:none;padding:8px 12px;border-radius:6px;cursor:pointer;">Tolak</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function bukaMenu(menu) {
    ['dashboard','kamar','laporan','konfirmasi'].forEach(m => {
        document.getElementById('section-' + m).style.display = 'none';
        document.getElementById('nav-' + m).classList.remove('active');
    });
    document.getElementById('section-' + menu).style.display = 'block';
    document.getElementById('nav-' + menu).classList.add('active');
}
function tampilkanLantai() {
    var lantai = document.getElementById('pilihLantai').value;
    document.querySelectorAll('.lantai-group').forEach(el => el.style.display = 'none');
    document.getElementById('lt-' + lantai).style.display = 'block';
}

// === KALENDER DENGAN DROPDOWN BULAN & TAHUN ===
const calendarEl = document.getElementById('calendar');
const kalenderData = JSON.parse(calendarEl.getAttribute('data-kalender'));
const pilihBulan = document.getElementById('pilihBulan');
const pilihTahun = document.getElementById('pilihTahun');
const dayNames = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];

let currentDate = new Date();
let currentYear = currentDate.getFullYear();
let currentMonth = currentDate.getMonth();

// Isi dropdown tahun
for (let y = currentYear - 2; y <= currentYear + 5; y++) {
    const opt = document.createElement('option');
    opt.value = y;
    opt.innerText = y;
    if (y === currentYear) opt.selected = true;
    pilihTahun.appendChild(opt);
}
pilihBulan.value = currentMonth;

function pilihBulanTahun() {
    currentMonth = parseInt(pilihBulan.value);
    currentYear = parseInt(pilihTahun.value);
    renderKalender();
}

function renderKalender() {
    calendarEl.innerHTML = '';
    const firstDay = new Date(currentYear, currentMonth, 1).getDay();
    const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();

    dayNames.forEach(day => {
        const header = document.createElement('div');
        header.className = 'cal-header';
        header.innerText = day;
        calendarEl.appendChild(header);
    });
    for (let i = 0; i < firstDay; i++) calendarEl.appendChild(document.createElement('div'));
    for (let d = 1; d <= daysInMonth; d++) {
        const dateStr = `${currentYear}-${String(currentMonth + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
        const dayDiv = document.createElement('div');
        dayDiv.className = 'cal-day';
        dayDiv.innerText = d;
        if (kalenderData[dateStr] && kalenderData[dateStr].length > 0) {
            dayDiv.classList.add('merah');
            dayDiv.title = "Terisi";
        }
        calendarEl.appendChild(dayDiv);
    }
}

renderKalender();

const urlParams = new URLSearchParams(window.location.search);
if (urlParams.has('tanggal')) bukaMenu('kamar');
</script>
</body>
</html>