<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$pageTitle = 'Keranjang';
$items = [];
$subtotal = 0.0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $variantId = (int) ($_POST['id_varian'] ?? 0);

    if (user_logged_in()) {
        $cartStatement = $pdo->prepare(
            'SELECT id_keranjang FROM keranjang WHERE id_pengguna=?'
        );
        $cartStatement->execute([$_SESSION['user_id']]);
        $cartId = (int) $cartStatement->fetchColumn();

        if ($action === 'update' && $cartId && $variantId) {
            $quantity = (float) ($_POST['jumlah'] ?? 0);
            $stockStatement = $pdo->prepare(
                'SELECT stok FROM varian_produk WHERE id_varian=?'
            );
            $stockStatement->execute([$variantId]);
            $stock = (float) $stockStatement->fetchColumn();

            if ($quantity < 1) {
                flash('error', 'Jumlah minimal adalah 1.');
            } elseif ($quantity > $stock) {
                flash('error', 'Jumlah melebihi stok yang tersedia.');
            } else {
                $update = $pdo->prepare(
                    'UPDATE item_keranjang SET jumlah=? WHERE id_keranjang=? AND id_varian=?'
                );
                $update->execute([$quantity, $cartId, $variantId]);
                flash('success', 'Jumlah produk diperbarui.');
            }
        } elseif ($action === 'remove' && $cartId && $variantId) {
            $delete = $pdo->prepare(
                'DELETE FROM item_keranjang WHERE id_keranjang=? AND id_varian=?'
            );
            $delete->execute([$cartId, $variantId]);
            flash('success', 'Produk dihapus dari keranjang.');
        }
    } elseif ($variantId) {
        if ($action === 'remove') {
            unset($_SESSION['guest_cart'][$variantId]);
            flash('success', 'Produk dihapus dari keranjang.');
        } elseif ($action === 'update') {
            $quantity = (float) ($_POST['jumlah'] ?? 0);
            $stockStatement = $pdo->prepare(
                'SELECT stok FROM varian_produk WHERE id_varian=?'
            );
            $stockStatement->execute([$variantId]);
            $stock = (float) $stockStatement->fetchColumn();

            if ($quantity < 1) {
                flash('error', 'Jumlah minimal adalah 1.');
            } elseif ($quantity > $stock) {
                flash('error', 'Jumlah melebihi stok yang tersedia.');
            } else {
                $_SESSION['guest_cart'][$variantId] = $quantity;
                flash('success', 'Jumlah produk diperbarui.');
            }
        }
    }

    header('Location: keranjang.php');
    exit;
}

if (user_logged_in()) {
    $statement = $pdo->prepare(
        'SELECT i.id_varian, i.jumlah, v.warna, v.motif, v.stok,
                p.id_produk, p.nama_produk, p.gambar,
                p.harga_per_satuan, p.satuan
         FROM keranjang k
         JOIN item_keranjang i ON i.id_keranjang=k.id_keranjang
         JOIN varian_produk v ON v.id_varian=i.id_varian
         JOIN produk p ON p.id_produk=v.id_produk
         WHERE k.id_pengguna=?'
    );
    $statement->execute([$_SESSION['user_id']]);
    $items = $statement->fetchAll();
} else {
    foreach ($_SESSION['guest_cart'] ?? [] as $variantId => $quantity) {
        $statement = $pdo->prepare(
            'SELECT v.id_varian, v.warna, v.motif, v.stok,
                    p.id_produk, p.nama_produk, p.gambar,
                    p.harga_per_satuan, p.satuan
             FROM varian_produk v
             JOIN produk p ON p.id_produk=v.id_produk
             WHERE v.id_varian=?'
        );
        $statement->execute([$variantId]);
        $item = $statement->fetch();
        if ($item) {
            $item['jumlah'] = $quantity;
            $items[] = $item;
        }
    }
}

foreach ($items as $item) {
    $subtotal += (float) $item['jumlah'] * (float) $item['harga_per_satuan'];
}

include 'includes/header.php';
?>

<section class="section cart-section">
    <div class="container">
        <div class="section-head">
            <div>
                <div class="eyebrow">Belanja</div>
                <h2>Keranjang Kamu</h2>
            </div>
            <a class="text-link" href="produk.php">Tambah produk ↗</a>
        </div>

        <?php if ($message = flash('success')): ?>
            <div class="alert"><?= e($message) ?></div>
        <?php endif; ?>
        <?php if ($message = flash('error')): ?>
            <div class="alert error"><?= e($message) ?></div>
        <?php endif; ?>

        <?php if (!$items): ?>
            <div class="empty cart-empty">
                Keranjang masih kosong.
                <a class="button" href="produk.php">Mulai Belanja</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="cart-list">
                    <?php foreach ($items as $item): ?>
                        <article class="cart-item">
                            <a class="cart-thumb" href="detail.php?id=<?= (int) $item['id_produk'] ?>">
                                <?php if (!empty($item['gambar'])): ?>
                                    <img src="<?= e($item['gambar']) ?>" alt="<?= e($item['nama_produk']) ?>">
                                <?php else: ?>
                                    <div class="fabric-swatch"></div>
                                <?php endif; ?>
                            </a>
                            <div class="cart-item-info">
                                <h3><?= e($item['nama_produk']) ?></h3>
                                <p><?= e($item['warna']) ?> · <?= e($item['motif']) ?></p>
                                <strong><?= rupiah($item['harga_per_satuan']) ?>/<?= e($item['satuan']) ?></strong>
                            </div>
                            <form method="post" class="cart-quantity">
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id_varian" value="<?= (int) $item['id_varian'] ?>">
                                <label>Jumlah</label>
                                <input
                                    class="form-control"
                                    type="number"
                                    name="jumlah"
                                    min="1"
                                    max="<?= e((string) $item['stok']) ?>"
                                    step="0.01"
                                    value="<?= e((string) $item['jumlah']) ?>"
                                >
                                <button class="text-link cart-update" type="submit">Perbarui</button>
                            </form>
                            <div class="cart-item-total">
                                <strong><?= rupiah((float) $item['jumlah'] * (float) $item['harga_per_satuan']) ?></strong>
                                <form method="post">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="id_varian" value="<?= (int) $item['id_varian'] ?>">
                                    <button class="cart-remove" type="submit">Hapus</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <aside class="cart-summary">
                    <h3>Ringkasan</h3>
                    <div><span>Subtotal</span><strong><?= rupiah($subtotal) ?></strong></div>
                    <?php if (user_logged_in()): ?>
                        <a class="button cart-checkout" href="#">Lanjut ke Checkout</a>
                    <?php else: ?>
                        <a class="button cart-checkout" href="login.php">Masuk untuk Checkout</a>
                    <?php endif; ?>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
