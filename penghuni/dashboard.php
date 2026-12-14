<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('penghuni');

$judul = 'Dashboard Penghuni';
include __DIR__ . '/../includes/header.php';
?>
<h3>Dashboard Penghuni</h3>
<p>Selamat datang, <?= e($_SESSION['name']) ?>.</p>
<?php include __DIR__ . '/../includes/footer.php'; ?>