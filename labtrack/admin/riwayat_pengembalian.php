<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('admin');
$pageTitle = 'Riwayat Pengembalian';
$repo = new PengembalianRepository();

$q = trim($_GET['q'] ?? '');
$daftar = $repo->semua($q);

require __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Riwayat Pengembalian</h3>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="text" name="q" class="form-control" placeholder="Cari peminjam atau kode unit..." value="<?= e($q) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary">Cari</button>
        <?php if ($q !== ''): ?><a href="<?= e(url('admin/riwayat_pengembalian.php')) ?>" class="btn btn-link">Reset</a><?php endif; ?>
    </div>
</form>

<div class="table-responsive">
<table class="table table-striped table-hover bg-white align-middle">
    <thead class="table-light">
        <tr><th>#</th><th>Waktu</th><th>Peminjam</th><th>Unit dikembalikan</th><th>Diproses oleh</th><th>Catatan</th><th>Aksi</th></tr>
    </thead>
    <tbody>
    <?php if (!$daftar): ?>
        <tr><td colspan="7" class="text-center text-muted">Belum ada riwayat pengembalian.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $r): ?>
        <tr>
            <td>#<?= (int)$r['id_pengembalian'] ?></td>
            <td><?= e(date('d/m/Y H:i', strtotime($r['tanggal_pengembalian']))) ?></td>
            <td><?= e($r['nama_peminjam']) ?></td>
            <td><?= e($r['unit_kembali']) ?></td>
            <td><?= e($r['nama_admin']) ?></td>
            <td><?= e($r['catatan'] ?? '-') ?></td>
            <td><a href="<?= e(url('admin/pengembalian_proses.php?id=' . (int)$r['id_peminjaman'])) ?>" class="btn btn-sm btn-primary">Detail</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>