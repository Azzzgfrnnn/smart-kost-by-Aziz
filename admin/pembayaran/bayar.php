<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare("UPDATE payments SET status = 'lunas', paid_date = ? WHERE id = ? AND status <> 'lunas'");
$stmt->execute([date('Y-m-d'), $id]);

if ($stmt->rowCount()) {
    flash_set('success', 'Pembayaran dicatat sebagai lunas.');
} else {
    flash_set('danger', 'Tagihan tidak ditemukan atau sudah lunas.');
}

header('Location: index.php');
exit;