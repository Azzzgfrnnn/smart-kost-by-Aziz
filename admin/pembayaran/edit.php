<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$rows = $db->sql(
    'SELECT p.*, ' . SQL_TERBAYAR . ' AS terbayar, t.name, r.room_number
     FROM payments p
     JOIN tenants t ON t.id = p.tenant_id
     JOIN rooms r ON r.id = t.room_id
     WHERE p.id = ?',
    [$id]
);
$pay = $rows[0] ?? null;

if (!$pay || $pay['status'] === 'lunas') {
    flash_set('danger', 'Tagihan tidak ditemukan atau sudah lunas (tidak bisa diedit).');
    header('Location: index.php');
    exit;
}

$errors = [];
$amount   = $pay['amount'];
$due_date = $pay['due_date'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount   = trim($_POST['amount'] ?? '');
    $due_date = trim($_POST['due_date'] ?? '');

    if ($amount === '' || !is_numeric($amount) || $amount <= 0) {
        $errors[] = 'Nominal harus berupa angka lebih dari 0.';
    } elseif ($pay['terbayar'] > 0 && $amount <= $pay['terbayar']) {
        $errors[] = 'Nominal harus lebih besar dari yang sudah dibayar (' . rupiah($pay['terbayar']) . '). '
                  . 'Kalau sisanya sudah dibayar, catat lewat tombol Bayar.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $due_date);
    if (!$d || $d->format('Y-m-d') !== $due_date) {
        $errors[] = 'Tanggal jatuh tempo tidak valid.';
    }

    if (!$errors) {
        $status_baru = ($due_date < date('Y-m-d')) ? 'nunggak' : 'belum';
        $ok = $db->save('payments', [
            'amount'   => $amount,
            'due_date' => $due_date,
            'status'   => $status_baru,
        ], ['id' => $id]);
        if ($ok) {
            flash_set('success', 'Tagihan berhasil diperbarui.');
            header('Location: index.php');
            exit;
        }
        $errors[] = 'Gagal memperbarui tagihan.';
    }
}

$judul = 'Edit Tagihan';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3">Edit Tagihan</h3>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post">
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <div class="mb-3">
                <label class="form-label">Penghuni</label>
                <input type="text" class="form-control" value="<?= e($pay['name']) ?> (Kamar <?= e($pay['room_number']) ?>)" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label">Periode</label>
                <input type="text" class="form-control" value="<?= e(nama_periode($pay['period'])) ?>" disabled>
            </div>
            <?php if ($pay['terbayar'] > 0): ?>
                <div class="alert alert-info">Sudah dibayar <?= rupiah($pay['terbayar']) ?>.</div>
            <?php endif; ?>
            <div class="mb-3">
                <label class="form-label">Nominal (Rp)</label>
                <input type="number" name="amount" class="form-control" min="1" value="<?= e($amount) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Jatuh Tempo</label>
                <input type="date" name="due_date" class="form-control" value="<?= e($due_date) ?>" required>
            </div>
            <button class="btn btn-primary">Update</button>
            <a href="index.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>