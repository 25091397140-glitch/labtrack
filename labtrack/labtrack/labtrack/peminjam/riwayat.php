<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('peminjam');
$pageTitle = 'Riwayat Peminjaman';
$repo = new PeminjamanRepository();

$fStatus = $_GET['status'] ?? '';
$daftar = $repo->byUser($user->getId(), $fStatus);

function badgeRiwayat(string $s): string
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

<h3 class="mb-4">Riwayat Peminjaman Saya</h3>

<form method="GET" class="row g-2 mb-3">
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
        <?php if ($fStatus !== ''): ?><a href="<?= e(url('peminjam/riwayat.php')) ?>" class="btn btn-link">Reset</a><?php endif; ?>
    </div>
</form>

<div class="table-responsive">
<table class="table table-striped table-hover bg-white align-middle">
    <thead class="table-light">
        <tr><th>ID</th><th>Diajukan</th><th>Pinjam</th><th>Rencana Kembali</th><th>Unit</th><th>Status</th><th>Aksi</th></tr>
    </thead>
    <tbody>
    <?php if (!$daftar): ?>
        <tr><td colspan="7" class="text-center text-muted">Belum ada riwayat peminjaman.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $p): ?>
        <tr>
            <td>#<?= (int)$p['id_peminjaman'] ?></td>
            <td><?= e(date('d/m/Y H:i', strtotime($p['tanggal_pengajuan']))) ?></td>
            <td><?= e(date('d/m/Y', strtotime($p['tanggal_pinjam']))) ?></td>
            <td><?= e(date('d/m/Y', strtotime($p['tanggal_rencana_kembali']))) ?></td>
            <td><?= (int)$p['jumlah_unit'] ?></td>
            <td><span class="badge text-bg-<?= badgeRiwayat($p['status']) ?>"><?= e($p['status']) ?></span></td>
            <td><a href="<?= e(url('peminjam/riwayat_detail.php?id=' . (int)$p['id_peminjaman'])) ?>" class="btn btn-sm btn-primary">Detail</a></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>