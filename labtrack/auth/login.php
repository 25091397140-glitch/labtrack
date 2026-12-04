<?php
require_once __DIR__ . '/../app/bootstrap.php';

// Kalau sudah login, langsung ke dashboard sesuai role
$sudahLogin = Auth::user();
if ($sudahLogin) {
    header('Location: ' . $sudahLogin->getDashboardUrl());
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (Auth::attempt($username, $password)) {
        header('Location: ' . Auth::user()->getDashboardUrl());
        exit;
    } else {
        $error = 'Username atau password salah.';
    }
}

$flash = Session::pullFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - <?= e(APP_NAME) ?></title>
    <?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body>
<div class="auth">

    <?php require __DIR__ . '/../includes/auth_aside.php'; ?>

    <main class="auth-main">
        <div class="auth-box">
            <h1>Masuk</h1>
            <p class="text-muted mb-4">Masuk untuk meminjam atau mengelola alat laboratorium.</p>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control"
                           value="<?= e($username) ?>" autocomplete="username" autofocus required>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control"
                           autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Masuk</button>
            </form>

            <p class="text-center mt-4 mb-1">
                Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Daftar sebagai peminjam</a>
            </p>
            <p class="text-center text-muted small mb-0">Akun admin dibuat oleh pengelola lab, bukan lewat pendaftaran.</p>
        </div>
    </main>

</div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
    <script src="<?= e(asset('assets/js/gsap-ui.js')) ?>"></script>
    <script type="module" src="<?= e(asset('assets/js/motion-ui.js')) ?>"></script>
</body>
</html>