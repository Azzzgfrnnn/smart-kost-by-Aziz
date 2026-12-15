<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$tenants = $pdo->query(
    'SELECT t.id, t.name, t.entry_date, r.room_number, r.price
     FROM tenants t
     JOIN rooms r ON r.id = t.room_id
     WHERE t.is_active = 1
     ORDER BY t.name'
)->fetchAll();

$errors = [];
$tenant_id = 0;
$period = date('Y-m');
$amount = '';
$due_date = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenant_id = (int)($_POST['tenant_id'] ?? 0);
    $period    = trim($_POST['period'] ?? '');
    $amount    = trim($_POST['amount'] ?? '');
    $due_date  = trim($_POST['due_date'] ?? '');

    $cek = $pdo->prepare('SELECT id FROM tenants WHERE id = ? AND is_active = 1');
    $cek->execute([$tenant_id]);
    if (!$cek->fetch()) {
        $errors[] = 'Penghuni aktif wajib dipilih.';
    }
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
        $errors[] = 'Periode tidak valid.';
    }
    if ($amount === '' || !is_numeric($amount) || $amount <= 0) {
        $errors[] = 'Nominal harus berupa angka lebih dari 0.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $due_date);
    if (!$d || $d->format('Y-m-d') !== $due_date) {
        $errors[] = 'Tanggal jatuh tempo tidak valid.';
    }

    if (!$errors) {
        $cek = $pdo->prepare('SELECT id FROM payments WHERE tenant_id = ? AND period = ?');
        $cek->execute([$tenant_id, $period]);
        if ($cek->fetch()) {
            $errors[] = 'Penghuni ini sudah punya tagihan untuk periode tersebut.';
        }
    }

    if (!$errors) {
        $pdo->prepare('INSERT INTO payments (tenant_id, period, amount, due_date) VALUES (?, ?, ?, ?)')
            ->execute([$tenant_id, $period, $amount, $due_date]);
        flash_set('success', 'Tagihan berhasil ditambahkan.');
        header('Location: index.php');
        exit;
    }
}

$judul = 'Tambah Tagihan';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3">Tambah Tagihan</h3>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endforeach; ?>

<?php if (!$tenants): ?>
    <div class="alert alert-warning">Belum ada penghuni aktif. <a href="../penghuni/tambah.php">Tambah penghuni</a> dulu.</div>
<?php else: ?>
<div class="card shadow-sm">
    <div class="card-body">
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Penghuni</label>
                <select name="tenant_id" id="tenant" class="form-select" required>
                    <option value="">-- Pilih penghuni --</option>
                    <?php foreach ($tenants as $t): ?>
                        <option value="<?= (int)$t['id'] ?>" data-price="<?= e($t['price']) ?>" data-entry="<?= e($t['entry_date']) ?>"
                        <?= $tenant_id == $t['id'] ? 'selected' : '' ?>>
                            <?= e($t['name']) ?> (Kamar <?= e($t['room_number']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Periode (bulan tagihan)</label>
                <input type="month" name="period" id="period" class="form-control" value="<?= e($period) ?>" required>            
            </div>
            <div class="mb-3">
                <label class="form-label">Nominal (Rp)</label>
                <input type="number" name="amount" id="amount" class="form-control" min="1" value="<?= e($amount) ?>" required>
                <div class="form-text">Terisi otomatis sesuai harga kamar, boleh diubah. </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Jatuh Tempo</label>
                <input type="date" name="due_date" id="due_date" class="form-control" value="<?= e($due_date) ?>" required>            
            </div>
            <button class="btn btn-primary">Simpan</button>
            <a href="index.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
<script>
var tenant = document.getElementById('tenant');
var period = document.getElementById('period');
var amount = document.getElementById('amount');
var due    = document.getElementById('due_date');

function isiOtomatis() {
    var opt   = tenant.options[tenant.selectedIndex];
    var harga = opt.getAttribute('data-price');
    var masuk = opt.getAttribute('data-entry');
    if (harga) { amount.value = Math.round(harga); }
    if (masuk && period.value) {
        var p    = period.value.split('-');
        var hari = parseInt(masuk.split('-')[2], 10);
        var maks = new Date(p[0], p[1], 0).getDate();
        due.value = p[0] + '-' + p[1] + '-' + String(Math.min(hari, maks)).padStart(2, '0');
    }
}
tenant.addEventListener('change', isiOtomatis);
period.addEventListener('change', isiOtomatis);
</script>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>