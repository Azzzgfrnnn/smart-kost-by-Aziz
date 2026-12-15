<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

update_status_nunggak($pdo);

// Kamar
$kamar = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'kosong'), 0) AS kosong,
            COALESCE(SUM(status = 'terisi'), 0) AS terisi
     FROM rooms"
)->fetch();

// Pemasukan bulan ini (yang sudah lunas dan dibayar di bulan ini)
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(amount), 0) FROM payment_installments
     WHERE paid_date >= ? AND paid_date <= ?"
);
$stmt->execute([date('Y-m-01'), date('Y-m-t')]);
$pemasukan = $stmt->fetchColumn();

// Penghuni aktif dan pengaduan baru
$penghuni_aktif = $pdo->query('SELECT COUNT(*) FROM tenants WHERE is_active = 1')->fetchColumn();
$pengaduan_baru = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status = 'baru'")->fetchColumn();

// Daftar penunggak
$penunggak = $pdo->query(
    "SELECT p.*, " . SQL_TERBAYAR . " AS terbayar, t.name, t.phone, t.is_active, r.room_number
     FROM payments p
     JOIN tenants t ON t.id = p.tenant_id
     JOIN rooms r ON r.id = t.room_id
     WHERE p.status = 'nunggak'
     ORDER BY p.due_date"
)->fetchAll();

$total_tunggakan = 0;
foreach ($penunggak as $p) {
    $total_tunggakan += $p['amount'] - $p['terbayar'];
}

$hari_ini = new DateTime('today');

$judul = 'Dashboard Admin';
include __DIR__ . '/../includes/header.php';
?>
<h3>Dashboard Admin</h3>
<p class="text-muted">Selamat datang, <?= e($_SESSION['name']) ?>. Ringkasan per <?= e(date('d/m/Y')) ?>.</p>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Kamar kosong</div>
            <div class="fs-3 text-success"><?= (int)$kamar['kosong'] ?></div>
            <div class="text-muted small">dari <?= (int)$kamar['total'] ?> kamar (<?= (int)$kamar['terisi'] ?> terisi)</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Penghuni aktif</div>
            <div class="fs-3"><?= (int)$penghuni_aktif ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Pemasukan bulan ini</div>
            <div class="fs-4 text-success"><?= rupiah($pemasukan) ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Pengaduan baru</div>
            <div class="fs-3 <?= $pengaduan_baru > 0 ? 'text-danger' : '' ?>"><?= (int)$pengaduan_baru ?></div>
        </div></div>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="kamar/index.php" class="btn btn-primary">Kelola Kamar</a>
    <a href="penghuni/index.php" class="btn btn-primary">Kelola Penghuni</a>
    <a href="pembayaran/index.php" class="btn btn-primary">Kelola Pembayaran</a>
    <a href="pengaduan/index.php" class="btn btn-primary">Kelola Pengaduan</a>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong>Daftar Penunggak</strong>
        <span class="text-danger">Total: <?= rupiah($total_tunggakan) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Penghuni</th>
                    <th>Kamar</th>
                    <th>Kontak</th>
                    <th>Periode</th>
                    <th>Nominal</th>
                    <th>Terlambat</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$penunggak): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada tunggakan. Semua aman.</td></tr>
            <?php endif; ?>
            <?php foreach ($penunggak as $p): ?>
                <?php $telat = (new DateTime($p['due_date']))->diff($hari_ini)->days; ?>
                <tr>
                    <td>
                        <?= e($p['name']) ?>
                        <?php if (!$p['is_active']): ?>
                            <span class="badge bg-secondary">Sudah keluar</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($p['room_number']) ?></td>
                    <td><?= e($p['phone']) ?></td>
                    <td><?= e(nama_periode($p['period'])) ?></td>
                    <td><?= rupiah($p['amount'] - $p['terbayar']) ?>
                        <?php if ($p['terbayar'] > 0): ?>
                            <div class="text-muted small">dari <?= rupiah($p['amount']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge bg-danger"><?= (int)$telat ?> hari</span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>