<?php
// Kerangka halaman setelah login: sidebar, bar atas, lalu pembuka area isi.
// Halaman cukup mengisi $pageTitle (opsional) dan $topAction = ['label' => '', 'href' => '', 'class' => 'btn-primary'] (opsional).
$user = $user ?? Guard::requireLogin();

$pageTitle = $pageTitle ?? '';
$role      = $user->getRole();
$nama      = $user->getNama();
$inisial   = strtoupper(mb_substr($nama, 0, 2));

// Status buka/tutup lab diatur admin lewat saklar di bar atas
date_default_timezone_set('Asia/Jakarta');
$lab = LabStatus::get();

// Halaman turunan menyorot menu induknya
$alias = [
    'peminjaman_detail.php'   => 'peminjaman.php',
    'pengembalian_proses.php' => 'pengembalian.php',
    'riwayat_detail.php'      => 'riwayat.php',
];
$file = basename($_SERVER['SCRIPT_NAME']);
$file = $alias[$file] ?? $file;

$menu = $user->getMenu();
$grup = $role === 'admin'
    ? ['Kontrol' => ['Dashboard', 'Pengajuan', 'Pengembalian', 'Riwayat Kembali'],
       'Master inventaris' => ['Kategori', 'Alat', 'Unit Alat']]
    : ['Menu peminjam' => array_keys($menu)];

$flash = Session::pullFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle !== '' ? $pageTitle . ' - ' : '') . e(APP_NAME) ?></title>
    <?php require __DIR__ . '/head_assets.php'; ?>
</head>
<body data-lab-url="<?= e(url('api/lab_status.php')) ?>">
<div class="shell">
    <aside class="side">
        <a class="brand" href="<?= e($user->getDashboardUrl()) ?>">
            <span class="logo"><?= barcode_svg(APP_NAME) ?></span>
            <span><b>LabTrack</b><small>Inventaris lab</small></span>
        </a>
        <nav aria-label="Menu utama">
            <?php foreach ($grup as $judul => $keys): ?>
                <h3><?= e($judul) ?></h3>
                <?php foreach ($keys as $label): if (!isset($menu[$label])) continue; ?>
                    <a href="<?= e($menu[$label]) ?>"<?= basename((string)parse_url($menu[$label], PHP_URL_PATH)) === $file ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="me">
            <i><?= e($inisial) ?></i>
            <div><b class="d-block text-truncate"><?= e($nama) ?></b><small><?= $role === 'admin' ? 'Admin lab' : 'Peminjam' ?></small></div>
            <a href="<?= e(url('auth/logout.php')) ?>">Keluar</a>
        </div>
    </aside>

    <div class="content">
        <div class="top">
            <?php if ($role === 'admin'): ?>
            <form class="labswitch" method="post" action="<?= e(url('api/lab_status.php')) ?>" data-lab-form>
                <?= Csrf::field() ?>
                <input type="hidden" name="status" value="<?= $lab['buka'] ? 'tutup' : 'buka' ?>" data-lab-next>
                <button type="submit" class="switch" role="switch" aria-checked="<?= $lab['buka'] ? 'true' : 'false' ?>" aria-label="Status lab: klik untuk mengubah" data-lab-switch>
                    <span class="switch-track"><span class="switch-knob"></span></span>
                    <span class="switch-text"><b data-lab-text><?= e($lab['teks']) ?></b><small data-lab-since><?= e($lab['sejak']) ?></small></span>
                </button>
            </form>
            <?php else: ?>
            <span class="lamp<?= $lab['buka'] ? '' : ' off' ?>" data-lab-lamp><span data-lab-text><?= e($lab['teks']) ?></span></span>
            <?php endif; ?>
            <span class="hours">Senin sampai Jumat, 08.00–16.00 WIB</span>
            <span class="sp"></span>
            <span class="date"><?= e(tanggal_id()) ?></span>
            <?php if (!empty($topAction)): ?>
                <a class="btn <?= e($topAction['class'] ?? 'btn-primary') ?>" href="<?= e($topAction['href']) ?>"><?= e($topAction['label']) ?></a>
            <?php endif; ?>
        </div>
        <main class="page">
<?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
