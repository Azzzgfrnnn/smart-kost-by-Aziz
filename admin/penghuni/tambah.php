<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$rooms = $db->sql(
    "SELECT id, room_number, type, price FROM rooms WHERE status = 'kosong' ORDER BY room_number"
);

$errors = [];
$name = $phone = $email = '';
$room_id = '';
$entry_date = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name       = trim($_POST['name'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $room_id    = (int)($_POST['room_id'] ?? 0);
    $entry_date = trim($_POST['entry_date'] ?? '');

    if ($name === '') {
        $errors[] = 'Nama wajib diisi.';
    }
    if (!preg_match('/^[0-9+\- ]{8,20}$/', $phone)) {
        $errors[] = 'Nomor HP tidak valid (8-20 karakter, hanya angka, +, - dan spasi).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($room_id <= 0) {
        $errors[] = 'Kamar wajib dipilih.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $entry_date);
    if (!$d || $d->format('Y-m-d') !== $entry_date) {
        $errors[] = 'Tanggal masuk tidak valid.';
    }

    if (!$errors && $db->countWhere('users', ['email' => $email]) > 0) {
        $errors[] = 'Email sudah terdaftar.';
    }

    if (!$errors) {
        try {
            $db->begin();

            // Kunci baris kamar supaya tidak dobel diambil
            $rows = $db->sql('SELECT status, price FROM rooms WHERE id = ? FOR UPDATE', [$room_id]);
            $room = $rows[0] ?? null;
            if (!$room || $room['status'] !== 'kosong') {
                throw new Exception('Kamar sudah tidak tersedia.');
            }

            if (!$db->insert('users', [
                'name'     => $name,
                'email'    => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role'     => 'penghuni',
            ])) {
                throw new Exception('Gagal membuat akun penghuni.');
            }
            $user_id = $db->lastId();

            if (!$db->insert('tenants', [
                'user_id'    => $user_id,
                'room_id'    => $room_id,
                'name'       => $name,
                'phone'      => $phone,
                'entry_date' => $entry_date,
            ])) {
                throw new Exception('Gagal menyimpan data penghuni.');
            }
            $tenant_id = $db->lastId();

            if (!$db->save('rooms', ['status' => 'terisi'], ['id' => $room_id])) {
                throw new Exception('Gagal memperbarui status kamar.');
            }

            // Tagihan bulan pertama (jatuh tempo 7 hari setelah tanggal masuk)
            if (!$db->insert('payments', [
                'tenant_id' => $tenant_id,
                'period'    => date('Y-m', strtotime($entry_date)),
                'amount'    => $room['price'],
                'due_date'  => date('Y-m-d', strtotime($entry_date . ' +7 days')),
            ])) {
                throw new Exception('Gagal membuat tagihan bulan pertama.');
            }

            $db->commit();
            flash_set('success', 'Penghuni ' . $name . ' berhasil ditambahkan, tagihan bulan pertama sudah dibuat.');
            header('Location: index.php');
            exit;
        } catch (Throwable $ex) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $errors[] = ($ex instanceof PDOException) ? 'Terjadi kesalahan database.' : $ex->getMessage();
        }
    }
}

$judul = 'Tambah Penghuni';
include __DIR__ . '/../../includes/header.php';
?>
<h3 class="mb-3">Tambah Penghuni</h3>

<?php foreach ($errors as $err): ?>
    <div class="alert alert-danger"><?= e($err) ?></div>
<?php endforeach; ?>

<?php if (!$rooms): ?>
    <div class="alert alert-warning">
        Tidak ada kamar yang kosong. <a href="../kamar/tambah.php">Tambah kamar</a> atau
        tandai penghuni lama sebagai keluar dulu.
    </div>
<?php else: ?>
<div class="card shadow-sm">
    <div class="card-body">
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="name" class="form-control" value="<?= e($name) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nomor HP</label>
                <input type="text" name="phone" class="form-control" value="<?= e($phone) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Kamar (yang kosong)</label>
                <select name="room_id" class="form-select" required>
                    <option value="">-- Pilih kamar --</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= (int)$r['id'] ?>" <?= $room_id == $r['id'] ? 'selected' : '' ?>>
                            <?= e($r['room_number']) ?> - <?= e($r['type']) ?> (<?= rupiah($r['price']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Tanggal Masuk</label>
                <input type="date" name="entry_date" class="form-control" value="<?= e($entry_date) ?>" required>
            </div>
            <hr>
            <p class="text-muted mb-2">Akun login penghuni</p>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password Awal</label>
                <input type="password" name="password" class="form-control" minlength="6" required>
            </div>
            <button class="btn btn-primary">Simpan</button>
            <a href="index.php" class="btn btn-secondary">Batal</a>
        </form>
    </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>