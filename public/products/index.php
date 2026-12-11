<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/escape.php';

requireLogin();

$search = trim((string) ($_GET['search'] ?? ''));
$categoryId = filter_var($_GET['category_id'] ?? '', FILTER_VALIDATE_INT) ?: null;

$allowedSort = ['name' => 'p.name', 'price' => 'p.price', 'stock' => 'p.stock', 'created_at' => 'p.created_at'];
$sortKey = $_GET['sort'] ?? 'created_at';
$sortColumn = $allowedSort[$sortKey] ?? 'p.created_at';

$direction = strtoupper((string) ($_GET['dir'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 5;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(p.name LIKE :search_name OR p.sku LIKE :search_sku)';
    $params['search_name'] = "%{$search}%";
    $params['search_sku'] = "%{$search}%";
}
if ($categoryId !== null && $categoryId > 0) {
    $where[] = 'p.category_id = :category_id';
    $params['category_id'] = $categoryId;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p {$whereSql}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$sql = "
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON c.id = p.category_id
    {$whereSql}
    ORDER BY {$sortColumn} {$direction}
    LIMIT :limit OFFSET :offset
";
$stmt = $pdo->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue(':' . $key, $val);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$pageTitle = 'Daftar Produk — Kala & Kata';
require_once __DIR__ . '/../../views/header.php';
?>
<div class="card">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 18px;">
        <h2 style="margin: 0; color: var(--primary);">Daftar Produk</h2>
        <?php if (isAdmin()): ?>
            <a href="/products/create.php" class="btn btn-primary">+ Tambah Produk</a>
        <?php endif; ?>
    </div>

    <form method="GET" action="/products/index.php" style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px;">
        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Cari nama atau SKU..." style="width: 220px;">
        <select name="category_id" style="width: 180px;">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="sort" style="width: 150px;">
            <option value="created_at" <?= $sortKey === 'created_at' ? 'selected' : '' ?>>Terbaru</option>
            <option value="name" <?= $sortKey === 'name' ? 'selected' : '' ?>>Nama</option>
            <option value="price" <?= $sortKey === 'price' ? 'selected' : '' ?>>Harga</option>
            <option value="stock" <?= $sortKey === 'stock' ? 'selected' : '' ?>>Stok</option>
        </select>
        <select name="dir" style="width: 110px;">
            <option value="DESC" <?= $direction === 'DESC' ? 'selected' : '' ?>>DESC</option>
            <option value="ASC" <?= $direction === 'ASC' ? 'selected' : '' ?>>ASC</option>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="/products/index.php" class="btn btn-light">Reset</a>
    </form>

    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th>Harga</th>
                <th>Stok</th>
                <?php if (isAdmin()): ?><th>Aksi</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!$products): ?>
                <tr><td colspan="<?= isAdmin() ? 6 : 5 ?>" style="text-align: center; color: var(--text-muted);">Data produk tidak ditemukan.</td></tr>
            <?php else: ?>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td><code><?= e($p['sku']) ?></code></td>
                    <td style="font-weight: 600;"><?= e($p['name']) ?></td>
                    <td><?= e($p['category_name']) ?></td>
                    <td><?= e(formatRupiah($p['price'])) ?></td>
                    <td style="<?= (int) $p['stock'] <= (int) $p['minimum_stock'] ? 'color: var(--danger); font-weight: 700;' : '' ?>">
                        <?= (int) $p['stock'] ?> pcs
                    </td>
                    <?php if (isAdmin()): ?>
                    <td>
                        <a href="/products/edit.php?id=<?= (int) $p['id'] ?>" class="btn btn-light">Edit</a>
                        <form method="POST" action="/products/delete.php" style="display: inline;" onsubmit="return confirm('Hapus produk ini?')">
                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($totalPages > 1): ?>
    <div style="margin-top: 16px; display: flex; gap: 6px; align-items: center;">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php
            $qs = http_build_query([
                'search' => $search,
                'category_id' => $categoryId ?? '',
                'sort' => $sortKey,
                'dir' => $direction,
                'page' => $i,
            ]);
            ?>
            <a href="/products/index.php?<?= e($qs) ?>" class="btn <?= $i === $page ? 'btn-primary' : 'btn-light' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../../views/footer.php'; ?>
