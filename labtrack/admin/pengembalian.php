<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('admin');
$pageTitle = 'Pengembalian';
$repo = new PeminjamanRepository();

$q = trim($_GET['q'] ?? '');
$aktif = array_merge($repo->all('disetujui', $q), $repo->all('berlangsung', $q));
usort($aktif, fn($a, $b) => strcmp($a['tanggal_rencana_kembali'], $b['tanggal_rencana_kembali']));

$hariIni = date('Y-m-d');

require __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Pengembalian</h3>
<p class="text-muted">Daftar peminjaman yang unitnya belum (seluruhnya) dikembalikan.</p>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="text" name="q" class="form-control" placeholder="Cari nama atau username..." value="<?= e($q) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary">Cari</button>
        <?php if ($q !== ''): ?><a href="<?= e(url('admin/pengembalian.php')) ?>" class="btn btn-link">Reset</a><?php endif; ?>
    </div>
</form>

<div class="table-responsive">
<table class="table table-striped table-hover bg-white align-middle">
    <thead class="table-light">
        <tr><th>ID</th><th>Peminjam</th><th>Pinjam</th><th>Rencana Kembali</th><th>Unit</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
    <?php if (!$aktif): ?>
        <tr><td colspan="7" class="text-center text-muted">Tidak ada peminjaman yang perlu dikembalikan.</td></tr>
    <?php endif; ?>
    <?php foreach ($aktif as $p): ?>
        <?php $telat = $p['tanggal_rencana_kembali'] < $hariIni; ?>
        <tr>
            <td>#<?= (int)$p['id_peminjaman'] ?></td>
            <td><?= e($p['nama_peminjam']) ?> <small class="text-muted">(<?= e($p['username']) ?>)</small></td>
            <td><?= e(date('d/m/Y', strtotime($p['tanggal_pinjam']))) ?></td>
            <td>
                <?= e(date('d/m/Y', strtotime($p['tanggal_rencana_kembali']))) ?>
                <?php if ($telat): ?><span class="badge text-bg-danger">Terlambat</span><?php endif; ?>
            </td>
            <td><?= (int)$p['jumlah_unit'] ?></td>
            <td><span class="badge text-bg-<?= $p['status'] === 'berlangsung' ? 'info' : 'primary' ?>"><?= e($p['status']) ?></span></td>
            <td><a href="<?= e(url('admin/pengembalian_proses.php?id=' . (int)$p['id_peminjaman'])) ?>" class="btn btn-sm btn-primary">Proses</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>