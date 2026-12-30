<?php require 'config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Hotel Jeda</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-bg">
<div class="auth-container">
    <h2>Hotel Jeda</h2>
    <p>Silakan Login ke Akun Anda</p>
    <?php if (isset($_SESSION['flash'])): ?>
        <div class="alert alert-<?= $_SESSION['flash']['type'] ?>"><?= $_SESSION['flash']['msg'] ?></div>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>
    <form method="POST" action="proses_login.php">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
    <p style="margin-top:15px;">Belum punya akun? <a href="register.php">Daftar di sini</a></p>
</div>
</body>
</html>