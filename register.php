<?php require 'config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar - Hotel Jeda</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-bg">
<div class="auth-container">
    <h2>Daftar Akun Pelanggan</h2>
    <p>Hotel Jeda</p>
    <form method="POST" action="proses_register.php">
        <input type="text" name="nama" placeholder="Nama Lengkap" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="text" name="no_ktp" placeholder="Nomor KTP" required>
        <input type="text" name="no_hp" placeholder="Nomor HP" required>
        <button type="submit">Daftar</button>
    </form>
    <p style="margin-top:15px;">Sudah punya akun? <a href="index.php">Login di sini</a></p>
</div>
</body>
</html>