<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$judul = 'Dashboard Admin';
include __DIR__ . '/../includes/header.php';
?>
<h3>Dashboard Admin</h3>
<p>Selamat datang, <?= e($_SESSION['name']) ?>.</p>

<div class="d-flex flex-wrap gap-2">
    <a href="kamar/index.php" class="btn btn-primary">Kelola Kamar</a>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>