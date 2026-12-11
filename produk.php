<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$pageTitle = 'Katalog Produk';
$kategori = (int) ($_GET['kategori'] ?? 0);
$query = trim($_GET['q'] ?? '');

$categories = $pdo
    ->query('SELECT * FROM kategori ORDER BY nama_kategori')
    ->fetchAll();

$sql = 'SELECT p.*, k.nama_kategori
        FROM produk p
        JOIN kategori k ON k.id_kategori = p.id_kategori
        WHERE 1=1';
$params = [];

if ($kategori) {
    $sql .= ' AND p.id_kategori=?';
    $params[] = $kategori;
}

if ($query !== '') {
    $sql .= ' AND (p.nama_produk LIKE ? OR p.bahan LIKE ?)';
    $params[] = "%$query%";
    $params[] = "%$query%";
}

$sql .= ' ORDER BY p.id_produk DESC';

$statement = $pdo->prepare($sql);
$statement->execute($params);
$products = $statement->fetchAll();

include 'includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <div class="eyebrow">Koleksi Gracia Textile</div>
        <h1>Temukan bahan yang tepat.</h1>
        <p>Jelajahi koleksi kain dan bahan tekstil untuk berbagai kebutuhanmu.</p>
    </div>
</section>

<section class="section">
    <div class="container catalog-layout">
        <aside class="filter-box">
            <h3>Kategori</h3>
            <a class="<?= !$kategori ? 'active' : '' ?>" href="produk.php">
                Semua produk
            </a>
            <?php foreach ($categories as $category): ?>
                <a
                    class="<?= $kategori === (int) $category['id_kategori'] ? 'active' : '' ?>"
                    href="produk.php?kategori=<?= (int) $category['id_kategori'] ?>"
                >
                    <?= e($category['nama_kategori']) ?>
                </a>
            <?php endforeach; ?>
        </aside>

        <div>
            <form class="search-row" method="get">
                <input type="hidden" name="kategori" value="<?= $kategori ?>">
                <input
                    name="q"
                    value="<?= e($query) ?>"
                    placeholder="Cari nama produk atau bahan..."
                >
                <button type="submit">Cari</button>
            </form>

            <p style="font-size:11px;color:var(--muted);margin:0 0 15px">
                <?= count($products) ?> produk ditemukan
            </p>

            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <article class="product-card">
                        <a href="detail.php?id=<?= (int) $product['id_produk'] ?>">
                            <div class="product-visual">
                                <?php if (!empty($product['gambar'])): ?>
                                    <img
                                        class="product-photo"
                                        src="<?= e($product['gambar']) ?>"
                                        alt="<?= e($product['nama_produk']) ?>"
                                        loading="lazy"
                                    >
                                <?php else: ?>
                                    <div class="fabric-swatch"></div>
                                <?php endif; ?>
                            </div>
                            <div class="product-info">
                                <small><?= e($product['nama_kategori']) ?></small>
                                <h3><?= e($product['nama_produk']) ?></h3>
                                <p>
                                    <?= e($product['bahan']) ?> ·
                                    Lebar <?= (int) $product['lebar_cm'] ?> cm
                                </p>
                                <div class="product-bottom">
                                    <span>
                                        <?= rupiah($product['harga_per_satuan']) ?>/<?= e($product['satuan']) ?>
                                    </span>
                                    <span>Detail ↗</span>
                                </div>
                            </div>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if (!$products): ?>
                <div class="empty">
                    Produk tidak ditemukan. Coba kata kunci atau kategori lain.
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
