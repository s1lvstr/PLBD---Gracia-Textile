<?php
$pageTitle = $pageTitle ?? 'Gracia Textile';
$currentPage = basename($_SERVER['PHP_SELF']);
$cartCount = 0;

if (isset($pdo) && user_logged_in()) {
    $cartStatement = $pdo->prepare(
        'SELECT COALESCE(SUM(i.jumlah), 0)
         FROM keranjang k
         JOIN item_keranjang i ON i.id_keranjang = k.id_keranjang
         WHERE k.id_pengguna=?'
    );
    $cartStatement->execute([$_SESSION['user_id']]);
    $cartCount = (int) $cartStatement->fetchColumn();
} else {
    foreach ($_SESSION['guest_cart'] ?? [] as $quantity) {
        $cartCount += (int) $quantity;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Gracia Textile</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="index.php">
            <span class="brand-mark">G</span>
            <span>
                gracia
                <span class="brand-light"> textile</span>
                <small> </small>
            </span>
        </a>

        <button
            class="menu-toggle"
            aria-label="Buka menu"
            onclick="document.querySelector('.main-nav').classList.toggle('show')"
        >
            ☰
        </button>

        <nav class="main-nav">
            <a
                class="<?= $currentPage === 'index.php' ? 'active' : '' ?>"
                href="index.php"
            >
                Beranda
            </a>
            <a
                class="<?= $currentPage === 'produk.php' ? 'active' : '' ?>"
                href="produk.php"
            >
                Produk
            </a>
            <a href="index.php#tentang">Tentang Kami</a>
            <a href="index.php#kontak">Kontak</a>
        </nav>

        <div class="nav-actions">
            <a class="cart-link" href="keranjang.php" aria-label="Buka keranjang" title="Keranjang">
                <svg
                    class="cart-icon"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-count"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>
            <?php if (user_logged_in()): ?>
                <a class="nav-cta nav-user" href="logout.php">
                    <?= e($_SESSION['user_name']) ?> <span>Keluar</span>
                </a>
            <?php else: ?>
                <a class="nav-cta" href="login.php">
                    Masuk <span>↗</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>
