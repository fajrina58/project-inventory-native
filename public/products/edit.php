<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/escape.php';
require_once __DIR__ . '/../../helpers/validation.php';

requireAdmin();

$id = filter_var($_GET['id'] ?? $_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(400);
    exit('ID produk tidak valid.');
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = :id');
$stmt->execute(['id' => $id]);
$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    exit('Produk tidak ditemukan.');
}

$errors = [];
$old = $product;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    $result = validateProductInput($_POST, $pdo, (int) $id);
    $errors = $result['errors'];

    if (!$errors) {
        $data = $result['data'];
        $data['id'] = (int) $id;
        $update = $pdo->prepare('
            UPDATE products
            SET category_id = :category_id, sku = :sku, name = :name, price = :price, stock = :stock, minimum_stock = :minimum_stock
            WHERE id = :id
        ');
        $update->execute($data);
        setFlash('success', 'Produk berhasil diperbarui.');
        header('Location: /products/index.php');
        exit;
    }
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
$pageTitle = 'Edit Produk — Kala & Kata';
require_once __DIR__ . '/../../views/header.php';
?>
<div class="card" style="max-width: 560px; margin: 0 auto;">
    <h2 style="margin-top: 0; color: var(--primary);">Edit Produk</h2>
    <form method="POST" action="/products/edit.php?id=<?= (int) $id ?>">
        <div class="form-group">
            <label>SKU (Unik)</label>
            <input type="text" name="sku" value="<?= e((string) ($old['sku'] ?? '')) ?>">
            <?php if (isset($errors['sku'])): ?><div class="error-text"><?= e($errors['sku']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
            <label>Nama Produk</label>
            <input type="text" name="name" value="<?= e((string) ($old['name'] ?? '')) ?>">
            <?php if (isset($errors['name'])): ?><div class="error-text"><?= e($errors['name']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
            <label>Kategori</label>
            <select name="category_id">
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (string) ($old['category_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category_id'])): ?><div class="error-text"><?= e($errors['category_id']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
            <label>Harga (Rp)</label>
            <input type="number" name="price" min="0" value="<?= e((string) ($old['price'] ?? '')) ?>">
            <?php if (isset($errors['price'])): ?><div class="error-text"><?= e($errors['price']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
            <label>Stok</label>
            <input type="number" name="stock" min="0" value="<?= e((string) ($old['stock'] ?? '0')) ?>">
            <?php if (isset($errors['stock'])): ?><div class="error-text"><?= e($errors['stock']) ?></div><?php endif; ?>
        </div>
        <div class="form-group">
            <label>Minimum Stok</label>
            <input type="number" name="minimum_stock" min="0" value="<?= e((string) ($old['minimum_stock'] ?? '5')) ?>">
            <?php if (isset($errors['minimum_stock'])): ?><div class="error-text"><?= e($errors['minimum_stock']) ?></div><?php endif; ?>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        <a href="/products/index.php" class="btn btn-light">Batal</a>
    </form>
</div>
<?php require_once __DIR__ . '/../../views/footer.php'; ?>
