<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare(
    "DELETE FROM payments
     WHERE id = ? AND status <> 'lunas'
       AND NOT EXISTS (SELECT 1 FROM payment_installments i WHERE i.payment_id = payments.id)"
);
$stmt->execute([$id]);

if ($stmt->rowCount()) {
    flash_set('success', 'Tagihan berhasil dihapus.');
} else {
    flash_set('danger', 'Tagihan tidak bisa dihapus (sudah lunas, sudah ada pembayaran masuk, atau tidak ditemukan).');
}

header('Location: index.php');
exit;