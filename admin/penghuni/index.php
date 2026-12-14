<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$tenants = $pdo->query(
    'SELECT t.*, r.room_number, u.email
     FROM tenants t
     JOIN rooms r ON r.id = t.room_id
     LEFT JOIN users u ON u.id = t.user_id
     ORDER BY t.is_active DESC, t.name'
)->fetchAll();

$judul = 'Data Penghuni';
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Data Penghuni</h3>
    <a href="tambah.php" class="btn btn-primary">+ Tambah Penghuni</a>
</div>

<?php flash_show(); ?>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Kontak</th>
                    <th>Email Login</th>
                    <th>Kamar</th>
                    <th>Tgl Masuk</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$tenants): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada data penghuni.</td></tr>
            <?php endif; ?>
            <?php foreach ($tenants as $i => $t): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($t['name']) ?></td>
                    <td><?= e($t['phone']) ?></td>
                    <td><?= e($t['email'] ?? '-') ?></td>
                    <td><?= e($t['room_number']) ?></td>
                    <td><?= e(date('d/m/Y', strtotime($t['entry_date']))) ?></td>
                    <td>
                        <?php if ($t['is_active']): ?>
                            <span class="badge bg-success">Aktif</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Keluar <?= e(date('d/m/Y', strtotime($t['exit_date']))) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="edit.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                        <?php if ($t['is_active']): ?>
                            <form action="keluar.php" method="post" class="d-inline"
                                  onsubmit="return confirm('Tandai <?= e($t['name']) ?> sudah keluar? Kamar <?= e($t['room_number']) ?> akan kembali kosong.');">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Keluar</button>
                            </form>
                        <?php else: ?>
                            <form action="hapus.php" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus permanen <?= e($t['name']) ?>? Riwayat pembayarannya ikut terhapus.');">
                                <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                                <button class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<a href="../dashboard.php" class="btn btn-link mt-3">&larr; Kembali ke Dashboard</a>
<?php include __DIR__ . '/../../includes/footer.php'; ?>