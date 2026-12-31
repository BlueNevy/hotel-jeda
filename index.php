<?php require 'config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hotel Jeda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --sky-blue:#38bdf8; --sky-dark:#0284c7; --sky-light:#e0f2fe; --white:#fff; --text-dark:#1e293b; --text-muted:#64748b; --border-color:#bae6fd; }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif; }
        body { background:#f0f9ff; color:var(--text-dark); }
        .auth-bg { display:flex; justify-content:center; align-items:center; height:100vh; background:linear-gradient(135deg,#38bdf8 0%,#0284c7 100%); }
        .auth-container { background:var(--white); padding:35px 30px; border-radius:16px; width:360px; max-width:92%; text-align:center; box-shadow:0 10px 25px rgba(0,0,0,0.15); }
        .auth-container h2 { color:var(--sky-dark); margin-bottom:5px; font-size:24px; }
        .auth-container p { color:var(--text-muted); margin-bottom:20px; font-size:14px; }
        .auth-container input { width:100%; padding:12px 15px; margin:8px 0; border:1px solid var(--border-color); border-radius:8px; font-size:14px; background:#f8fafc; }
        .auth-container button { width:100%; padding:12px; background:var(--sky-dark); color:#fff; border:none; border-radius:8px; font-size:15px; font-weight:bold; cursor:pointer; margin-top:15px; }
        .auth-container a { color:var(--sky-dark); text-decoration:none; font-weight:bold; }
        .alert { padding:12px; margin-bottom:15px; border-radius:8px; font-size:14px; }
        .alert-success { background:#dcfce7; color:#166534; border:1px solid #86efac; }
        .alert-danger { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
    </style>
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