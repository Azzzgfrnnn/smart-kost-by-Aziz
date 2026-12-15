<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

// Tagihan yang sudah lunas tidak boleh dihapus (arsip pemasukan)
$stmt = $pdo->prepare("DELETE FROM payments WHERE id = ? AND status <> 'lunas'");
$stmt->execute([$id]);

if ($stmt->rowCount()) {
    flash_set('success', 'Tagihan berhasil dihapus.');
} else {
    flash_set('danger', 'Tagihan tidak ditemukan atau sudah lunas (tidak bisa dihapus).');
}

header('Location: index.php');
exit;