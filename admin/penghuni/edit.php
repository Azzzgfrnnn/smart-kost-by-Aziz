<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$rows = $db->sql(
    'SELECT t.*, r.room_number, u.email
     FROM tenants t
     JOIN rooms r ON r.id = t.room_id
     LEFT JOIN users u ON u.id = t.user_id
     WHERE t.id = ?',
    [$id]
);
$tenant = $rows[0] ?? null;

if (!$tenant) {
    flash_set('danger', 'Data penghuni tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$errors = [];
$name       = $tenant['name'];
$phone      = $tenant['phone'];
$entry_date = $tenant['entry_date'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = trim($_POST['name'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $entry_date = trim($_POST['entry_date'] ?? '');

    if ($name === '') {
        $errors[] = 'Nama wajib diisi.';
    }
    if (!preg_match('/^[0-9+\- ]{8,20}$/', $phone)) {
        $errors[] = 'Nomor HP tidak valid (8-20 karakter, hanya angka, +, - dan spasi).';
    }
    $d = DateTime::createFromFormat('Y-m-d', $entry_date);
    if (!$d || $d->format('Y-m-d') !== $entry_date) {
        $errors[] = 'Tanggal masuk tidak valid.';
    }

    if (!$errors) {
        try {
            $db->begin();

            if (!$db->save('tenants', [
                'name'       => $name,
                'phone'      => $phone,
                'entry_date' => $entry_date,
            ], ['id' => $id])) {
                throw new Exception('Gagal memperbarui data penghuni.');
            }
            if ($tenant['user_id']) {
                $db->save('users', ['name' => $name], ['id' => $tenant['user_id']]);
            }

            $db->commit();
            flash_set('success', 'Data penghuni berhasil diperbarui.');
            header('Location: index.php');
            exit;
        } catch (Throwable $ex) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errors[] = ($ex instanceof PDOException) ? 'Terjadi kesalahan database.' : $ex->getMessage();
        }
    }
}

$judul = 'Edit Penghuni';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3">Edit Penghuni</h3>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post">
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="name" class="form-control" value="<?= e($name) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nomor HP</label>
                <input type="text" name="phone" class="form-control" value="<?= e($phone) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Tanggal Masuk</label>
                <input type="date" name="entry_date" class="form-control" value="<?= e($entry_date) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Kamar</label>
                <input type="text" class="form-control" value="<?= e($tenant['room_number']) ?>" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label">Email Login</label>
                <input type="text" class="form-control" value="<?= e($tenant['email'] ?? '-') ?>" disabled>
            </div>
            <button class="btn btn-primary">Update</button>
            <a href="index.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>