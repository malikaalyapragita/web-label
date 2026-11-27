<?php
/**
 * index.php - halaman login.
 */
require_once __DIR__ . '/config.php';

if (is_login()) {
    redirect(base_url('barang.php'));
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_nama'] = $user['nama'];

        $tujuan = $_SESSION['redirect_after_login'] ?? null;
        unset($_SESSION['redirect_after_login']);
        redirect($tujuan ?: base_url('barang.php'));
    }

    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - Label Barang</title>
<link rel="stylesheet" href="<?= e(base_url('assets/style.css')) ?>">
</head>
<body class="layar-tengah">

<form class="kartu-auth" method="post" autocomplete="off">
    <?= csrf_field() ?>

    <?php if ($src = logo_url()): ?>
        <img class="logo-auth" src="<?= e($src) ?>" alt="Logo">
    <?php endif; ?>

    <h1 class="judul-auth">Aplikasi Label Barang</h1>
    <p class="teks-kecil"><?= e(setting('nama_instansi', '')) ?></p>

    <?php if ($error): ?>
        <div class="notif notif-gagal"><?= e($error) ?></div>
    <?php endif; ?>

    <label class="kolom">
        <span>Username</span>
        <input type="text" name="username" required autofocus
               value="<?= e($_POST['username'] ?? '') ?>">
    </label>

    <label class="kolom">
        <span>Password</span>
        <input type="password" name="password" required>
    </label>

    <button type="submit" class="tombol tombol-utama tombol-blok">Masuk</button>
</form>

</body>
</html>
