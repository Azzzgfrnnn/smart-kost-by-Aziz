<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$errors = [];
$room_number = '';
$type = 'Standar';
$price = '';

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

    if (!$errors && $db->countWhere('rooms', ['room_number' => $room_number]) > 0) {
        $errors[] = 'Nomor kamar sudah dipakai.';
    }

    if (!$errors) {
        $ok = $db->insert('rooms', [
            'room_number' => $room_number,
            'type'        => $type,
            'price'       => $price,
        ]);
        if ($ok) {
            flash_set('success', 'Kamar ' . $room_number . ' berhasil ditambahkan.');
            header('Location: index.php');
            exit;
        }
        $errors[] = 'Gagal menyimpan data kamar.';
    }
}

$judul = 'Tambah Kamar';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3">Tambah Kamar</h3>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post">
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
            <button class="btn btn-primary">Simpan</button>
            <a href="index.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>