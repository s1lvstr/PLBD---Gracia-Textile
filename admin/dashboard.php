<?php
require_once '_init.php';

$counts = [];

foreach (['produk', 'kategori', 'pengguna', 'pesanan'] as $table) {
    $counts[$table] = (int) $pdo
        ->query("SELECT COUNT(*) FROM `$table`")
        ->fetchColumn();
}

$revenue = (float) $pdo
    ->query("SELECT COALESCE(SUM(total), 0) FROM pesanan WHERE status='selesai'")
    ->fetchColumn();

$latest = $pdo
    ->query(
        "SELECT ps.*, pg.nama
         FROM pesanan ps
         JOIN pengguna pg ON pg.id_pengguna = ps.id_pengguna
         ORDER BY ps.tanggal DESC, ps.id_pesanan DESC
         LIMIT 5"
    )
    ->fetchAll();

admin_header('Dashboard', 'dashboard');
?>

<div class="stat-grid">
    <div class="stat-card">
        <span>Total Produk</span>
        <strong><?= $counts['produk'] ?></strong>
    </div>
    <div class="stat-card">
        <span>Kategori</span>
        <strong><?= $counts['kategori'] ?></strong>
    </div>
    <div class="stat-card">
        <span>Total Pelanggan</span>
        <strong><?= $counts['pengguna'] ?></strong>
    </div>
    <div class="stat-card">
        <span>Total Pesanan</span>
        <strong><?= $counts['pesanan'] ?></strong>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Ringkasan toko</h2>
    </div>
    <p style="font-size:12px;color:var(--muted)">
        Total nilai pesanan berstatus selesai
    </p>
    <strong style="font-size:28px;color:var(--green)">
        <?= rupiah($revenue) ?>
    </strong>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Pesanan terbaru</h2>
        <a class="btn-small" href="pesanan.php">Lihat semua</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($latest as $row): ?>
                    <tr>
                        <td>#<?= (int) $row['id_pesanan'] ?></td>
                        <td><?= e($row['nama']) ?></td>
                        <td><?= e($row['tanggal']) ?></td>
                        <td><?= e(ucfirst($row['status'])) ?></td>
                        <td><?= rupiah($row['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php admin_footer(); ?>
