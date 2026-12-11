<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id) {
    setFlash('error', 'ID produk tidak valid.');
    header('Location: /products/index.php');
    exit;
}

$check = $pdo->prepare('SELECT COUNT(*) FROM stock_movements WHERE product_id = :id');
$check->execute(['id' => $id]);
if ((int) $check->fetchColumn() > 0) {
    setFlash('error', 'Produk tidak dapat dihapus karena sudah memiliki histori transaksi stok.');
    header('Location: /products/index.php');
    exit;
}

$stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
$stmt->execute(['id' => $id]);
setFlash('success', 'Produk berhasil dihapus.');
header('Location: /products/index.php');
exit;
