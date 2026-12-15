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
    $pdo->beginTransaction();

    $k = $pdo->prepare('SELECT payment_id FROM payment_installments WHERE id = ? FOR UPDATE');
    $k->execute([$id]);
    $row = $k->fetch();
    if (!$row) {
        throw new Exception('Data pembayaran tidak ditemukan.');
    }
    $payment_id = (int)$row['payment_id'];

    $p = $pdo->prepare('SELECT due_date FROM payments WHERE id = ? FOR UPDATE');
    $p->execute([$payment_id]);
    $pay = $p->fetch();

    $pdo->prepare('DELETE FROM payment_installments WHERE id = ?')->execute([$id]);

    // Tagihan kembali belum lunas: hitung ulang statusnya dari jatuh tempo
    $status = ($pay['due_date'] < date('Y-m-d')) ? 'nunggak' : 'belum';
    $pdo->prepare('UPDATE payments SET status = ?, paid_date = NULL WHERE id = ?')
        ->execute([$status, $payment_id]);

    $pdo->commit();
    flash_set('success', 'Pembayaran dihapus, status tagihan sudah diperbarui.');
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', ($ex instanceof PDOException) ? 'Terjadi kesalahan database.' : $ex->getMessage());
}

header('Location: ' . ($payment_id ? 'riwayat.php?id=' . $payment_id : 'index.php'));
exit;