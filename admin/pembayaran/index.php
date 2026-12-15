<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

update_status_nunggak($pdo);

$period = $_GET['period'] ?? '';
if ($period !== '' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
    $period = '';
}
$status = $_GET['status'] ?? '';

$sql = 'SELECT p.*, ' . SQL_TERBAYAR . ' AS terbayar, t.name, r.room_number
        FROM payments p
        JOIN tenants t ON t.id = p.tenant_id
        JOIN rooms r ON r.id = t.room_id
        WHERE 1=1';
$params = [];
if ($period !== '') {
    $sql .= ' AND p.period = ?';
    $params[] = $period;
}
if (in_array($status, ['belum', 'lunas', 'nunggak'], true)) {
    $sql .= ' AND p.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY p.period DESC, t.name';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$total_terima = 0;
$total_sisa = 0;
foreach ($payments as $p) {
    $total_terima += $p['terbayar'];
    $total_sisa   += $p['amount'] - $p['terbayar'];
}

$judul = 'Data Pembayaran';
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h3 class="mb-0">Data Pembayaran</h3>
    <div class="d-flex gap-2">
        <form action="generate.php" method="post"
              onsubmit="return confirm('Buat tagihan <?= e(nama_periode(date('Y-m'))) ?> untuk semua penghuni aktif yang belum punya tagihan bulan ini?');">
            <button class="btn btn-outline-primary">Buat Tagihan Bulan Ini</button>
        </form>
        <a href="tambah.php" class="btn btn-primary">+ Tambah Tagihan</a>
    </div>
</div>

<?php flash_show(); ?>

<form method="get" class="row g-2 mb-3">
    <div class="col-auto">
        <input type="month" name="period" class="form-control" value="<?= e($period) ?>"
               onchange="this.form.submit()">
    </div>
    <div class="col-auto">
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <?php foreach (['belum' => 'Belum', 'lunas' => 'Lunas', 'nunggak' => 'Nunggak'] as $k => $v): ?>
                <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-secondary">Filter</button>
        <a href="index.php" class="btn btn-link">Reset</a>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card shadow-sm"><div class="card-body">
            <div class="text-muted small">Jumlah tagihan</div>
            <div class="fs-4"><?= count($payments) ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm"><div class="card-body">
            <div class="text-muted small">Sudah diterima</div>
            <div class="fs-4 text-success"><?= rupiah($total_terima) ?></div>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm"><div class="card-body">
            <div class="text-muted small">Belum diterima (sisa)</div>
            <div class="fs-4 text-danger"><?= rupiah($total_sisa) ?></div>
        </div></div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th>Periode</th>
                    <th>Nominal</th>
                    <th>Terbayar</th>
                    <th>Sisa</th>
                    <th>Jatuh Tempo</th>
                    <th>Tgl Lunas</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$payments): ?>
                <tr><td colspan="10" class="text-center text-muted py-4">Tidak ada tagihan untuk filter ini.</td></tr>
            <?php endif; ?>
            <?php foreach ($payments as $p): ?>
                <?php $sisa = $p['amount'] - $p['terbayar']; ?>
                <tr>
                    <td><?= e($p['name']) ?></td>
                    <td><?= e($p['room_number']) ?></td>
                    <td><?= e(nama_periode($p['period'])) ?></td>
                    <td><?= rupiah($p['amount']) ?></td>
                    <td class="text-success"><?= rupiah($p['terbayar']) ?></td>
                    <td class="<?= $sisa > 0 ? 'text-danger' : '' ?>"><?= rupiah($sisa) ?></td>
                    <td><?= e(date('d/m/Y', strtotime($p['due_date']))) ?></td>
                    <td><?= $p['paid_date'] ? e(date('d/m/Y', strtotime($p['paid_date']))) : '-' ?></td>
                    <td>
                        <?= status_badge($p['status']) ?>
                        <?php if ($p['terbayar'] > 0 && $p['status'] !== 'lunas'): ?>
                            <span class="badge bg-info text-dark">Dicicil</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                        <?php if ($p['status'] !== 'lunas'): ?>
                            <a href="bayar.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-success">Bayar</a>
                            <a href="edit.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                        <?php endif; ?>
                        <?php if ($p['terbayar'] > 0 || $p['status'] === 'lunas'): ?>
                            <a href="riwayat.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-secondary">Riwayat</a>
                        <?php endif; ?>
                        <?php if ($p['status'] !== 'lunas' && $p['terbayar'] == 0): ?>
                            <form action="hapus.php" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus tagihan ini?');">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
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