<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM rooms WHERE id = ?');
$stmt->execute([$id]);
$room = $stmt->fetch();

if (!$room) {
    flash_set('danger', 'Data kamar tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$errors = [];
$room_number = $room['room_number'];
$type        = $room['type'];
$price       = $room['price'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $room_number = trim($_POST['room_number'] ?? '');
    $type        = trim($_POST['type'] ?? '');
    $price       = trim($_POST['price'] ?? '');

    if ($room_number === '') {
        $errors[] = 'Nomor kamar wajib diisi.';
    }
    if ($type === '') {
        $errors[] = 'Tipe kamar wajib dipilih.';
    }
    if ($price === '' || !is_numeric($price) || $price <= 0) {
        $errors[] = 'Harga harus berupa angka lebih dari 0.';
    }

    if (!$errors) {
        $cek = $pdo->prepare('SELECT id FROM rooms WHERE room_number = ? AND id <> ?');
        $cek->execute([$room_number, $id]);
        if ($cek->fetch()) {
            $errors[] = 'Nomor kamar sudah dipakai kamar lain.';
        }
    }

    if (!$errors) {
        $upd = $pdo->prepare('UPDATE rooms SET room_number = ?, type = ?, price = ? WHERE id = ?');
        $upd->execute([$room_number, $type, $price, $id]);
        flash_set('success', 'Data kamar berhasil diperbarui.');
        header('Location: index.php');
        exit;
    }
}

$judul = 'Edit Kamar';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3">Edit Kamar</h3>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post">
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <div class="mb-3">
                <label class="form-label">Nomor Kamar</label>
                <input type="text" name="room_number" class="form-control" value="<?= e($room_number) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Tipe</label>
                <select name="type" class="form-select">
                    <?php foreach (['Standar', 'AC'] as $t): ?>
                        <option value="<?= $t ?>" <?= $type === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Harga per Bulan (Rp)</label>
                <input type="number" name="price" class="form-control" min="1" value="<?= e($price) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Status</label>
                <input type="text" class="form-control" value="<?= e(ucfirst($room['status'])) ?>" disabled>
                <div class="form-text">Status berubah otomatis saat penghuni masuk atau keluar.</div>
            </div>
            <button class="btn btn-primary">Update</button>
            <a href="index.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>