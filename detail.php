<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);

$statement = $pdo->prepare(
    'SELECT p.*, k.nama_kategori
     FROM produk p
     JOIN kategori k ON k.id_kategori = p.id_kategori
     WHERE p.id_produk=?'
);
$statement->execute([$id]);
$product = $statement->fetch();

if (!$product) {
    http_response_code(404);
    exit('Produk tidak ditemukan. <a href="produk.php">Kembali</a>');
}

$variantStatement = $pdo->prepare(
    'SELECT * FROM varian_produk WHERE id_produk=? ORDER BY id_varian'
);
$variantStatement->execute([$id]);
$variants = $variantStatement->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $variantId = (int) ($_POST['id_varian'] ?? 0);
    $quantity = (float) ($_POST['jumlah'] ?? 0);
    $variant = null;

    foreach ($variants as $item) {
        if ((int) $item['id_varian'] === $variantId) {
            $variant = $item;
            break;
        }
    }

    if (!$variant) {
        flash('error', 'Pilihan varian tidak valid.');
    } elseif ($quantity < 1) {
        flash('error', 'Jumlah minimal pembelian adalah 1.');
    } elseif ($quantity > (float) $variant['stok']) {
        flash('error', 'Jumlah melebihi stok yang tersedia.');
    } else {
        if (user_logged_in()) {
            $cartStatement = $pdo->prepare(
                'SELECT id_keranjang FROM keranjang WHERE id_pengguna=?'
            );
            $cartStatement->execute([$_SESSION['user_id']]);
            $cartId = $cartStatement->fetchColumn();

            if (!$cartId) {
                $createCart = $pdo->prepare(
                    'INSERT INTO keranjang (id_pengguna) VALUES (?)'
                );
                $createCart->execute([$_SESSION['user_id']]);
                $cartId = (int) $pdo->lastInsertId();
            }

            $itemStatement = $pdo->prepare(
                'SELECT id_item_keranjang, jumlah
                 FROM item_keranjang
                 WHERE id_keranjang=? AND id_varian=?'
            );
            $itemStatement->execute([$cartId, $variantId]);
            $existing = $itemStatement->fetch();

            if ($existing) {
                $newQuantity = (float) $existing['jumlah'] + $quantity;
                if ($newQuantity > (float) $variant['stok']) {
                    flash('error', 'Total jumlah melebihi stok yang tersedia.');
                } else {
                    $update = $pdo->prepare(
                        'UPDATE item_keranjang SET jumlah=? WHERE id_item_keranjang=?'
                    );
                    $update->execute([$newQuantity, $existing['id_item_keranjang']]);
                    flash('success', 'Produk ditambahkan ke keranjang.');
                }
            } else {
                $insert = $pdo->prepare(
                    'INSERT INTO item_keranjang (id_keranjang, id_varian, jumlah)
                     VALUES (?, ?, ?)'
                );
                $insert->execute([$cartId, $variantId, $quantity]);
                flash('success', 'Produk ditambahkan ke keranjang.');
            }
        } else {
            $_SESSION['guest_cart'][$variantId] =
                (float) ($_SESSION['guest_cart'][$variantId] ?? 0) + $quantity;
            flash('success', 'Produk ditambahkan ke keranjang.');
        }

        header('Location: keranjang.php');
        exit;
    }
}

$pageTitle = $product['nama_produk'];
include 'includes/header.php';
?>

<div class="container">
    <div class="detail-grid">
        <div class="detail-art">
            <?php if (!empty($product['gambar'])): ?>
                <img
                    class="detail-photo"
                    src="<?= e($product['gambar']) ?>"
                    alt="<?= e($product['nama_produk']) ?>"
                >
            <?php else: ?>
                <div class="fabric-swatch"></div>
            <?php endif; ?>
        </div>

        <div class="detail-copy">
            <div class="eyebrow"><?= e($product['nama_kategori']) ?></div>
            <h1><?= e($product['nama_produk']) ?></h1>
            <p>
                <?= e($product['bahan']) ?> dengan pilihan karakteristik bahan
                untuk berbagai kebutuhan tekstil dan kerajinan.
            </p>

            <div class="detail-price">
                <?= rupiah($product['harga_per_satuan']) ?>
                <small style="font-size:12px;color:var(--muted);font-weight:400">
                    / <?= e($product['satuan']) ?>
                </small>
            </div>

            <div class="notice">
                Minimum pembelian:
                <?= e($product['min_order']) ?> <?= e($product['satuan']) ?>
            </div>

            <p><strong>Spesifikasi produk</strong></p>
            <p>
                Lebar: <?= (int) $product['lebar_cm'] ?> cm<br>
                Gramasi: <?= (int) $product['gramasi'] ?> gsm<br>
                Satuan: <?= e($product['satuan']) ?>
            </p>

            <?php if ($variants): ?>
                <?php if ($message = flash('error')): ?>
                    <div class="alert error"><?= e($message) ?></div>
                <?php endif; ?>
                <form method="post" class="cart-form" id="cart-add-form">
                    <label for="id_varian">Pilihan varian</label>
                    <select id="id_varian" name="id_varian" required>
                        <?php foreach ($variants as $variant): ?>
                            <option value="<?= (int) $variant['id_varian'] ?>">
                                <?= e($variant['warna']) ?> —
                                <?= e($variant['motif']) ?>
                                (Stok: <?= e($variant['stok']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <label for="jumlah">Jumlah</label>
                    <input
                        id="jumlah"
                        class="form-control"
                        type="number"
                        name="jumlah"
                        min="<?= e((string) $product['min_order']) ?>"
                        step="0.01"
                        value="<?= e((string) $product['min_order']) ?>"
                        required
                    >
                    <button class="button cart-submit" type="submit">
                        Tambahkan ke Keranjang
                    </button>
                </form>
            <?php else: ?>
                <div class="alert error">
                    Produk ini belum memiliki varian dan belum dapat ditambahkan ke keranjang.
                </div>
            <?php endif; ?>
            <div class="detail-actions">
                <a
                    class="whatsapp-button"
                    target="_blank"
                    rel="noopener noreferrer"
                    href="https://wa.me/6281234567890?text=Halo%20Gracia%20Textile,%20saya%20tertarik%20dengan%20<?= urlencode($product['nama_produk']) ?>"
                >
                    Tanyakan via WhatsApp ↗
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
