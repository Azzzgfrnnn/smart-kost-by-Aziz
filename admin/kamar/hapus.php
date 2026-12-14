<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

try {
    $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ? AND status = 'kosong'");
    $stmt->execute([$id]);

    if ($stmt->rowCount()) {
        flash_set('success', 'Kamar berhasil dihapus.');
    } else {
        flash_set('danger', 'Kamar tidak bisa dihapus karena sedang terisi atau tidak ditemukan.');
    }
} catch (PDOException $e) {
    flash_set('danger', 'Kamar tidak bisa dihapus karena masih punya riwayat penghuni.');
}

header('Location: index.php');
exit;