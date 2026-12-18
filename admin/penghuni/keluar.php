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

    $rows = $db->sql('SELECT room_id, name FROM tenants WHERE id = ? AND is_active = 1 FOR UPDATE', [$id]);
    $t = $rows[0] ?? null;
    if (!$t) {
        throw new Exception('Penghuni tidak ditemukan atau sudah keluar.');
    }

    if (!$db->save('tenants', ['is_active' => 0, 'exit_date' => date('Y-m-d')], ['id' => $id])) {
        throw new Exception('Gagal memperbarui data penghuni.');
    }
    if (!$db->save('rooms', ['status' => 'kosong'], ['id' => $t['room_id']])) {
        throw new Exception('Gagal memperbarui status kamar.');
    }

    $db->commit();
    flash_set('success', $t['name'] . ' ditandai keluar. Kamar kembali kosong.');
} catch (Throwable $ex) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    flash_set('danger', ($ex instanceof PDOException) ? 'Terjadi kesalahan database.' : $ex->getMessage());
}

header('Location: index.php');
exit;