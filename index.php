<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$pageTitle = 'Beranda';

$categories = $pdo
    ->query(
        'SELECT k.*, COUNT(p.id_produk) jumlah_produk
         FROM kategori k
         LEFT JOIN produk p ON p.id_kategori = k.id_kategori
         GROUP BY k.id_kategori
         ORDER BY k.id_kategori
         LIMIT 3'
    )
    ->fetchAll();

$products = $pdo
    ->query(
        'SELECT p.*, k.nama_kategori,
         (
             SELECT vp.warna
             FROM varian_produk vp
             WHERE vp.id_produk = p.id_produk
             ORDER BY vp.id_varian
             LIMIT 1
         ) warna
         FROM produk p
         JOIN kategori k ON k.id_kategori = p.id_kategori
         ORDER BY p.id_produk DESC
         LIMIT 3'
    )
    ->fetchAll();

include 'includes/header.php';
?>
<section class="hero">
    <div class="container hero-grid">
        <div>
            <div class="eyebrow">Kualitas untuk setiap karya</div>
            <h1>Mulai ide hebatmu dari <em>bahan terbaik.</em></h1>
            <p class="hero-copy">
                Temukan pilihan kain dan bahan tekstil untuk kebutuhan fashion,
                kerajinan, hingga berbagai proyek kreatif.
                Pilih bahan yang tepat, wujudkan karya istimewa.
            </p>
            <div class="hero-actions">
                <a class="button" href="produk.php">Lihat Koleksi <span>↗</span></a>
                <a class="text-link" href="#tentang">Tentang kami</a>
            </div>
            <div class="hero-note">
                <div><strong>Beragam</strong>Pilihan bahan tekstil</div>
                <div><strong>Praktis</strong>Belanja lebih mudah</div>
                <div><strong>Fleksibel</strong>Sesuai kebutuhan</div>
            </div>
        </div>
        <div class="hero-image">
            <div class="image-tag">
                <strong>Find your fabric.</strong>
                Make something meaningful.
            </div>
        </div>
    </div>
</section>

<section class="section category-section">
    <div class="container">
        <div class="section-head">
            <div>
                <div class="eyebrow">Jelajahi pilihan</div>
                <h2>Kategori pilihan</h2>
            </div>
            <p>Mulai pencarian dari kategori bahan yang sesuai dengan kebutuhan proyekmu.</p>
        </div>

        <div class="category-grid">
            <?php foreach ($categories as $index => $category): ?>
                <a
                    class="category-card"
                    href="produk.php?kategori=<?= (int) $category['id_kategori'] ?>"
                >
                    <div class="category-art" aria-hidden="true">
                        <?php if (!empty($category['gambar'])): ?>
                            <img
                                class="category-photo"
                                src="<?= e($category['gambar']) ?>"
                                alt=""
                            >
                        <?php endif; ?>
                        <span class="category-thread thread-one"></span>
                        <span class="category-thread thread-two"></span>
                        <span class="category-number">0<?= $index + 1 ?></span>
                    </div>
                    <div class="category-content">
                        <div>
                            <small>Kategori</small>
                            <h3><?= e($category['nama_kategori']) ?></h3>
                            <span>
                                <?= (int) $category['jumlah_produk'] ?> produk tersedia
                            </span>
                        </div>
                        <span class="category-arrow" aria-hidden="true">↗</span>
                    </div>
                </a>
            <?php endforeach; ?>

            <?php if (!$categories): ?>
                <div class="empty">Kategori produk akan segera tersedia.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section products-section">
    <div class="container">
        <div class="section-head">
            <div>
                <div class="eyebrow">Pilihan untukmu</div>
                <h2>Produk unggulan</h2>
            </div>
            <a class="text-link" href="produk.php">Lihat semua produk ↗</a>
        </div>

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
                                Lebar <?= (int) $product['lebar_cm'] ?> cm ·
                                <?= e($product['satuan']) ?>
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

            <?php if (!$products): ?>
                <div class="empty">Belum ada produk. Silakan tambahkan melalui halaman admin.</div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section about" id="tentang">
    <div class="container about-grid">
        <div class="about-intro">
            <div class="eyebrow">Kenali kami lebih dekat</div>
            <h2>Ruang untuk menemukan bahan, inspirasi, dan ide baru.</h2>
            <p>
                Gracia Textile hadir untuk membantu kamu menemukan bahan tekstil
                yang sesuai dengan kebutuhan. Dari pilihan kain untuk pakaian
                hingga bahan untuk kerajinan, kami ingin membuat proses mencari
                bahan menjadi lebih mudah.
            </p>
            <a class="button about-cta" href="produk.php">
                Jelajahi koleksi <span aria-hidden="true">↗</span>
            </a>
        </div>

        <div class="about-points">
            <div class="about-point">
                <strong>01</strong>
                <span>Pilihan bahan beragam</span>
                <span class="about-point-arrow" aria-hidden="true">↗</span>
            </div>
            <div class="about-point">
                <strong>02</strong>
                <span>Informasi produk jelas</span>
                <span class="about-point-arrow" aria-hidden="true">↗</span>
            </div>
            <div class="about-point">
                <strong>03</strong>
                <span>Belanja lebih praktis</span>
                <span class="about-point-arrow" aria-hidden="true">↗</span>
            </div>
            <div class="about-point">
                <strong>04</strong>
                <span>Mendukung karya kreatif</span>
                <span class="about-point-arrow" aria-hidden="true">↗</span>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
