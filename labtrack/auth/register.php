<?php
require_once __DIR__ . '/../app/bootstrap.php';

$errors = [];
$nama = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = trim($_POST['nama'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    // Validasi server-side
    if ($nama === '' || mb_strlen($nama) > 100) {
        $errors[] = 'Nama wajib diisi (maksimal 100 karakter).';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{4,50}$/', $username)) {
        $errors[] = 'Username 4-50 karakter, hanya huruf, angka, dan underscore.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        $repo = new UserRepository();

        if ($repo->usernameExists($username)) {
            $errors[] = 'Username sudah digunakan.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $repo->createPeminjam($nama, $username, $hash);
            Session::flash('success', 'Registrasi berhasil. Silakan login.');
            redirect('auth/login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registrasi - <?= e(APP_NAME) ?></title>
    <?php require __DIR__ . '/../includes/head_assets.php'; ?>
</head>
<body>
<div class="auth">

    <?php require __DIR__ . '/../includes/auth_aside.php'; ?>

    <main class="auth-main">
        <div class="auth-box">
            <h1>Buat akun peminjam</h1>
            <p class="text-muted mb-4">Daftar dulu, lalu kamu bisa mengajukan peminjaman alat.</p>

            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <div class="mb-3">
                    <label class="form-label" for="nama">Nama lengkap</label>
                    <input type="text" id="nama" name="nama" class="form-control"
                           value="<?= e($nama) ?>" autocomplete="name" autofocus required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-control"
                           value="<?= e($username) ?>" autocomplete="username" required>
                    <div class="form-text">4-50 karakter: huruf, angka, dan underscore.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control"
                           autocomplete="new-password" required>
                    <div class="form-text">Minimal 8 karakter.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="konfirmasi">Konfirmasi password</label>
                    <input type="password" id="konfirmasi" name="konfirmasi" class="form-control"
                           autocomplete="new-password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Buat akun</button>
            </form>

            <p class="text-center mt-4 mb-0">
                Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>">Login</a>
            </p>
        </div>
    </main>

</div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
    <script src="<?= e(asset('assets/js/gsap-ui.js')) ?>"></script>
    <script type="module" src="<?= e(asset('assets/js/motion-ui.js')) ?>"></script>
</body>
</html>