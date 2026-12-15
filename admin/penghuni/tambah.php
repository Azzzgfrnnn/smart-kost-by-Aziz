<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$rooms = $pdo->query(
    "SELECT id, room_number, type, price FROM rooms WHERE status = 'kosong' ORDER BY room_number"
)->fetchAll();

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

    if (!$errors) {
        $cek = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $cek->execute([$email]);
        if ($cek->fetch()) {
            $errors[] = 'Email sudah terdaftar.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Kunci baris kamar supaya tidak dobel diambil
            $cek = $pdo->prepare('SELECT status, price FROM rooms WHERE id = ? FOR UPDATE');
            $cek->execute([$room_id]);
            $room = $cek->fetch();
            if (!$room || $room['status'] !== 'kosong') {
                throw new Exception('Kamar sudah tidak tersedia.');
            }

            $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)')
                ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), 'penghuni']);
            $user_id = $pdo->lastInsertId();

            $pdo->prepare('INSERT INTO tenants (user_id, room_id, name, phone, entry_date) VALUES (?, ?, ?, ?, ?)')
                ->execute([$user_id, $room_id, $name, $phone, $entry_date]);
            $tenant_id = $pdo->lastInsertId();

            $pdo->prepare("UPDATE rooms SET status = 'terisi' WHERE id = ?")->execute([$room_id]);

            // Tagihan bulan pertama (jatuh tempo 7 hari setelah tanggal masuk)
            $pdo->prepare('INSERT INTO payments (tenant_id, period, amount, due_date) VALUES (?, ?, ?, ?)')
                ->execute([
                    $tenant_id,
                    date('Y-m', strtotime($entry_date)),
                    $room['price'],
                    date('Y-m-d', strtotime($entry_date . ' +7 days')),
                ]);

            $pdo->commit();
            flash_set('success', 'Penghuni ' . $name . ' berhasil ditambahkan, tagihan bulan pertama sudah dibuat.');
            header('Location: index.php');
            exit;
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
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