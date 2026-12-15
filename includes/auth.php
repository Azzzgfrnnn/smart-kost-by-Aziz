<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_role($role) {
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        die('Akses ditolak.');
    }
}

// Aman menampilkan data ke HTML (cegah XSS)
function e($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// Notifikasi singkat setelah tambah/edit/hapus
function flash_set($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_show() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['msg']) . '</div>';
    }
}

// ---- Fungsi pembayaran ----

// Tagihan yang lewat jatuh tempo dan belum dibayar otomatis jadi 'nunggak'
function update_status_nunggak($pdo) {
    $pdo->prepare("UPDATE payments SET status = 'nunggak' WHERE status = 'belum' AND due_date < ?")
        ->execute([date('Y-m-d')]);
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function nama_periode($period) {
    $bulan = ['01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
              '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
              '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'];
    [$y, $m] = explode('-', $period);
    return ($bulan[$m] ?? $m) . ' ' . $y;
}

// Jatuh tempo = tanggal masuk penghuni, di bulan tagihan
function hitung_due_date($period, $entry_date) {
    $hari = (int)date('d', strtotime($entry_date));
    $maks = (int)date('t', strtotime($period . '-01'));
    return sprintf('%s-%02d', $period, min($hari, $maks));
}

function status_badge($status) {
    $map = ['lunas' => 'success', 'belum' => 'warning text-dark', 'nunggak' => 'danger'];
    return '<span class="badge bg-' . ($map[$status] ?? 'secondary') . '">' . e(ucfirst($status)) . '</span>';
}

function status_pengaduan_badge($status) {
    $map = ['baru' => 'primary', 'proses' => 'warning text-dark', 'selesai' => 'success'];
    return '<span class="badge bg-' . ($map[$status] ?? 'secondary') . '">' . e(ucfirst($status)) . '</span>';
}

// Potongan SQL: untuk total cicilan yang sudah masuk untuk tagihan (alias tabel harus 'p')
const SQL_TERBAYAR = '(SELECT COALESCE(SUM(i.amount), 0) FROM payment_installments i WHERE i.payment_id = p.id)';