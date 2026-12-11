<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (admin_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    $statement = $pdo->prepare(
        "SELECT * FROM pengguna WHERE email=? AND role='admin' LIMIT 1"
    );
    $statement->execute([$email]);
    $user = $statement->fetch();
    $valid = false;

    if ($user) {
        $stored = $user['password_hash'];
        $valid = (strlen($stored) === 32 && ctype_xdigit($stored))
            ? hash_equals(strtolower($stored), md5($pass))
            : password_verify($pass, $stored);

        if ($valid && strlen($stored) === 32) {
            $newPassword = password_hash($pass, PASSWORD_DEFAULT);
            $update = $pdo->prepare(
                'UPDATE pengguna SET password_hash=? WHERE id_pengguna=?'
            );
            $update->execute([$newPassword, $user['id_pengguna']]);
        }
    }

    if ($valid) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $user['id_pengguna'];
        $_SESSION['admin_name'] = $user['nama'];
        $_SESSION['admin_role'] = $user['role'];

        header('Location: dashboard.php');
        exit;
    }

    $error = 'Email atau password tidak sesuai.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Admin | Gracia Textile</title>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="login-page">
    <div class="login-card">
        <a class="brand" href="../index.php">
            <span class="brand-mark">G</span>
            <span>
                gracia
                <span class="brand-light"> textile</span>
                <small>ADMINISTRATION</small>
            </span>
        </a>

        <h1>Selamat datang.</h1>
        <p>Masuk untuk mengelola toko Gracia Textile.</p>

        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <div class="form-group">
                <label>Email</label>
                <input
                    class="form-control"
                    type="email"
                    name="email"
                    required
                    placeholder="admin@tokotekstil.com"
                >
            </div>

            <div class="form-group">
                <label>Password</label>
                <input
                    class="form-control"
                    type="password"
                    name="password"
                    required
                    placeholder="Masukkan password"
                >
            </div>

            <button class="button" type="submit">Masuk ke Dashboard ↗</button>
        </form>

        <a class="back-link" href="../index.php">← Kembali ke halaman toko</a>
    </div>
</body>
</html>
