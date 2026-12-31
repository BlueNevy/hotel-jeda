<?php
require 'config.php';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Hotel Jeda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-bg">
    <main class="auth-container">
        <h1>Daftar Akun Pelanggan</h1>
        <p>Hotel Jeda</p>

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="proses_register.php">
            <label for="nama" class="visually-hidden">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" placeholder="Nama Lengkap" autocomplete="name" required autofocus>

            <label for="email" class="visually-hidden">Email</label>
            <input type="email" id="email" name="email" placeholder="Email" autocomplete="email" required>

            <label for="password" class="visually-hidden">Password</label>
            <input type="password" id="password" name="password" placeholder="Password" autocomplete="new-password" required>

            <label for="no_ktp" class="visually-hidden">Nomor KTP</label>
            <input type="text" id="no_ktp" name="no_ktp" placeholder="Nomor KTP" required>

            <label for="no_hp" class="visually-hidden">Nomor HP</label>
            <input type="tel" id="no_hp" name="no_hp" placeholder="Nomor HP" autocomplete="tel" required>

            <button type="submit">Daftar</button>
        </form>

        <p class="auth-footer">
            Sudah punya akun? <a href="index.php">Login di sini</a>
        </p>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>