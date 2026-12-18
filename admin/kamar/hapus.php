<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id   = (int)($_POST['id'] ?? 0);
$room = $db->get('rooms', ['id' => $id]);

if ($room && $room['status'] === 'kosong') {
    try {
        $db->del('rooms', ['id' => $id]);
        flash_set('success', 'Kamar berhasil dihapus.');
    } catch (PDOException $e) {
        flash_set('danger', 'Kamar tidak bisa dihapus karena masih punya riwayat penghuni.');
    }
} else {
    flash_set('danger', 'Kamar tidak bisa dihapus karena sedang terisi atau tidak ditemukan.');
}

header('Location: index.php');
exit;