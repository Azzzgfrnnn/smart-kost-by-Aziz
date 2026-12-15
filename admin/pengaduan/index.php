<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$status = $_GET['status'] ?? '';

$sql = 'SELECT c.*, t.name, r.room_number
        FROM complaints c
        JOIN tenants t ON t.id = c.tenant_id
        JOIN rooms r ON r.id = t.room_id';
$params = [];
if (in_array($status, ['baru', 'proses', 'selesai'], true)) {
    $sql .= ' WHERE c.status = ?';
    $params[] = $status;
} else {
    $status = '';
}
$sql .= ' ORDER BY FIELD(c.status, "baru", "proses", "selesai"), c.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

$judul = 'Data Pengaduan';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3">Data Pengaduan</h3>

<?php flash_show(); ?>

<form method="get" class="row g-2 mb-3">
    <div class="col-auto">
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <?php foreach (['baru' => 'Baru', 'proses' => 'Proses', 'selesai' => 'Selesai'] as $k => $v): ?>
                <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <a href="index.php" class="btn btn-link">Reset</a>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th>Judul</th>
                    <th>Deskripsi</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$complaints): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pengaduan.</td></tr>
            <?php endif; ?>
            <?php foreach ($complaints as $c): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></td>
                    <td><?= e($c['name']) ?></td>
                    <td><?= e($c['room_number']) ?></td>
                    <td><?= e($c['title']) ?></td>
                    <td><?= nl2br(e($c['description'])) ?></td>
                    <td><?= status_pengaduan_badge($c['status']) ?></td>
                    <td class="text-end">
                        <form action="status.php" method="post" class="d-inline-flex gap-1">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <?php foreach (['baru' => 'Baru', 'proses' => 'Proses', 'selesai' => 'Selesai'] as $k => $v): ?>
                                    <option value="<?= $k ?>" <?= $c['status'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        <?php if ($c['status'] === 'selesai'): ?>
                            <form action="hapus.php" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus pengaduan ini?');">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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