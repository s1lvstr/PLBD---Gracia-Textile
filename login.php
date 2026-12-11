<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (user_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$mode = ($_GET['mode'] ?? '') === 'register' ? 'register' : 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = ($_POST['mode'] ?? 'login') === 'register' ? 'register' : 'login';

    if ($mode === 'register') {
        $name = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['no_hp'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '' || $email === '' || $phone === '' || strlen($password) < 6) {
            $error = 'Lengkapi semua data dan gunakan password minimal 6 karakter.';
        } else {
            $check = $pdo->prepare('SELECT id_pengguna FROM pengguna WHERE email=?');
            $check->execute([$email]);

            if ($check->fetch()) {
                $error = 'Email tersebut sudah terdaftar.';
            } else {
                $insert = $pdo->prepare(
                    'INSERT INTO pengguna (nama, email, password_hash, no_hp, role)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $insert->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $phone,
                    'pelanggan',
                ]);

                $success = 'Pendaftaran berhasil. Silakan masuk.';
                $mode = 'login';
            }
        }
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $statement = $pdo->prepare(
            "SELECT * FROM pengguna WHERE email=? AND role='pelanggan' LIMIT 1"
        );
        $statement->execute([$email]);
        $user = $statement->fetch();
        $valid = false;

        if ($user) {
            $stored = $user['password_hash'];
            $valid = (strlen($stored) === 32 && ctype_xdigit($stored))
                ? hash_equals(strtolower($stored), md5($password))
                : password_verify($password, $stored);

            if ($valid && strlen($stored) === 32) {
                $update = $pdo->prepare(
                    'UPDATE pengguna SET password_hash=? WHERE id_pengguna=?'
                );
                $update->execute([
                    password_hash($password, PASSWORD_DEFAULT),
                    $user['id_pengguna'],
                ]);
            }
        }

        if ($valid) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id_pengguna'];
            $_SESSION['user_name'] = $user['nama'];
            $_SESSION['user_role'] = $user['role'];

            $cartStatement = $pdo->prepare(
                'SELECT id_keranjang FROM keranjang WHERE id_pengguna=?'
            );
            $cartStatement->execute([$user['id_pengguna']]);
            $cartId = $cartStatement->fetchColumn();

            if (!$cartId) {
                $createCart = $pdo->prepare(
                    'INSERT INTO keranjang (id_pengguna) VALUES (?)'
                );
                $createCart->execute([$user['id_pengguna']]);
                $cartId = (int) $pdo->lastInsertId();
            }

            foreach ($_SESSION['guest_cart'] ?? [] as $variantId => $quantity) {
                $itemStatement = $pdo->prepare(
                    'SELECT id_item_keranjang, jumlah
                     FROM item_keranjang
                     WHERE id_keranjang=? AND id_varian=?'
                );
                $itemStatement->execute([$cartId, $variantId]);
                $existing = $itemStatement->fetch();

                if ($existing) {
                    $update = $pdo->prepare(
                        'UPDATE item_keranjang SET jumlah=? WHERE id_item_keranjang=?'
                    );
                    $update->execute([
                        (float) $existing['jumlah'] + (float) $quantity,
                        $existing['id_item_keranjang'],
                    ]);
                } else {
                    $insert = $pdo->prepare(
                        'INSERT INTO item_keranjang (id_keranjang, id_varian, jumlah)
                         VALUES (?, ?, ?)'
                    );
                    $insert->execute([$cartId, $variantId, $quantity]);
                }
            }
            unset($_SESSION['guest_cart']);

            $redirect = $_SESSION['login_redirect'] ?? 'keranjang.php';
            unset($_SESSION['login_redirect']);
            header('Location: ' . $redirect);
            exit;
        }

        $error = 'Email atau password tidak sesuai.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $mode === 'register' ? 'Daftar' : 'Masuk' ?> | Gracia Textile</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <a class="brand" href="index.php">
            <span class="brand-mark">G</span>
            <span>gracia <span class="brand-light">textile</span><small>PELANGGAN</small></span>
        </a>

        <h1><?= $mode === 'register' ? 'Buat akun.' : 'Selamat datang.' ?></h1>
        <p><?= $mode === 'register' ? 'Daftar untuk menyimpan keranjang belanja.' : 'Masuk untuk melanjutkan belanja.' ?></p>

        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert"><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($mode === 'register'): ?>
            <form method="post">
                <input type="hidden" name="mode" value="register">
                <div class="form-group">
                    <label>Nama lengkap</label>
                    <input class="form-control" type="text" name="nama" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input class="form-control" type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>No. HP</label>
                    <input class="form-control" type="tel" name="no_hp" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input class="form-control" type="password" name="password" minlength="6" required>
                </div>
                <button class="button" type="submit">Daftar Sekarang</button>
            </form>
            <a class="back-link" href="login.php">Sudah punya akun? Masuk</a>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="mode" value="login">
                <div class="form-group">
                    <label>Email</label>
                    <input class="form-control" type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input class="form-control" type="password" name="password" required>
                </div>
                <button class="button" type="submit">Masuk</button>
            </form>
            <a class="back-link" href="login.php?mode=register">Belum punya akun? Daftar</a>
        <?php endif; ?>

        <a class="back-link" href="index.php">← Kembali ke halaman toko</a>
    </div>
</body>
</html>
