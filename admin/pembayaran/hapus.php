<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id  = (int)($_POST['id'] ?? 0);
$pay = $db->get('payments', ['id' => $id]);

// Tagihan lunas atau yang sudah ada pembayaran masuk tidak boleh dihapus
if ($pay && $pay['status'] !== 'lunas' && $db->countWhere('payment_installments', ['payment_id' => $id]) === 0) {
    $db->del('payments', ['id' => $id]);
    flash_set('success', 'Tagihan berhasil dihapus.');
} else {
    flash_set('danger', 'Tagihan tidak bisa dihapus (sudah lunas, sudah ada pembayaran masuk, atau tidak ditemukan).');
}

header('Location: index.php');
exit;