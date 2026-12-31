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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Hotel Jeda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --sky-blue:#38bdf8; --sky-dark:#0284c7; --sky-light:#e0f2fe; --white:#fff; --text-dark:#1e293b; --text-muted:#64748b; --border-color:#bae6fd; }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; }
        body { background:#f0f9ff; color:var(--text-dark); overflow-x:hidden; }
        .sidebar { width:250px; background:linear-gradient(180deg,#0284c7 0%,#38bdf8 100%); color:#fff; display:flex; flex-direction:column; padding:20px 0; position:fixed; height:100vh; left:0; top:0; z-index:2000; transition:transform .3s ease; }
        .sidebar h2 { text-align:center; margin-bottom:25px; font-size:22px; }
        .sidebar a { color:#fff; text-decoration:none; padding:14px 25px; display:block; font-size:15px; border-left:4px solid transparent; }
        .sidebar a:hover, .sidebar a.active { background:rgba(255,255,255,.2); border-left:4px solid #fff; font-weight:bold; }
        .sidebar .logout-btn { margin-top:auto; background:#fff; color:var(--sky-dark); text-align:center; border-radius:8px; margin:20px; padding:12px; font-weight:bold; }
        .main-content { margin-left:250px; padding:30px; width:calc(100% - 250px); }
        .menu-toggle { display:none; position:fixed; top:12px; left:12px; z-index:2100; background:#0284c7; color:#fff; border:none; padding:10px 14px; font-size:20px; border-radius:8px; cursor:pointer; box-shadow:0 2px 6px rgba(0,0,0,.25); }
        .sidebar-overlay { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,.45); z-index:1500; }
        .card { background:#fff; padding:25px; border-radius:12px; margin-bottom:25px; box-shadow:0 4px 12px rgba(2,132,199,.08); border:1px solid var(--sky-light); }
        .section-title { font-size:22px; margin-bottom:20px; border-bottom:2px solid var(--sky-light); padding-bottom:10px; color:var(--sky-dark); }
        .summary-boxes { display:flex; gap:20px; margin-bottom:25px; }
        .box { flex:1; background:var(--sky-light); padding:20px; text-align:center; border-radius:10px; border:1px solid var(--border-color); }
        .box h3 { font-size:32px; color:var(--sky-dark); }
        .calendar-grid { display:grid; grid-template-columns:repeat(7,1fr); gap:6px; margin-top:15px; }
        .cal-day { padding:15px 5px; text-align:center; border-radius:6px; font-weight:bold; color:#fff; background:#22c55e; }
        .cal-day.merah { background:#ef4444; }
        .cal-header { font-weight:bold; text-align:center; padding:10px; background:var(--sky-light); color:var(--sky-dark); border-radius:6px; }
        .calendar-nav { display:flex; align-items:center; gap:15px; margin-bottom:10px; flex-wrap:wrap; }
        .calendar-nav select { padding:8px 14px; font-size:15px; border-radius:8px; border:2px solid #38bdf8; font-weight:bold; background:#fff; color:#0f172a; }
        .calendar-nav label { font-weight:bold; color:#0284c7; }
        .filter-lantai { margin-bottom:20px; }
        .filter-lantai select { padding:8px 15px; border-radius:8px; border:1px solid var(--sky-blue); }
        .kamar-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:18px; }
        .kamar-card { border:1px solid var(--border-color); padding:15px; border-radius:10px; background:#fff; display:flex; flex-direction:column; }
        .kamar-card img { width:100%; height:150px; object-fit:cover; border-radius:8px; margin-bottom:12px; }
        .kamar-card h4 { font-size:16px; color:var(--sky-dark); margin-bottom:5px; }
        .kamar-card p { font-size:13px; color:var(--text-muted); margin-bottom:5px; }
        .kamar-card form { margin-top:auto; display:flex; gap:6px; padding-top:10px; }
        .kamar-card select, .kamar-card button { padding:6px; font-size:13px; border-radius:6px; }
        .kamar-card button { background:var(--sky-dark); color:#fff; border:none; cursor:pointer; }
        .table { width:100%; border-collapse:collapse; }
        .table th, .table td { border:1px solid var(--sky-light); padding:12px; text-align:left; font-size:14px; }
        .table th { background:var(--sky-light); color:var(--sky-dark); }
        .btn-acc { background:#22c55e; color:#fff; border:none; padding:8px 12px; border-radius:6px; cursor:pointer; }
        .badge-tersedia { color:#16a34a; font-weight:bold; }
        .badge-terisi { color:#dc2626; font-weight:bold; }
        .refund-info { margin-top:6px; padding:8px; background:#f0f9ff; border:1px solid #bae6fd; border-radius:6px; font-size:12px; color:#0c4a6e; line-height:1.5; }
        .filter-tanggal-box { display:flex; align-items:center; gap:10px; flex-wrap:wrap; background:#e0f2fe; padding:12px 15px; border-radius:8px; margin-bottom:20px; }
        .filter-tanggal-box input[type="date"] { padding:7px 10px; border:1px solid #38bdf8; border-radius:6px; }
        .filter-tanggal-box button { background:#0284c7; color:#fff; border:none; padding:8px 14px; border-radius:6px; cursor:pointer; font-weight:bold; }
        @media screen and (max-width:768px) {
            .menu-toggle { display:block !important; }
            .sidebar { transform:translateX(-100%) !important; width:260px !important; }
            .sidebar.open { transform:translateX(0) !important; }
            .sidebar-overlay.open { display:block !important; }
            .main-content { margin-left:0 !important; width:100% !important; max-width:100vw !important; padding:70px 12px 20px 12px !important; }
            .summary-boxes { flex-direction:column !important; gap:10px !important; }
            .kamar-grid { grid-template-columns:1fr !important; }
            .table { display:block !important; overflow-x:auto !important; white-space:nowrap !important; }
            .calendar-grid { gap:3px !important; }
            .cal-day { padding:8px 2px !important; font-size:12px !important; }
            .cal-header { padding:6px !important; font-size:11px !important; }
            .card { padding:15px !important; }
            .section-title { font-size:18px !important; }
        }
    </style>
</head>
<body>
<button class="menu-toggle" onclick="toggleMenu()">☰</button>
<div class="sidebar-overlay" id="overlay" onclick="toggleMenu()"></div>
<div class="sidebar" id="sidebar">
    <h2>Hotel Jeda</h2>
    <a href="javascript:void(0)" onclick="bukaMenu('dashboard'); return false;" id="nav-dashboard" class="active">Dashboard</a>
    <a href="javascript:void(0)" onclick="bukaMenu('kamar'); return false;" id="nav-kamar">Kamar</a>
    <a href="javascript:void(0)" onclick="bukaMenu('laporan'); return false;" id="nav-laporan">Laporan Pemesanan</a>
    <a href="javascript:void(0)" onclick="bukaMenu('konfirmasi'); return false;" id="nav-konfirmasi">Konfirmasi</a>
    <a href="logout.php" class="logout-btn">Logout</a>
</div>
<div class="main-content">
    <?php if (isset($_SESSION['flash'])): ?>
        <div class="alert alert-<?= $_SESSION['flash']['type'] ?>"><?= $_SESSION['flash']['msg'] ?></div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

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
                <option value="0">Januari</option><option value="1">Februari</option><option value="2">Maret</option>
                <option value="3">April</option><option value="4">Mei</option><option value="5">Juni</option>
                <option value="6">Juli</option><option value="7">Agustus</option><option value="8">September</option>
                <option value="9">Oktober</option><option value="10">November</option><option value="11">Desember</option>
            </select>
            <label for="pilihTahun">Tahun:</label>
            <select id="pilihTahun" onchange="pilihBulanTahun()"></select>
        </div>
        <p style="font-size:13px;color:#64748b;margin-bottom:10px;">*Merah = Terisi, Hijau = Kosong</p>
        <div class="calendar-grid" id="calendar" data-kalender='<?= json_encode($kalender_data) ?>'></div>
    </div>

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

    <div id="section-laporan" class="card" style="display:none;">
        <h2 class="section-title">Laporan Pemesanan</h2>
        <div style="overflow-x:auto;">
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
    </div>

    <div id="section-konfirmasi" class="card" style="display:none;">
        <h2 class="section-title">Konfirmasi Pemesanan (Menunggu ACC)</h2>
        <div style="overflow-x:auto;">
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
</div>
<script>
function toggleMenu() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('open');
}
function bukaMenu(menu) {
    ['dashboard','kamar','laporan','konfirmasi'].forEach(m => {
        document.getElementById('section-' + m).style.display = 'none';
        document.getElementById('nav-' + m).classList.remove('active');
    });
    document.getElementById('section-' + menu).style.display = 'block';
    document.getElementById('nav-' + menu).classList.add('active');
    if (window.innerWidth <= 768) {
        document.getElementById('sidebar').classList.remove('open');
        document.getElementById('overlay').classList.remove('open');
    }
}
function tampilkanLantai() {
    var lantai = document.getElementById('pilihLantai').value;
    document.querySelectorAll('.lantai-group').forEach(el => el.style.display = 'none');
    document.getElementById('lt-' + lantai).style.display = 'block';
}
const calendarEl = document.getElementById('calendar');
const kalenderData = JSON.parse(calendarEl.getAttribute('data-kalender'));
const pilihBulan = document.getElementById('pilihBulan');
const pilihTahun = document.getElementById('pilihTahun');
const dayNames = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];
let currentDate = new Date();
let currentYear = currentDate.getFullYear();
let currentMonth = currentDate.getMonth();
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
bukaMenu('dashboard');
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.has('tanggal')) bukaMenu('kamar');
</script>
</body>
</html>