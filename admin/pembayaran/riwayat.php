<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT p.*, ' . SQL_TERBAYAR . ' AS terbayar, t.name, r.room_number
     FROM payments p
     JOIN tenants t ON t.id = p.tenant_id
     JOIN rooms r ON r.id = t.room_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$pay = $stmt->fetch();

if (!$pay) {
    flash_set('danger', 'Tagihan tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$list = $pdo->prepare('SELECT * FROM payment_installments WHERE payment_id = ? ORDER BY paid_date, id');
$list->execute([$id]);
$cicilan = $list->fetchAll();

$sisa = $pay['amount'] - $pay['terbayar'];

$judul = 'Riwayat Pembayaran';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3">Riwayat Pembayaran</h3>

<?php flash_show(); ?>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <div class="row">
            <div class="col-md-4">
                <div class="text-muted small">Penghuni</div>
                <div><?= e($pay['name']) ?> (Kamar <?= e($pay['room_number']) ?>)</div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Periode</div>
                <div><?= e(nama_periode($pay['period'])) ?></div>
            </div>
            <div class="col-md-4">
                <div class="text-muted small">Status</div>
                <div><?= status_badge($pay['status']) ?></div>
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
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Tanggal Bayar</th>
                    <th>Jumlah</th>
                    <th>Catatan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$cicilan): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada pembayaran masuk.</td></tr>
            <?php endif; ?>
            <?php foreach ($cicilan as $i => $c): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e(date('d/m/Y', strtotime($c['paid_date']))) ?></td>
                    <td><?= rupiah($c['amount']) ?></td>
                    <td><?= e($c['note'] ?? '-') ?></td>
                    <td class="text-end">
                        <form action="hapus-cicilan.php" method="post" class="d-inline"
                              onsubmit="return confirm('Hapus pembayaran <?= e(rupiah($c['amount'])) ?> ini? Status tagihan akan dihitung ulang.');">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    <?php if ($pay['status'] !== 'lunas'): ?>
        <a href="bayar.php?id=<?= (int)$pay['id'] ?>" class="btn btn-success">Catat Pembayaran</a>
    <?php endif; ?>
    <a href="index.php" class="btn btn-link">&larr; Kembali</a>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>