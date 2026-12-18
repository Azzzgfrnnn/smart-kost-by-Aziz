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
    $db->begin();

    $rows = $db->sql(
        'SELECT t.id, t.entry_date, r.price
         FROM tenants t
         JOIN rooms r ON r.id = t.room_id
         WHERE t.is_active = 1'
    );

    foreach ($rows as $t) {
        if (substr($t['entry_date'], 0, 7) > $period) {
            continue; // belum masuk di bulan ini
        }
        if ($db->countWhere('payments', ['tenant_id' => $t['id'], 'period' => $period]) > 0) {
            continue; // sudah punya tagihan bulan ini
        }
        if (!$db->insert('payments', [
            'tenant_id' => $t['id'],
            'period'    => $period,
            'amount'    => $t['price'],
            'due_date'  => hitung_due_date($period, $t['entry_date']),
        ])) {
            throw new Exception('Gagal membuat tagihan.');
        }
        $dibuat++;
    }

    $db->commit();
    flash_set('success', $dibuat > 0
        ? $dibuat . ' tagihan ' . nama_periode($period) . ' berhasil dibuat.'
        : 'Semua penghuni aktif sudah punya tagihan ' . nama_periode($period) . '.');
} catch (Throwable $ex) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    flash_set('danger', 'Gagal membuat tagihan.');
}

header('Location: index.php?period=' . $period);
exit;