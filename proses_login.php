<?php
require 'config.php';

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

$stmt = $pdo->prepare("SELECT * FROM users WHERE email=?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['nama'] = $user['nama'];
    header(
        'Location: ' . (
            $user['role'] === 'admin'
                ? 'admin_dashboard.php'
                : 'pelanggan.php'
        )
    );
} else {
    $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Email atau Password salah!'];
    header('Location: index.php');
}
?>