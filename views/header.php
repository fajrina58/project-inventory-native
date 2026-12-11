<?php

declare(strict_types=1);

$user = currentUser();
$successMsg = getFlash('success');
$errorMsg = getFlash('error');
$currentPath = $_SERVER['SCRIPT_NAME'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Inventory Management System — P4') ?></title>
    <style>
        :root {
            --bg-page: #f4f1ea; --primary: #2d3b32; --primary-hover: #1f2822;
            --accent: #8c6239; --accent-light: #f3efe6; --text-main: #232b28;
            --text-muted: #6b7c73; --card-bg: #ffffff; --border-color: #e2ddd5;
            --danger: #b33939;
        }
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; background: var(--bg-page); color: var(--text-main); margin: 0; padding: 28px 20px 50px; }
        .container { max-width: 1100px; margin: 0 auto; }
        .topbar { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 12px 20px; margin-bottom: 24px; }
        .nav-links { display: flex; gap: 8px; flex-wrap: wrap; }
        .nav-link { text-decoration: none; color: var(--text-muted); font-weight: 600; font-size: 13px; padding: 8px 12px; border-radius: 8px; }
        .nav-link.active, .nav-link:hover { background: var(--accent-light); color: var(--primary); }
        .user-meta { display: flex; align-items: center; gap: 10px; font-size: 13px; }
        .badge-role { background: var(--primary); color: white; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .badge-role.staff { background: var(--accent); }
        .btn { display: inline-block; padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; border: none; cursor: pointer; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-danger { background: #fdf2f2; color: var(--danger); border: 1px solid #f0c5c5; }
        .btn-light { background: #f4f1ea; color: var(--primary); }
        .card { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 14px; padding: 24px; margin-bottom: 20px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: var(--card-bg); border: 1px solid var(--border-color); border-left: 4px solid var(--accent); border-radius: 12px; padding: 18px; }
        .stat-card span { font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); }
        .stat-card h2 { margin: 8px 0 0; font-size: 26px; color: var(--primary); }
        .alert-success { background: #edf7f1; color: #1f5c3a; border: 1px solid #b8dfc8; padding: 12px 18px; border-radius: 10px; margin-bottom: 18px; font-size: 14px; font-weight: 600; }
        .alert-error { background: #fdf2f2; color: var(--danger); border: 1px solid #f0c5c5; padding: 12px 18px; border-radius: 10px; margin-bottom: 18px; font-size: 14px; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: #f3efe6; color: var(--primary); font-size: 11px; text-transform: uppercase; padding: 13px 16px; border-bottom: 1px solid var(--border-color); }
        td { padding: 13px 16px; border-bottom: 1px solid var(--border-color); font-size: 13px; }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--text-muted); margin-bottom: 6px; }
        input, select { width: 100%; padding: 10px 12px; border: 1px solid var(--border-color); border-radius: 8px; font-size: 13px; background: #faf8f5; }
        .error-text { color: var(--danger); font-size: 12px; margin-top: 4px; }
    </style>
</head>
<body>
<div class="container">
    <?php if ($user): ?>
    <nav class="topbar">
        <div class="nav-links">
            <a href="/dashboard.php" class="nav-link <?= str_contains($currentPath, 'dashboard.php') ? 'active' : '' ?>">📊 Dashboard</a>
            <a href="/products/index.php" class="nav-link <?= str_contains($currentPath, '/products/') ? 'active' : '' ?>">📚 Produk</a>
            <a href="/stock/index.php" class="nav-link <?= str_contains($currentPath, '/stock/') ? 'active' : '' ?>">📦 Barang Masuk / Keluar</a>
        </div>
        <div class="user-meta">
            <span><?= e($user['full_name']) ?></span>
            <span class="badge-role <?= $user['role'] === 'staff' ? 'staff' : '' ?>"><?= e($user['role']) ?></span>
            <a href="/logout.php" class="btn btn-danger">Keluar</a>
        </div>
    </nav>
    <?php endif; ?>

    <?php if ($successMsg): ?>
        <div class="alert-success"><?= e($successMsg) ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        <div class="alert-error"><?= e($errorMsg) ?></div>
    <?php endif; ?>
