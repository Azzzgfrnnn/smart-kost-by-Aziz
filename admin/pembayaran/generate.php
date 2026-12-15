<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$period = date('Y-m');
$dibuat = 0;

try {
    $pdo->beginTransaction();

    $rows = $pdo->query(
        'SELECT t.id, t.entry_date, r.price
         FROM tenants t
         JOIN rooms r ON r.id = t.room_id
         WHERE t.is_active = 1'
    )->fetchAll();

    $cek = $pdo->prepare('SELECT id FROM payments WHERE tenant_id = ? AND period = ?');
    $ins = $pdo->prepare('INSERT INTO payments (tenant_id, period, amount, due_date) VALUES (?, ?, ?, ?)');

    foreach ($rows as $t) {
        if (substr($t['entry_date'], 0, 7) > $period) {
            continue; // belum masuk di bulan ini
        }
        $cek->execute([$t['id'], $period]);
        if ($cek->fetch()) {
            continue; // sudah punya tagihan bulan ini
        }
        $ins->execute([$t['id'], $period, $t['price'], hitung_due_date($period, $t['entry_date'])]);
        $dibuat++;
    }

    $pdo->commit();
    flash_set('success', $dibuat > 0
        ? $dibuat . ' tagihan ' . nama_periode($period) . ' berhasil dibuat.'
        : 'Semua penghuni aktif sudah punya tagihan ' . nama_periode($period) . '.');
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', 'Gagal membuat tagihan.');
}

header('Location: index.php?period=' . $period);
exit;