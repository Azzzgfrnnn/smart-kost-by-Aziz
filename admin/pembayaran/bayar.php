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
    flash_set('danger', 'Tagihan tidak ditemukan atau sudah lunas.');
    header('Location: index.php');
    exit;
}

$sisa    = $pay['amount'] - $pay['terbayar'];
$errors  = [];
$jumlah  = (int)round($sisa);
$tanggal = date('Y-m-d');
$note    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jumlah  = trim($_POST['amount'] ?? '');
    $tanggal = trim($_POST['paid_date'] ?? '');
    $note    = trim($_POST['note'] ?? '');

    if ($jumlah === '' || !is_numeric($jumlah) || $jumlah <= 0) {
        $errors[] = 'Jumlah bayar harus berupa angka lebih dari 0.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$d || $d->format('Y-m-d') !== $tanggal) {
        $errors[] = 'Tanggal bayar tidak valid.';
    } elseif ($tanggal > date('Y-m-d')) {
        $errors[] = 'Tanggal bayar tidak boleh di masa depan.';
    }
    if (mb_strlen($note) > 150) {
        $errors[] = 'Catatan maksimal 150 karakter.';
    }

    if (!$errors) {
        try {
            $db->begin();

            // Kunci tagihan supaya tidak bentrok kalau dicatat bersamaan
            $rows = $db->sql('SELECT amount, status FROM payments WHERE id = ? FOR UPDATE', [$id]);
            $row  = $rows[0] ?? null;
            if (!$row || $row['status'] === 'lunas') {
                throw new Exception('Tagihan sudah lunas atau tidak ditemukan.');
            }

            $total    = $db->sql(
                'SELECT COALESCE(SUM(amount), 0) AS total FROM payment_installments WHERE payment_id = ?',
                [$id]
            )[0]['total'];
            $sisa_now = round($row['amount'] - $total, 2);
            $bayar    = round((float)$jumlah, 2);

            if ($bayar > $sisa_now) {
                throw new Exception('Jumlah melebihi sisa tagihan (' . rupiah($sisa_now) . ').');
            }

            if (!$db->insert('payment_installments', [
                'payment_id' => $id,
                'amount'     => $jumlah,
                'paid_date'  => $tanggal,
                'note'       => $note !== '' ? $note : null,
            ])) {
                throw new Exception('Gagal menyimpan pembayaran.');
            }

            if ($bayar >= $sisa_now) {
                $tgl_lunas = $db->sql(
                    'SELECT MAX(paid_date) AS tgl FROM payment_installments WHERE payment_id = ?',
                    [$id]
                )[0]['tgl'];
                $db->save('payments', ['status' => 'lunas', 'paid_date' => $tgl_lunas], ['id' => $id]);
                $pesan = 'Pembayaran dicatat. Tagihan sudah LUNAS.';
            } else {
                $pesan = 'Cicilan ' . rupiah($bayar) . ' dicatat. Sisa tagihan ' . rupiah($sisa_now - $bayar) . '.';
            }

            $db->commit();
            flash_set('success', $pesan);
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

$judul = 'Catat Pembayaran';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3">Catat Pembayaran</h3>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <div class="text-muted small">Penghuni</div>
                <div><?= e($pay['name']) ?> (Kamar <?= e($pay['room_number']) ?>)</div>
            </div>
            <div class="col-md-6">
                <div class="text-muted small">Periode</div>
                <div><?= e(nama_periode($pay['period'])) ?></div>
            </div>
        </div>
        <hr>
        <div class="row text-center">
            <div class="col-4">
                <div class="text-muted small">Nominal tagihan</div>
                <div class="fw-bold"><?= rupiah($pay['amount']) ?></div>
            </div>
            <div class="col-4">
                <div class="text-muted small">Sudah dibayar</div>
                <div class="fw-bold text-success"><?= rupiah($pay['terbayar']) ?></div>
            </div>
            <div class="col-4">
                <div class="text-muted small">Sisa</div>
                <div class="fw-bold text-danger"><?= rupiah($sisa) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <form method="post">
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <div class="mb-3">
                <label class="form-label">Jumlah Dibayar (Rp)</label>
                <div class="input-group">
                    <input type="number" name="amount" id="amount" class="form-control" min="1" step="any"
                           max="<?= e((int)round($sisa)) ?>" value="<?= e($jumlah) ?>" required>
                    <button type="button" class="btn btn-outline-secondary"
                            onclick="document.getElementById('amount').value = <?= (int)round($sisa) ?>;">Isi sisa</button>
                </div>
                <div class="form-text">Maksimal sebesar sisa tagihan. Kalau kurang dari sisa, dicatat sebagai cicilan.</div>
            </div>
            <div class="mb-3">
                <label class="form-label">Tanggal Bayar</label>
                <input type="date" name="paid_date" class="form-control" max="<?= e(date('Y-m-d')) ?>"
                       value="<?= e($tanggal) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Catatan (opsional)</label>
                <input type="text" name="note" class="form-control" maxlength="150"
                       placeholder="Contoh: transfer BRI, cicilan ke-1" value="<?= e($note) ?>">
            </div>
            <button class="btn btn-success">Catat Pembayaran</button>
            <a href="index.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>