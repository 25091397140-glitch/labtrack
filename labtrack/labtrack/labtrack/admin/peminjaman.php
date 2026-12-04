<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('admin');
$pageTitle = 'Pengajuan Peminjaman';
$repo = new PeminjamanRepository();

$fStatus = $_GET['status'] ?? 'menunggu';
$q = trim($_GET['q'] ?? '');
$daftar = $repo->all($fStatus, $q);

function badgePinjam(string $s): string
{
    return match ($s) {
        'menunggu' => 'warning',
        'disetujui' => 'primary',
        'berlangsung' => 'info',
        'selesai' => 'success',
        'ditolak' => 'danger',
        default => 'secondary',
    };
}

require __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Pengajuan Peminjaman</h3>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <input type="text" name="q" class="form-control" placeholder="Cari nama atau username..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Semua status</option>
            <?php foreach (PeminjamanRepository::STATUS as $s): ?>
                <option value="<?= e($s) ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary">Filter</button>
        <a href="<?= e(url('admin/peminjaman.php?status=')) ?>" class="btn btn-link">Semua</a>
    </div>
</form>

<div class="table-responsive">
<table class="table table-striped table-hover bg-white align-middle">
    <thead class="table-light">
        <tr>
            <th>ID</th><th>Peminjam</th><th>Diajukan</th><th>Pinjam</th><th>Rencana Kembali</th>
            <th>Unit</th><th>Status</th><th>Aksi</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$daftar): ?>
        <tr><td colspan="8" class="text-center text-muted">Belum ada data.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $p): ?>
        <tr>
            <td>#<?= (int)$p['id_peminjaman'] ?></td>
            <td><?= e($p['nama_peminjam']) ?> <small class="text-muted">(<?= e($p['username']) ?>)</small></td>
            <td><?= e(date('d/m/Y H:i', strtotime($p['tanggal_pengajuan']))) ?></td>
            <td><?= e(date('d/m/Y', strtotime($p['tanggal_pinjam']))) ?></td>
            <td><?= e(date('d/m/Y', strtotime($p['tanggal_rencana_kembali']))) ?></td>
            <td><?= (int)$p['jumlah_unit'] ?></td>
            <td><span class="badge text-bg-<?= badgePinjam($p['status']) ?>"><?= e($p['status']) ?></span></td>
            <td><a href="<?= e(url('admin/peminjaman_detail.php?id=' . (int)$p['id_peminjaman'])) ?>" class="btn btn-sm btn-primary">Detail</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>