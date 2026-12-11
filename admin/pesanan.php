<?php
require_once '_init.php';

$allowed = ['menunggu', 'diproses', 'dikirim', 'selesai', 'dibatalkan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) $_POST['id'];
    $status = $_POST['status'];

    if (in_array($status, $allowed, true)) {
        $statement = $pdo->prepare(
            'UPDATE pesanan SET status=? WHERE id_pesanan=?'
        );
        $statement->execute([$status, $id]);
        flash('success', 'Status pesanan diperbarui.');
    }

    header('Location: pesanan.php');
    exit;
}

$rows = $pdo
    ->query(
        'SELECT p.*, u.nama, u.email
         FROM pesanan p
         JOIN pengguna u ON u.id_pengguna = p.id_pengguna
         ORDER BY p.id_pesanan DESC'
    )
    ->fetchAll();

admin_header('Daftar Pesanan', 'pesanan');
?>

<div class="panel">
    <div class="panel-head">
        <h2>Pesanan pelanggan</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Ubah status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td>#<?= (int) $row['id_pesanan'] ?></td>
                        <td>
                            <?= e($row['nama']) ?>
                            <br>
                            <small style="color:var(--muted)">
                                <?= e($row['email']) ?>
                            </small>
                        </td>
                        <td><?= e($row['tanggal']) ?></td>
                        <td><?= rupiah($row['total']) ?></td>
                        <td><?= e(ucfirst($row['status'])) ?></td>
                        <td>
                            <form method="post" style="display:flex;gap:5px">
                                <input
                                    type="hidden"
                                    name="id"
                                    value="<?= (int) $row['id_pesanan'] ?>"
                                >
                                <select
                                    class="form-control"
                                    name="status"
                                    style="min-width:110px;padding:7px"
                                >
                                    <?php foreach ($allowed as $status): ?>
                                        <option
                                            value="<?= $status ?>"
                                            <?= $row['status'] === $status ? 'selected' : '' ?>
                                        >
                                            <?= ucfirst($status) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn-small">Simpan</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_footer(); ?>
