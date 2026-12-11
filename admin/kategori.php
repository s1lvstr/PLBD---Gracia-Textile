<?php
require_once '_init.php';

$edit = null;

if (isset($_GET['edit'])) {
    $statement = $pdo->prepare(
        'SELECT * FROM kategori WHERE id_kategori=?'
    );
    $statement->execute([(int) $_GET['edit']]);
    $edit = $statement->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['nama_kategori'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($name === '') {
        flash('error', 'Nama kategori wajib diisi.');
        header('Location: ' . ($id ? 'kategori.php?edit=' . $id : 'kategori.php'));
        exit;
    }

    $previousImage = null;
    if ($id) {
        $statement = $pdo->prepare(
            'SELECT gambar FROM kategori WHERE id_kategori=?'
        );
        $statement->execute([$id]);
        $previousImage = $statement->fetchColumn() ?: null;
    }

    $newImage = null;

    try {
        if (isset($_FILES['gambar'])
            && $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            $newImage = store_uploaded_image($_FILES['gambar'], 'categories');
        }

        $image = $newImage ?? $previousImage;

        if ($id) {
            $statement = $pdo->prepare(
                'UPDATE kategori SET nama_kategori=?, gambar=? WHERE id_kategori=?'
            );
            $statement->execute([$name, $image, $id]);
            flash('success', 'Kategori berhasil diperbarui.');
        } else {
            $statement = $pdo->prepare(
                'INSERT INTO kategori(nama_kategori, gambar) VALUES(?, ?)'
            );
            $statement->execute([$name, $image]);
            flash('success', 'Kategori berhasil ditambahkan.');
        }
    } catch (RuntimeException $exception) {
        delete_uploaded_image($newImage);
        flash('error', $exception->getMessage());
        header('Location: ' . ($id ? 'kategori.php?edit=' . $id : 'kategori.php'));
        exit;
    } catch (PDOException $exception) {
        delete_uploaded_image($newImage);
        throw $exception;
    }

    if ($newImage !== null && $previousImage !== $newImage) {
        delete_uploaded_image($previousImage);
    }

    header('Location: kategori.php');
    exit;
}

if (isset($_GET['hapus'])) {
    try {
        $statement = $pdo->prepare(
            'SELECT gambar FROM kategori WHERE id_kategori=?'
        );
        $statement->execute([(int) $_GET['hapus']]);
        $image = $statement->fetchColumn() ?: null;

        $statement = $pdo->prepare(
            'DELETE FROM kategori WHERE id_kategori=?'
        );
        $statement->execute([(int) $_GET['hapus']]);
        delete_uploaded_image($image);
        flash('success', 'Kategori berhasil dihapus.');
    } catch (PDOException $exception) {
        flash(
            'error',
            'Kategori tidak dapat dihapus karena masih digunakan produk.'
        );
    }

    header('Location: kategori.php');
    exit;
}

$rows = $pdo
    ->query(
        'SELECT k.*, COUNT(p.id_produk) jumlah
         FROM kategori k
         LEFT JOIN produk p ON p.id_kategori = k.id_kategori
         GROUP BY k.id_kategori
         ORDER BY k.id_kategori DESC'
    )
    ->fetchAll();

admin_header('Kelola Kategori', 'kategori');
?>

<div class="panel">
    <div class="panel-head">
        <h2><?= $edit ? 'Edit kategori' : 'Tambah kategori' ?></h2>
    </div>

    <form method="post" enctype="multipart/form-data">
        <input
            type="hidden"
            name="id"
            value="<?php echo (int) ($edit['id_kategori'] ?? 0); ?>"
        >

        <div class="form-grid">
            <div class="form-group">
                <label>Nama kategori</label>
                <input
                    class="form-control"
                    name="nama_kategori"
                    required
                    value="<?= e($edit['nama_kategori'] ?? '') ?>"
                    placeholder="Contoh: Kain Katun"
                >
            </div>
            <div class="form-group">
                <label for="gambar">Gambar kategori</label>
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
                        alt="Gambar kategori saat ini"
                    >
                <?php endif; ?>
            </div>
        </div>

        <div class="form-actions">
            <button class="button">Simpan kategori</button>
            <?php if ($edit): ?>
                <a class="btn-small btn-muted" href="kategori.php">Batal</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Daftar kategori</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama kategori</th>
                    <th>Gambar</th>
                    <th>Jumlah produk</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= (int) $row['id_kategori'] ?></td>
                        <td><?= e($row['nama_kategori']) ?></td>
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
                        <td><?= (int) $row['jumlah'] ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn-small" href="?edit=<?= (int) $row['id_kategori'] ?>">
                                    Edit
                                </a>
                                <a
                                    class="btn-small btn-danger"
                                    data-confirm="Hapus kategori ini?"
                                    href="?hapus=<?= (int) $row['id_kategori'] ?>"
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
