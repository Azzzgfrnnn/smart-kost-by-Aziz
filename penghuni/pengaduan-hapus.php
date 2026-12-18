<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('penghuni');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pengaduan.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

$terhapus = $db->sql(
    "DELETE c FROM complaints c
     JOIN tenants t ON t.id = c.tenant_id
     WHERE c.id = ? AND t.user_id = ? AND c.status = 'baru'",
    [$id, $_SESSION['user_id']]
);

if ($terhapus) {
    flash_set('success', 'Pengaduan dibatalkan.');
} else {
    flash_set('danger', 'Pengaduan tidak bisa dibatalkan (sudah diproses atau tidak ditemukan).');
}

header('Location: pengaduan.php');
exit;