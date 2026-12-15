<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id     = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

if (!in_array($status, ['baru', 'proses', 'selesai'], true)) {
    flash_set('danger', 'Status tidak valid.');
} else {
    $stmt = $pdo->prepare('UPDATE complaints SET status = ? WHERE id = ?');
    $stmt->execute([$status, $id]);
    flash_set('success', 'Status pengaduan diperbarui menjadi ' . ucfirst($status) . '.');
}

header('Location: index.php');
exit;