<?php require_once __DIR__ . '/auth.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul ?? 'Kost Pintar') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="<?= BASE_URL ?>/index.php">Kost Pintar</a>
        <?php if (is_logged_in()): ?>
            <div class="d-flex align-items-center text-white">
                <span class="me-3"><?= e($_SESSION['name']) ?> (<?= e($_SESSION['role']) ?>)</span>
                <a class="btn btn-outline-light btn-sm" href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
            </div>
        <?php endif; ?>
    </div>
</nav>
<div class="container">