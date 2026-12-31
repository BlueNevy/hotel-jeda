<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

$db_file = __DIR__ . '/hotel.db';
try {
    $pdo = new PDO('sqlite:' . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode=WAL;');
} catch (PDOException $e) {
    die('Database error: ' . $e->getMessage());
}

function cek_login($role = null)
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }

    if ($role && $_SESSION['role'] !== $role) {
        header('Location: index.php');
        exit;
    }
}

function generate_nomor_tagihan()
{
    return (string) rand(8000000000, 9999999999);
}

function cek_kadaluarsa($pdo)
{
    $now = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare("SELECT * FROM pemesanan WHERE status_pemesanan='Menunggu Pembayaran' AND batas_bayar < ?");
    $stmt->execute([$now]);
    $expired = $stmt->fetchAll();
    foreach ($expired as $p) {
        $pdo->prepare("UPDATE pemesanan SET status_pemesanan='Dibatalkan' WHERE id=?")->execute([$p['id']]);
        $pdo->prepare("UPDATE kamar SET status='Tersedia' WHERE id=?")->execute([$p['kamar_id']]);
    }
}

function kirim_ke_spreadsheet($data)
{
    require_once __DIR__ . '/vendor/autoload.php';

    $spreadsheetId = '1yu7uy4NmjvSlgIBl0a1a6oc-HWB3NJQVW6EDHmQf6Xc';
    $sheetName = 'Pemesanan';
    $credentialsPath = __DIR__ . '/credentials.json';

    $client = new Google\Client();
    $client->setAuthConfig($credentialsPath);
    $client->addScope(Google\Service\Sheets::SPREADSHEETS);

    $service = new Google\Service\Sheets($client);

    $values = [[
        date('Y-m-d H:i:s'),
        $data['nama_pemesan'] ?? '',
        $data['no_ktp'] ?? '',
        $data['no_hp'] ?? '',
        $data['nomor_kamar'] ?? '',
        $data['tipe_kamar'] ?? '',
        $data['check_in'] ?? '',
        $data['check_out'] ?? '',
        $data['jumlah_dewasa'] ?? '',
        $data['jumlah_anak'] ?? '',
        $data['metode_pembayaran'] ?? '',
        $data['nomor_tagihan'] ?? '',
        $data['total_bayar'] ?? '',
        $data['status_pemesanan'] ?? ''
    ]];

    $body = new Google\Service\Sheets\ValueRange(['values' => $values]);
    $params = ['valueInputOption' => 'RAW'];
    $range = $sheetName . '!A:N';

    $service->spreadsheets_values->append($spreadsheetId, $range, $body, $params);
}

function update_spreadsheet_status($data)
{
    require_once __DIR__ . '/vendor/autoload.php';

    $spreadsheetId = '1yu7uy4NmjvSlgIBl0a1a6oc-HWB3NJQVW6EDHmQf6Xc';
    $sheetName = 'Pemesanan';
    $credentialsPath = __DIR__ . '/credentials.json';

    $client = new Google\Client();
    $client->setAuthConfig($credentialsPath);
    $client->addScope(Google\Service\Sheets::SPREADSHEETS);

    $service = new Google\Service\Sheets($client);

    $response = $service->spreadsheets_values->get($spreadsheetId, $sheetName . '!A:N');
    $rows = $response->getValues();

    if ($rows) {
        foreach ($rows as $index => $row) {
            if (
                isset($row[1], $row[4], $row[6], $row[7]) &&
                $row[1] == $data['nama_pemesan'] &&
                $row[4] == $data['nomor_kamar'] &&
                $row[6] == $data['check_in'] &&
                $row[7] == $data['check_out']
            ) {
                $updateRange = $sheetName . '!N' . ($index + 1);
                $updateBody = new Google\Service\Sheets\ValueRange([
                    'values' => [[$data['status_pemesanan']]]
                ]);
                $service->spreadsheets_values->update(
                    $spreadsheetId,
                    $updateRange,
                    $updateBody,
                    ['valueInputOption' => 'RAW']
                );
                break;
            }
        }
    }
}
?>