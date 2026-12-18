<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$payment_id = 0;

try {
    $db->begin();

    $rows = $db->sql('SELECT payment_id FROM payment_installments WHERE id = ? FOR UPDATE', [$id]);
    $row  = $rows[0] ?? null;
    if (!$row) {
        throw new Exception('Data pembayaran tidak ditemukan.');
    }
    $payment_id = (int)$row['payment_id'];

    $rows = $db->sql('SELECT due_date FROM payments WHERE id = ? FOR UPDATE', [$payment_id]);
    $pay  = $rows[0];

    $db->del('payment_installments', ['id' => $id]);

    // Tagihan kembali belum lunas: hitung ulang statusnya dari jatuh tempo
    $status = ($pay['due_date'] < date('Y-m-d')) ? 'nunggak' : 'belum';
    $db->save('payments', ['status' => $status, 'paid_date' => null], ['id' => $payment_id]);

    $db->commit();
    flash_set('success', 'Pembayaran dihapus, status tagihan sudah diperbarui.');
} catch (Throwable $ex) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    flash_set('danger', ($ex instanceof PDOException) ? 'Terjadi kesalahan database.' : $ex->getMessage());
}

header('Location: ' . ($payment_id ? 'riwayat.php?id=' . $payment_id : 'index.php'));
exit;