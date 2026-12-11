<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/escape.php';

if (currentUser()) {
    header('Location: /dashboard.php');
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, full_name, password_hash, role FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'username' => $user['username'],
                'full_name' => $user['full_name'],
                'role' => $user['role'],
            ];
            setFlash('success', 'Login berhasil! Selamat datang, ' . $user['full_name'] . '.');
            header('Location: /dashboard.php');
            exit;
        }

        $error = 'Username atau password salah.';
    }
}

$pageTitle = 'Login — Kala & Kata';
require_once __DIR__ . '/../views/header.php';
?>
<div class="card" style="max-width: 420px; margin: 40px auto; padding: 36px;">
    <div style="text-align: center; margin-bottom: 24px;">
        <h1 style="margin: 0 0 6px; color: var(--primary); font-family: Georgia, serif; font-size: 32px;">Kala & Kata</h1>
        <p style="margin: 0; color: var(--accent); font-size: 12px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase;">Sistem Inventaris Koleksi Buku</p>
    </div>
    <?php if ($error !== ''): ?>
        <div class="alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="/login.php">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" value="<?= e($username) ?>" placeholder="admin atau staff" autofocus>
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" placeholder="Masukkan password">
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%;">Masuk</button>
    </form>

    <div style="margin-top: 18px; padding: 12px; background: var(--accent-light); border-radius: 8px; font-size: 12px;">
        <strong>Akun Demo:</strong><br>
        Admin: <code>admin</code> / <code>password</code><br>
        Staff: <code>staff</code> / <code>password</code>
    </div>
</div>
<?php require_once __DIR__ . '/../views/footer.php'; ?>
