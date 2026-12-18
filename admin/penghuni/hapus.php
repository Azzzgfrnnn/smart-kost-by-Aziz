<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

try {
    $db->begin();

    $rows = $db->sql('SELECT user_id FROM tenants WHERE id = ? AND is_active = 0 FOR UPDATE', [$id]);
    $t = $rows[0] ?? null;
    if (!$t) {
        throw new Exception('Hanya penghuni yang sudah keluar yang bisa dihapus.');
    }

    $db->del('tenants', ['id' => $id]);
    if ($t['user_id']) {
        $db->del('users', ['id' => $t['user_id'], 'role' => 'penghuni']);
    }

    $db->commit();
    flash_set('success', 'Data penghuni berhasil dihapus.');
} catch (Throwable $ex) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    flash_set('danger', ($ex instanceof PDOException) ? 'Terjadi kesalahan database.' : $ex->getMessage());
}

header('Location: index.php');
exit;