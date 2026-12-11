<?php
require_once '_init.php';

$categories = $pdo
    ->query('SELECT * FROM kategori ORDER BY nama_kategori')
    ->fetchAll();

$edit = null;

if (isset($_GET['edit'])) {
    $statement = $pdo->prepare(
        'SELECT * FROM produk WHERE id_produk=?'
    );
    $statement->execute([(int) $_GET['edit']]);
    $edit = $statement->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $previousImage = null;

    if ($id) {
        $imageStatement = $pdo->prepare(
            'SELECT gambar FROM produk WHERE id_produk=?'
        );
        $imageStatement->execute([$id]);
        $previousImage = $imageStatement->fetchColumn() ?: null;
    }

    $data = [
        (int) $_POST['id_kategori'],
        trim($_POST['nama_produk']),
        trim($_POST['bahan']),
        (int) $_POST['lebar_cm'],
        (int) $_POST['gramasi'],
        trim($_POST['satuan']),
        (float) $_POST['harga_per_satuan'],
        (float) $_POST['min_order'],
    ];
    $newImage = null;

    try {
        if (isset($_FILES['gambar'])
            && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            $newImage = store_uploaded_image($_FILES['gambar'], 'products');
        }

        $image = $newImage ?? $previousImage;

        if ($id) {
            $statement = $pdo->prepare(
                'UPDATE produk SET
                 id_kategori=?,
                 nama_produk=?,
                 gambar=?,
                 bahan=?,
                 lebar_cm=?,
                 gramasi=?,
                 satuan=?,
                 harga_per_satuan=?,
                 min_order=?
                 WHERE id_produk=?'
            );
            $statement->execute([
                $data[0],
                $data[1],
                $image,
                ...array_slice($data, 2),
                $id,
            ]);
            flash('success', 'Produk berhasil diperbarui.');
        } else {
            $statement = $pdo->prepare(
                'INSERT INTO produk(
                 id_kategori,
                 nama_produk,
                 gambar,
                 bahan,
                 lebar_cm,
                 gramasi,
                 satuan,
                 harga_per_satuan,
                 min_order
                 ) VALUES(?,?,?,?,?,?,?,?,?)'
            );
            $statement->execute([
                $data[0],
                $data[1],
                $image,
                ...array_slice($data, 2),
            ]);
            flash('success', 'Produk berhasil ditambahkan.');
        }
    } catch (RuntimeException $exception) {
        delete_uploaded_image($newImage);
        flash('error', $exception->getMessage());
        header('Location: ' . ($id ? 'produk.php?edit=' . $id : 'produk.php'));
        exit;
    } catch (PDOException $exception) {
        delete_uploaded_image($newImage);
        throw $exception;
    }

    if ($newImage !== null && $previousImage !== $newImage) {
        delete_uploaded_image($previousImage);
    }

    header('Location: produk.php');
    exit;
}

if (isset($_GET['hapus'])) {
    try {
        $statement = $pdo->prepare(
            'SELECT gambar FROM produk WHERE id_produk=?'
        );
        $statement->execute([(int) $_GET['hapus']]);
        $image = $statement->fetchColumn() ?: null;

        $statement = $pdo->prepare(
            'DELETE FROM produk WHERE id_produk=?'
        );
        $statement->execute([(int) $_GET['hapus']]);
        delete_uploaded_image($image);
        flash('success', 'Produk berhasil dihapus.');
    } catch (PDOException $exception) {
        flash(
            'error',
            'Produk tidak dapat dihapus karena sudah memiliki riwayat ulasan/pesanan.'
        );
    }

    header('Location: produk.php');
    exit;
}

$rows = $pdo
    ->query(
        'SELECT p.*, k.nama_kategori
         FROM produk p
         JOIN kategori k ON k.id_kategori = p.id_kategori
         ORDER BY p.id_produk DESC'
    )
    ->fetchAll();

admin_header('Kelola Produk', 'produk');
?>

<div class="panel">
    <div class="panel-head">
        <h2><?= $edit ? 'Edit produk' : 'Tambah produk' ?></h2>
    </div>

    <?php if (!$categories): ?>
        <div class="alert error">Tambahkan kategori terlebih dahulu.</div>
    <?php else: ?>
        <form method="post" enctype="multipart/form-data">
            <input
                type="hidden"
                name="id"
                value="<?php echo (int) ($edit['id_produk'] ?? 0); ?>"
            >

            <div class="form-grid">
                <div class="form-group">
                    <label>Kategori</label>
                    <select class="form-control" name="id_kategori" required>
                        <?php foreach ($categories as $category): ?>
                            <option
                                value="<?= (int) $category['id_kategori'] ?>"
                                <?php echo (int) ($edit['id_kategori'] ?? 0) === (int) $category['id_kategori'] ? 'selected' : ''; ?>
                            >
                                <?= e($category['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Nama produk</label>
                    <input
                        class="form-control"
                        name="nama_produk"
                        required
                        value="<?= e($edit['nama_produk'] ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="gambar">Gambar produk</label>
                    <input
                        class="form-control"
                        id="gambar"
                        type="file"
                        name="gambar"
                        accept="image/jpeg,image/png,image/webp"
                    >
                    <small class="form-hint">JPG, PNG, atau WebP. Maksimal 5 MB.</small>
                    <?php if (!empty($edit['gambar'])): ?>
                        <img
                            class="admin-image-preview"
                            src="../<?= e($edit['gambar']) ?>"
                            alt="Gambar produk saat ini"
                        >
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label>Bahan</label>
                    <input
                        class="form-control"
                        name="bahan"
                        required
                        value="<?= e($edit['bahan'] ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Lebar (cm)</label>
                    <input
                        class="form-control"
                        type="number"
                        name="lebar_cm"
                        min="1"
                        required
                        value="<?= e($edit['lebar_cm'] ?? '150') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Gramasi (gsm)</label>
                    <input
                        class="form-control"
                        type="number"
                        name="gramasi"
                        min="1"
                        required
                        value="<?= e($edit['gramasi'] ?? '120') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Satuan</label>
                    <input
                        class="form-control"
                        name="satuan"
                        required
                        value="<?= e($edit['satuan'] ?? 'meter') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Harga per satuan (Rp)</label>
                    <input
                        class="form-control"
                        type="number"
                        name="harga_per_satuan"
                        min="0"
                        step="0.01"
                        required
                        value="<?= e($edit['harga_per_satuan'] ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Minimum order</label>
                    <input
                        class="form-control"
                        type="number"
                        name="min_order"
                        min="0.01"
                        step="0.01"
                        required
                        value="<?= e($edit['min_order'] ?? '1') ?>"
                    >
                </div>
            </div>

            <div class="form-actions">
                <button class="button">Simpan produk</button>
                <?php if ($edit): ?>
                    <a class="btn-small btn-muted" href="produk.php">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Daftar produk</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama produk</th>
                    <th>Gambar</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Satuan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= (int) $row['id_produk'] ?></td>
                        <td><?= e($row['nama_produk']) ?></td>
                        <td>
                            <?php if (!empty($row['gambar'])): ?>
                                <img
                                    class="admin-image-thumb"
                                    src="../<?= e($row['gambar']) ?>"
                                    alt=""
                                >
                            <?php else: ?>
                                <span class="image-missing">Belum ada</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($row['nama_kategori']) ?></td>
                        <td><?= rupiah($row['harga_per_satuan']) ?></td>
                        <td><?= e($row['satuan']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn-small" href="?edit=<?= (int) $row['id_produk'] ?>">
                                    Edit
                                </a>
                                <a
                                    class="btn-small btn-danger"
                                    data-confirm="Hapus produk ini?"
                                    href="?hapus=<?= (int) $row['id_produk'] ?>"
                                >
                                    Hapus
                                </a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_footer(); ?>
