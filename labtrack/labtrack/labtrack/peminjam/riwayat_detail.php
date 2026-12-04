<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('peminjam');
$pageTitle = 'Detail Peminjaman';
$repo = new PeminjamanRepository();
$kembaliRepo = new PengembalianRepository();

$id = (int)($_GET['id'] ?? 0);

// findForUser: kalau peminjaman bukan milik user ini, hasilnya null
$pinjam = $repo->findForUser($id, $user->getId());
if (!$pinjam) {
    http_response_code(404);
    exit('<h1>404</h1><p>Data tidak ditemukan.</p><p><a href="' . e(url('peminjam/riwayat.php')) . '">Kembali</a></p>');
}

$units = $kembaliRepo->unitStatus($id);

function badgeDetail(string $s): string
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

<a href="<?= e(url('peminjam/riwayat.php')) ?>" class="btn btn-link px-0">&larr; Kembali ke riwayat</a>
<h3 class="mb-4">Detail Peminjaman #<?= (int)$pinjam['id_peminjaman'] ?></h3>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p class="mb-1"><strong>Diajukan:</strong> <?= e(date('d/m/Y H:i', strtotime($pinjam['tanggal_pengajuan']))) ?></p>
                <p class="mb-1"><strong>Tanggal pinjam:</strong> <?= e(date('d/m/Y', strtotime($pinjam['tanggal_pinjam']))) ?></p>
                <p class="mb-1"><strong>Rencana kembali:</strong> <?= e(date('d/m/Y', strtotime($pinjam['tanggal_rencana_kembali']))) ?></p>
            </div>
            <div class="col-md-6">
                <p class="mb-1"><strong>Status:</strong>
                    <span class="badge text-bg-<?= badgeDetail($pinjam['status']) ?>"><?= e($pinjam['status']) ?></span></p>
                <p class="mb-1"><strong>Diproses oleh:</strong> <?= e($pinjam['nama_admin'] ?? '-') ?></p>
                <p class="mb-1"><strong>Catatan:</strong> <?= e($pinjam['catatan'] ?? '-') ?></p>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body">
        <h5 class="card-title">Unit dalam peminjaman ini</h5>
        <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Kode</th><th>Alat</th><th>Lokasi</th><th>Pengembalian</th><th>Kondisi saat kembali</th></tr>
            </thead>
            <tbody>
            <?php foreach ($units as $u): ?>
                <tr>
                    <td><strong><?= e($u['kode_unit']) ?></strong></td>
                    <td><?= e($u['nama_alat']) ?></td>
                    <td><?= e($u['lokasi_penyimpanan']) ?></td>
                    <?php if ($u['id_detail_pengembalian'] !== null): ?>
                        <td><span class="badge text-bg-success">Sudah kembali</span>
                            <small class="text-muted"><?= e(date('d/m/Y H:i', strtotime($u['tanggal_pengembalian']))) ?></small></td>
                        <td><?= e(str_replace('_', ' ', $u['kondisi_saat_kembali'])) ?></td>
                    <?php else: ?>
                        <td><span class="badge text-bg-secondary">Belum kembali</span></td>
                        <td>-</td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>