<?php

declare(strict_types=1);

function validateProductInput(array $input, PDO $pdo, ?int $ignoreId = null): array
{
    $errors = [];

    $sku = trim((string) ($input['sku'] ?? ''));
    $name = trim((string) ($input['name'] ?? ''));
    $categoryId = filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT);
    $price = filter_var($input['price'] ?? null, FILTER_VALIDATE_FLOAT);
    $stock = filter_var($input['stock'] ?? null, FILTER_VALIDATE_INT);
    $minimumStock = filter_var($input['minimum_stock'] ?? 5, FILTER_VALIDATE_INT);

    if ($sku === '' || strlen($sku) > 50) {
        $errors['sku'] = 'SKU wajib diisi (maksimal 50 karakter).';
    } else {
        $sql = 'SELECT id FROM products WHERE sku = :sku';
        $params = ['sku' => $sku];
        if ($ignoreId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $ignoreId;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->fetch()) {
            $errors['sku'] = 'SKU sudah digunakan produk lain.';
        }
    }

    if ($name === '' || strlen($name) > 150) {
        $errors['name'] = 'Nama produk wajib diisi (maksimal 150 karakter).';
    }

    if ($categoryId === false || $categoryId <= 0) {
        $errors['category_id'] = 'Kategori wajib dipilih.';
    } else {
        $stmt = $pdo->prepare('SELECT id FROM categories WHERE id = :id');
        $stmt->execute(['id' => $categoryId]);
        if (!$stmt->fetch()) {
            $errors['category_id'] = 'Kategori tidak ditemukan.';
        }
    }

    if ($price === false || $price < 0) {
        $errors['price'] = 'Harga harus berupa angka dan tidak boleh negatif.';
    }

    if ($stock === false || $stock < 0) {
        $errors['stock'] = 'Stok harus berupa angka bulat dan tidak boleh negatif.';
    }

    if ($minimumStock === false || $minimumStock < 0) {
        $errors['minimum_stock'] = 'Minimum stok harus berupa angka bulat >= 0.';
    }

    return [
        'errors' => $errors,
        'data' => [
            'sku' => $sku,
            'name' => $name,
            'category_id' => $categoryId ?: 0,
            'price' => $price !== false ? $price : 0,
            'stock' => $stock !== false ? $stock : 0,
            'minimum_stock' => $minimumStock !== false ? $minimumStock : 5,
        ],
    ];
}
