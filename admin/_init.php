<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

function admin_header(string $title, string $active = 'dashboard'): void
{
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | Admin</title>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="sidebar">
        <a class="brand" href="dashboard.php">
            <span class="brand-mark">G</span>
            <span>
                gracia
                <small>ADMIN</small>
            </span>
        </a>

        <div class="sidebar-label">MENU UTAMA</div>
        <a class="nav-item <?= $active === 'dashboard' ? 'active' : '' ?>" href="dashboard.php">
            ▦ &nbsp; Dashboard
        </a>
        <a class="nav-item <?= $active === 'kategori' ? 'active' : '' ?>" href="kategori.php">
            ▤ &nbsp; Kategori
        </a>
        <a class="nav-item <?= $active === 'produk' ? 'active' : '' ?>" href="produk.php">
            ▧ &nbsp; Produk
        </a>
        <a class="nav-item <?= $active === 'varian' ? 'active' : '' ?>" href="varian.php">
            ◫ &nbsp; Varian &amp; Stok
        </a>
        <a class="nav-item <?= $active === 'pesanan' ? 'active' : '' ?>" href="pesanan.php">
            ▣ &nbsp; Pesanan
        </a>

        <div class="sidebar-label">LAINNYA</div>
        <a class="nav-item" href="../index.php" target="_blank">
            ↗ &nbsp; Lihat Website
        </a>
        <a class="nav-item" href="logout.php">
            ⇥ &nbsp; Keluar
        </a>
    </aside>

    <main class="admin-main">
        <div class="admin-top">
            <div>
                <h1><?= e($title) ?></h1>
                <p>Kelola toko Gracia Textile</p>
            </div>
            <div class="admin-user">
                Halo, <strong><?= e($_SESSION['admin_name'] ?? 'Admin') ?></strong>
            </div>
        </div>

        <?php if ($message = flash('success')): ?>
            <div class="alert"><?= e($message) ?></div>
        <?php endif; ?>

        <?php if ($message = flash('error')): ?>
            <div class="alert error"><?= e($message) ?></div>
        <?php endif; ?>
    <?php
}

function admin_footer(): void
{
    ?>
    </main>
</div>
<script src="../assets/app.js"></script>
</body>
</html>
    <?php
}
