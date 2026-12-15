<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('penghuni');

update_status_nunggak($pdo);

$stmt = $pdo->prepare(
    'SELECT p.*
     FROM payments p
     JOIN tenants t ON t.id = p.tenant_id
     WHERE t.user_id = ?
     ORDER BY p.period DESC'
);
$stmt->execute([$_SESSION['user_id']]);
$payments = $stmt->fetchAll();

$judul = 'Tagihan Saya';
include __DIR__ . '/../includes/header.php';
?>
<h3 class="mb-3">Tagihan Saya</h3>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Periode</th>
                    <th>Nominal</th>
                    <th>Jatuh Tempo</th>
                    <th>Tgl Bayar</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$payments): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada tagihan.</td></tr>
            <?php endif; ?>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><?= e(nama_periode($p['period'])) ?></td>
                    <td><?= rupiah($p['amount']) ?></td>
                    <td><?= e(date('d/m/Y', strtotime($p['due_date']))) ?></td>
                    <td><?= $p['paid_date'] ? e(date('d/m/Y', strtotime($p['paid_date']))) : '-' ?></td>
                    <td><?= status_badge($p['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="text-muted small mt-2">Pembayaran dilakukan langsung ke pengelola kost. Status berubah menjadi Lunas setelah admin mencatatnya.</p>

<a href="dashboard.php" class="btn btn-link mt-2">&larr; Kembali ke Dashboard</a>
<?php include __DIR__ . '/../includes/footer.php'; ?>