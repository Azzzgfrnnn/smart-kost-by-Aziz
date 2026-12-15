<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

$stmt = $pdo->prepare("DELETE FROM complaints WHERE id = ? AND status = 'selesai'");
$stmt->execute([$id]);

if ($stmt->rowCount()) {
    flash_set('success', 'Pengaduan berhasil dihapus.');
} else {
    flash_set('danger', 'Hanya pengaduan berstatus Selesai yang bisa dihapus.');
}

header('Location: index.php');
exit;