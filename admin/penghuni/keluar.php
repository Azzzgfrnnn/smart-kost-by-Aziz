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

    $stmt = $pdo->prepare('SELECT room_id, name FROM tenants WHERE id = ? AND is_active = 1 FOR UPDATE');
    $stmt->execute([$id]);
    $t = $stmt->fetch();
    if (!$t) {
        throw new Exception('Penghuni tidak ditemukan atau sudah keluar.');
    }

    $pdo->prepare('UPDATE tenants SET is_active = 0, exit_date = ? WHERE id = ?')
        ->execute([date('Y-m-d'), $id]);
    $pdo->prepare("UPDATE rooms SET status = 'kosong' WHERE id = ?")
        ->execute([$t['room_id']]);

    $pdo->commit();
    flash_set('success', $t['name'] . ' ditandai keluar. Kamar kembali kosong.');
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash_set('danger', ($ex instanceof PDOException) ? 'Terjadi kesalahan database.' : $ex->getMessage());
}

header('Location: index.php');
exit;