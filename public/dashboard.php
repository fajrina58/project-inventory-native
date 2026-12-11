<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/escape.php';

requireLogin();

$summary = $pdo->query("
    SELECT
        COUNT(id) AS total_products,
        COALESCE(SUM(stock * price), 0) AS inventory_value,
        COALESCE(SUM(CASE WHEN stock <= minimum_stock THEN 1 ELSE 0 END), 0) AS low_stock_count
    FROM products
")->fetch();

$movementTotals = $pdo->query("
    SELECT
        COALESCE(SUM(CASE WHEN type = 'IN' THEN quantity ELSE 0 END), 0) AS total_in,
        COALESCE(SUM(CASE WHEN type = 'OUT' THEN quantity ELSE 0 END), 0) AS total_out
    FROM stock_movements
")->fetch();

$reportRows = $pdo->query("
    SELECT
        p.sku,
        p.name,
        c.name AS category_name,
        p.stock,
        p.minimum_stock,
        COALESCE(SUM(CASE WHEN sm.type = 'IN' THEN sm.quantity ELSE 0 END), 0) AS total_in,
        COALESCE(SUM(CASE WHEN sm.type = 'OUT' THEN sm.quantity ELSE 0 END), 0) AS total_out
    FROM products p
    JOIN categories c ON c.id = p.category_id
    LEFT JOIN stock_movements sm ON sm.product_id = p.id
    GROUP BY p.id, p.sku, p.name, c.name, p.stock, p.minimum_stock
    ORDER BY p.stock ASC, p.name ASC
")->fetchAll();

$pageTitle = 'Dashboard — Kala & Kata';
require_once __DIR__ . '/../views/header.php';
?>
<h2 style="margin-top: 0; color: var(--primary);">Dashboard Inventory</h2>

<div class="stats-grid">
    <div class="stat-card"><span>Total Produk</span><h2><?= (int) $summary['total_products'] ?></h2></div>
    <div class="stat-card"><span>Nilai Inventory</span><h2><?= e(formatRupiah($summary['inventory_value'])) ?></h2></div>
    <div class="stat-card"><span>Produk Stok Rendah</span><h2 style="color: var(--danger);"><?= (int) $summary['low_stock_count'] ?></h2></div>
    <div class="stat-card"><span>Barang Masuk</span><h2><?= (int) $movementTotals['total_in'] ?></h2></div>
    <div class="stat-card"><span>Barang Keluar</span><h2><?= (int) $movementTotals['total_out'] ?></h2></div>
</div>

<div class="card">
    <h3 style="margin-top: 0; color: var(--primary);">Laporan Ringkasan Stok per Produk</h3>
    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th>Stok</th>
                <th>Total Masuk</th>
                <th>Total Keluar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reportRows as $row): ?>
            <tr>
                <td><code><?= e($row['sku']) ?></code></td>
                <td style="font-weight: 600;"><?= e($row['name']) ?></td>
                <td><?= e($row['category_name']) ?></td>
                <td style="<?= (int) $row['stock'] <= (int) $row['minimum_stock'] ? 'color: var(--danger); font-weight: 700;' : '' ?>">
                    <?= (int) $row['stock'] ?> pcs
                </td>
                <td><?= (int) $row['total_in'] ?></td>
                <td><?= (int) $row['total_out'] ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../views/footer.php'; ?>
