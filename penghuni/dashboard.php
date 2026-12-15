<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('penghuni');

update_status_nunggak($pdo);

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS jml, COALESCE(SUM(p.amount - " . SQL_TERBAYAR . "), 0) AS total
     FROM payments p
     JOIN tenants t ON t.id = p.tenant_id
     WHERE t.user_id = ? AND p.status = 'nunggak'"
);
$stmt->execute([$_SESSION['user_id']]);
$tunggakan = $stmt->fetch();

$judul = 'Dashboard Penghuni';
include __DIR__ . '/../includes/header.php';
?>
<h3>Dashboard Penghuni</h3>
<p>Selamat datang, <?= e($_SESSION['name']) ?>.</p>

<?php if ($tunggakan['jml'] > 0): ?>
    <div class="alert alert-danger">
        Kamu punya <strong><?= (int)$tunggakan['jml'] ?> tagihan menunggak</strong>
        dengan total <strong><?= rupiah($tunggakan['total']) ?></strong>. Segera lakukan pembayaran.
    </div>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2">
    <a href="tagihan.php" class="btn btn-primary">Lihat Tagihan</a>
    <a href="pengaduan.php" class="btn btn-primary">Pengaduan</a>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>