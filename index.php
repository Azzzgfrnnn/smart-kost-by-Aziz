<?php
require_once __DIR__ . '/includes/auth.php';

if (!is_logged_in()) {
    header('Location: ' . BASE_URL . '/auth/login.php');
} elseif ($_SESSION['role'] === 'admin') {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
} else {
    header('Location: ' . BASE_URL . '/penghuni/dashboard.php');
}
exit;