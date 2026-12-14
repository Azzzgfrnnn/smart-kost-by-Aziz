<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$rooms = $pdo->query('SELECT * FROM rooms ORDER BY room_number')->fetchAll();

$judul = 'Data Kamar';
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Data Kamar</h3>
    <a href="tambah.php" class="btn btn-primary">+ Tambah Kamar</a>
</div>

<?php flash_show(); ?>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Nomor Kamar</th>
                    <th>Tipe</th>
                    <th>Harga / Bulan</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rooms): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data kamar.</td></tr>
            <?php endif; ?>
            <?php foreach ($rooms as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($r['room_number']) ?></td>
                    <td><?= e($r['type']) ?></td>
                    <td>Rp <?= number_format($r['price'], 0, ',', '.') ?></td>
                    <td>
                        <?php if ($r['status'] === 'kosong'): ?>
                            <span class="badge bg-success">Kosong</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Terisi</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="edit.php?id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                        <form action="hapus.php" method="post" class="d-inline"
                              onsubmit="return confirm('Yakin hapus kamar <?= e($r['room_number']) ?>?');">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<a href="../dashboard.php" class="btn btn-link mt-3">&larr; Kembali ke Dashboard</a>
<?php include __DIR__ . '/../../includes/footer.php'; ?>