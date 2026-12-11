<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';
require_once __DIR__ . '/../../helpers/escape.php';

requireLogin();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $type = strtoupper(trim((string) ($_POST['type'] ?? '')));
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);
    $notes = trim((string) ($_POST['notes'] ?? ''));

    if (!$productId || $productId <= 0) {
        $errors['product_id'] = 'Produk wajib dipilih.';
    }
    if (!in_array($type, ['IN', 'OUT'], true)) {
        $errors['type'] = 'Jenis transaksi harus IN atau OUT.';
    }
    if ($quantity === false || $quantity <= 0) {
        $errors['quantity'] = 'Jumlah harus lebih dari nol.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            $lockStmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = :id FOR UPDATE');
            $lockStmt->execute(['id' => $productId]);
            $product = $lockStmt->fetch();

            if (!$product) {
                throw new RuntimeException('Produk tidak ditemukan.');
            }

            if ($type === 'OUT' && $quantity > (int) $product['stock']) {
                throw new RuntimeException("Stok tidak mencukupi. Stok '{$product['name']}' saat ini {$product['stock']} pcs.");
            }

            $delta = $type === 'IN' ? $quantity : -$quantity;
            $updateStmt = $pdo->prepare('UPDATE products SET stock = stock + :delta WHERE id = :id');
            $updateStmt->execute(['delta' => $delta, 'id' => $productId]);

            $insertStmt = $pdo->prepare('
                INSERT INTO stock_movements (product_id, user_id, type, quantity, notes)
                VALUES (:product_id, :user_id, :type, :quantity, :notes)
            ');
            $insertStmt->execute([
                'product_id' => $productId,
                'user_id' => currentUser()['id'],
                'type' => $type,
                'quantity' => $quantity,
                'notes' => $notes !== '' ? $notes : null,
            ]);

            $pdo->commit();
            setFlash('success', 'Transaksi stok berhasil dicatat.');
            header('Location: /stock/index.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors['general'] = $e->getMessage();
        }
    }
}

$products = $pdo->query('SELECT id, sku, name, stock FROM products ORDER BY name ASC')->fetchAll();
$movements = $pdo->query('
    SELECT sm.*, p.sku, p.name AS product_name, u.full_name
    FROM stock_movements sm
    JOIN products p ON p.id = sm.product_id
    JOIN users u ON u.id = sm.user_id
    ORDER BY sm.created_at DESC, sm.id DESC
    LIMIT 20
')->fetchAll();

$pageTitle = 'Transaksi Stok — Kala & Kata';
require_once __DIR__ . '/../../views/header.php';
?>
<div style="display: grid; grid-template-columns: 350px 1fr; gap: 20px; align-items: start;">
    <div class="card">
        <h3 style="margin-top: 0; color: var(--primary);">Catat Barang Masuk / Keluar</h3>
        <?php if (isset($errors['general'])): ?>
            <div class="alert-error"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <form method="POST" action="/stock/index.php">
            <div class="form-group">
                <label>Produk</label>
                <select name="product_id">
                    <option value="">-- Pilih Produk --</option>
                    <?php foreach ($products as $prod): ?>
                        <option value="<?= (int) $prod['id'] ?>" <?= (string) ($_POST['product_id'] ?? '') === (string) $prod['id'] ? 'selected' : '' ?>>
                            <?= e($prod['sku'] . ' - ' . $prod['name']) ?> (Stok: <?= (int) $prod['stock'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['product_id'])): ?><div class="error-text"><?= e($errors['product_id']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Jenis Transaksi</label>
                <select name="type">
                    <option value="IN" <?= ($_POST['type'] ?? '') === 'IN' ? 'selected' : '' ?>>Barang Masuk (IN)</option>
                    <option value="OUT" <?= ($_POST['type'] ?? '') === 'OUT' ? 'selected' : '' ?>>Barang Keluar (OUT)</option>
                </select>
                <?php if (isset($errors['type'])): ?><div class="error-text"><?= e($errors['type']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Jumlah</label>
                <input type="number" name="quantity" min="1" value="<?= e((string) ($_POST['quantity'] ?? '1')) ?>">
                <?php if (isset($errors['quantity'])): ?><div class="error-text"><?= e($errors['quantity']) ?></div><?php endif; ?>
            </div>
            <div class="form-group">
                <label>Catatan (Opsional)</label>
                <input type="text" name="notes" value="<?= e((string) ($_POST['notes'] ?? '')) ?>" placeholder="Contoh: Restock / Terjual">
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%;">Simpan Transaksi</button>
        </form>
    </div>

    <div class="card">
        <h3 style="margin-top: 0; color: var(--primary);">Riwayat Transaksi Stok</h3>
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Produk</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Catatan</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$movements): ?>
                    <tr><td colspan="6" style="text-align: center; color: var(--text-muted);">Belum ada transaksi stok.</td></tr>
                <?php else: ?>
                    <?php foreach ($movements as $m): ?>
                    <tr>
                        <td><?= e($m['created_at']) ?></td>
                        <td style="font-weight: 600;"><?= e($m['sku'] . ' - ' . $m['product_name']) ?></td>
                        <td><strong><?= e($m['type']) ?></strong></td>
                        <td><?= (int) $m['quantity'] ?> pcs</td>
                        <td><?= e($m['notes'] ?? '-') ?></td>
                        <td><?= e($m['full_name']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once __DIR__ . '/../../views/footer.php'; ?>
