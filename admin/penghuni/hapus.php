<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = (int)($_POST['id'] ?? 0);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT user_id FROM tenants WHERE id = ? AND is_active = 0 FOR UPDATE');
    $stmt->execute([$id]);
    $t = $stmt->fetch();
    if (!$t) {
        throw new Exception('Hanya penghuni yang sudah keluar yang bisa dihapus.');
    }

    $pdo->prepare('DELETE FROM tenants WHERE id = ?')->execute([$id]);
    if ($t['user_id']) {
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'penghuni'")->execute([$t['user_id']]);
    }

    $pdo->commit();
    flash_set('success', 'Data penghuni berhasil dihapus.');
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', ($ex instanceof PDOException) ? 'Terjadi kesalahan database.' : $ex->getMessage());
}

header('Location: index.php');
exit;