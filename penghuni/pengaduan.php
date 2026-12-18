<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('penghuni');

$rows = $db->sql(
    'SELECT t.id, r.room_number
     FROM tenants t
     JOIN rooms r ON r.id = t.room_id
     WHERE t.user_id = ? AND t.is_active = 1',
    [$_SESSION['user_id']]
);
$tenant = $rows[0] ?? null;

if (!$tenant) {
    header('Location: ' . BASE_URL . '/auth/logout.php');
    exit;
}

$errors = [];
$title = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($title === '' || mb_strlen($title) > 150) {
        $errors[] = 'Judul wajib diisi (maksimal 150 karakter).';
    }
    if (mb_strlen($description) < 10) {
        $errors[] = 'Deskripsi minimal 10 karakter, jelaskan masalahnya dengan jelas.';
    }

    if (!$errors) {
                $ok = $db->insert('complaints', [
            'tenant_id'   => $tenant['id'],
            'title'       => $title,
            'description' => $description,
        ]);
        if ($ok) {
            flash_set('success', 'Pengaduan berhasil dikirim.');
            header('Location: pengaduan.php');
            exit;
        }
        $errors[] = 'Gagal mengirim pengaduan.';
    }
}

$complaints = $db->sql('SELECT * FROM complaints WHERE tenant_id = ? ORDER BY created_at DESC', [$tenant['id']]);

$judul = 'Pengaduan Saya';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Pengaduan Saya</h3>

<?php flash_show(); ?>
<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h5 class="card-title">Kirim Pengaduan Baru</h5>
        <p class="text-muted small">Kamar <?= e($tenant['room_number']) ?></p>
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Judul</label>
                <input type="text" name="title" class="form-control" maxlength="150"
                       placeholder="Contoh: AC tidak dingin" value="<?= e($title) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Deskripsi</label>
                <textarea name="description" class="form-control" rows="3" required><?= e($description) ?></textarea>
            </div>
            <button class="btn btn-primary">Kirim</button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Judul</th>
                    <th>Deskripsi</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$complaints): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pengaduan.</td></tr>
            <?php endif; ?>
            <?php foreach ($complaints as $c): ?>
                <tr>
                    <td><?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></td>
                    <td><?= e($c['title']) ?></td>
                    <td><?= nl2br(e($c['description'])) ?></td>
                    <td><?= status_pengaduan_badge($c['status']) ?></td>
                    <td class="text-end">
                        <?php if ($c['status'] === 'baru'): ?>
                            <form action="pengaduan-hapus.php" method="post" class="d-inline"
                                  onsubmit="return confirm('Batalkan pengaduan ini?');">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Batalkan</button>
                            </form>
                        <?php else: ?>
                            <span class="text-muted">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<a href="dashboard.php" class="btn btn-link mt-3">&larr; Kembali ke Dashboard</a>
<?php include __DIR__ . '/../includes/footer.php'; ?>