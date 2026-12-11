<?php
require_once '_init.php';

$products = $pdo
    ->query('SELECT id_produk, nama_produk FROM produk ORDER BY nama_produk')
    ->fetchAll();

$edit = null;

if (isset($_GET['edit'])) {
    $statement = $pdo->prepare(
        'SELECT * FROM varian_produk WHERE id_varian=?'
    );
    $statement->execute([(int) $_GET['edit']]);
    $edit = $statement->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $data = [
        (int) $_POST['id_produk'],
        trim($_POST['warna']),
        trim($_POST['motif']),
        (float) $_POST['stok'],
        trim($_POST['sku']),
    ];

    try {
        if ($id) {
            $statement = $pdo->prepare(
                'UPDATE varian_produk
                 SET id_produk=?, warna=?, motif=?, stok=?, sku=?
                 WHERE id_varian=?'
            );
            $statement->execute([...$data, $id]);
            flash('success', 'Varian berhasil diperbarui.');
        } else {
            $statement = $pdo->prepare(
                'INSERT INTO varian_produk(id_produk, warna, motif, stok, sku)
                 VALUES(?,?,?,?,?)'
            );
            $statement->execute($data);
            flash('success', 'Varian berhasil ditambahkan.');
        }
    } catch (PDOException $exception) {
        flash('error', 'Gagal menyimpan. Pastikan SKU belum digunakan.');
    }

    header('Location: varian.php');
    exit;
}

if (isset($_GET['hapus'])) {
    try {
        $statement = $pdo->prepare(
            'DELETE FROM varian_produk WHERE id_varian=?'
        );
        $statement->execute([(int) $_GET['hapus']]);
        flash('success', 'Varian berhasil dihapus.');
    } catch (PDOException $exception) {
        flash(
            'error',
            'Varian tidak dapat dihapus karena digunakan dalam keranjang atau pesanan.'
        );
    }

    header('Location: varian.php');
    exit;
}

$rows = $pdo
    ->query(
        'SELECT v.*, p.nama_produk
         FROM varian_produk v
         JOIN produk p ON p.id_produk = v.id_produk
         ORDER BY v.id_varian DESC'
    )
    ->fetchAll();

admin_header('Varian & Stok', 'varian');
?>

<div class="panel">
    <div class="panel-head">
        <h2><?= $edit ? 'Edit varian' : 'Tambah varian' ?></h2>
    </div>

    <?php if (!$products): ?>
        <div class="alert error">Tambahkan produk terlebih dahulu.</div>
    <?php else: ?>
        <form method="post">
            <input
                type="hidden"
                name="id"
                value="<?php echo (int) ($edit['id_varian'] ?? 0); ?>"
            >

            <div class="form-grid">
                <div class="form-group">
                    <label>Produk</label>
                    <select class="form-control" name="id_produk">
                        <?php foreach ($products as $product): ?>
                            <option
                                value="<?= (int) $product['id_produk'] ?>"
                                <?php echo (int) ($edit['id_produk'] ?? 0) === (int) $product['id_produk'] ? 'selected' : ''; ?>
                            >
                                <?= e($product['nama_produk']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>SKU unik</label>
                    <input
                        class="form-control"
                        name="sku"
                        required
                        value="<?= e($edit['sku'] ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Warna</label>
                    <input
                        class="form-control"
                        name="warna"
                        required
                        value="<?= e($edit['warna'] ?? '') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Motif</label>
                    <input
                        class="form-control"
                        name="motif"
                        required
                        value="<?= e($edit['motif'] ?? 'Polos') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Stok</label>
                    <input
                        class="form-control"
                        type="number"
                        step="0.01"
                        min="0"
                        name="stok"
                        required
                        value="<?= e($edit['stok'] ?? '0') ?>"
                    >
                </div>
            </div>

            <div class="form-actions">
                <button class="button">Simpan varian</button>
                <?php if ($edit): ?>
                    <a class="btn-small btn-muted" href="varian.php">Batal</a>
                <?php endif; ?>
            </div>
        </form>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Daftar varian &amp; stok</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Produk</th>
                    <th>Warna</th>
                    <th>Motif</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['sku']) ?></td>
                        <td><?= e($row['nama_produk']) ?></td>
                        <td><?= e($row['warna']) ?></td>
                        <td><?= e($row['motif']) ?></td>
                        <td><?= e($row['stok']) ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn-small" href="?edit=<?= (int) $row['id_varian'] ?>">
                                    Edit
                                </a>
                                <a
                                    class="btn-small btn-danger"
                                    data-confirm="Hapus varian ini?"
                                    href="?hapus=<?= (int) $row['id_varian'] ?>"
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
