<?php
require 'config.php';

try {
    $pdo->prepare(
        "INSERT INTO users (nama, email, password, role, no_ktp, no_hp) VALUES (?, ?, ?, 'pelanggan', ?, ?)"
    )
        ->execute([
            $_POST['nama'],
            $_POST['email'],
            password_hash($_POST['password'], PASSWORD_DEFAULT),
            $_POST['no_ktp'],
            $_POST['no_hp']
        ]);
    $_SESSION['flash'] = [
        'type' => 'success',
        'msg' => 'Pendaftaran berhasil! Silakan login.'
    ];
    header('Location: index.php');
} catch (PDOException $e) {
    $_SESSION['flash'] = [
        'type' => 'danger',
        'msg' => 'Email sudah terdaftar!'
    ];
    header('Location: register.php');
}
?>