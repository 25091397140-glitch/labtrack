<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('admin');
$pageTitle = 'Detail Peminjaman';
$repo = new PeminjamanRepository();

$id = (int)($_GET['id'] ?? $_POST['id_peminjaman'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $aksi = $_POST['aksi'] ?? '';

    try {
        if ($aksi === 'setujui') {
            $repo->setujui($id, $user->getId());
            Session::flash('success', 'Pengajuan disetujui. Status unit berubah menjadi dipinjam.');
        } elseif ($aksi === 'tolak') {
            $alasan = trim($_POST['alasan'] ?? '');
            if (mb_strlen($alasan) > 200) {
                throw new RuntimeException('Alasan penolakan maksimal 200 karakter.');
            }
            $repo->tolak($id, $user->getId(), $alasan !== '' ? $alasan : null);
            Session::flash('success', 'Pengajuan ditolak.');
        }
    } catch (RuntimeException $e) {
        Session::flash('danger', $e->getMessage());
    } catch (PDOException $ex) {
        error_log('Gagal memproses pengajuan: ' . $ex->getMessage());
        Session::flash('danger', 'Terjadi kesalahan saat memproses pengajuan.');
    }

    redirect('admin/peminjaman_detail.php?id=' . $id);
}

$pinjam = $repo->find($id);
if (!$pinjam) {
    http_response_code(404);
    exit('<h1>404</h1><p>Data peminjaman tidak ditemukan.</p><p><a href="' . e(url('admin/peminjaman.php')) . '">Kembali</a></p>');
}
$details = $repo->details($id);

function badgePinjamDetail(string $s): string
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

<a href="<?= e(url('admin/peminjaman.php')) ?>" class="btn btn-link px-0">&larr; Kembali ke daftar</a>
<h3 class="mb-4">Detail Peminjaman #<?= (int)$pinjam['id_peminjaman'] ?></h3>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <p class="mb-1"><strong>Peminjam:</strong> <?= e($pinjam['nama_peminjam']) ?> (<?= e($pinjam['username']) ?>)</p>
                <p class="mb-1"><strong>Diajukan:</strong> <?= e(date('d/m/Y H:i', strtotime($pinjam['tanggal_pengajuan']))) ?></p>
                <p class="mb-1"><strong>Tanggal pinjam:</strong> <?= e(date('d/m/Y', strtotime($pinjam['tanggal_pinjam']))) ?></p>
                <p class="mb-1"><strong>Rencana kembali:</strong> <?= e(date('d/m/Y', strtotime($pinjam['tanggal_rencana_kembali']))) ?></p>
            </div>
            <div class="col-md-6">
                <p class="mb-1"><strong>Status:</strong>
                    <span class="badge text-bg-<?= badgePinjamDetail($pinjam['status']) ?>"><?= e($pinjam['status']) ?></span>
                </p>
                <p class="mb-1"><strong>Diproses oleh:</strong> <?= e($pinjam['nama_admin'] ?? '-') ?></p>
                <p class="mb-1"><strong>Catatan:</strong> <?= e($pinjam['catatan'] ?? '-') ?></p>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h5 class="card-title">Unit yang dipinjam</h5>
        <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Kode</th><th>Alat</th><th>Nomor Seri</th><th>Lokasi</th><th>Kondisi</th><th>Status Unit</th></tr>
            </thead>
            <tbody>
            <?php foreach ($details as $d): ?>
                <tr>
                    <td><strong><?= e($d['kode_unit']) ?></strong></td>
                    <td><?= e($d['nama_alat']) ?></td>
                    <td><?= e($d['nomor_seri'] ?? '-') ?></td>
                    <td><?= e($d['lokasi_penyimpanan']) ?></td>
                    <td><?= e(str_replace('_', ' ', $d['kondisi'])) ?></td>
                    <td><?= e(str_replace('_', ' ', $d['status_unit'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>

<?php if ($pinjam['status'] === 'menunggu'): ?>
<div class="card shadow-sm">
    <div class="card-body">
        <h5 class="card-title">Proses pengajuan</h5>
        <div class="row g-3">
            <div class="col-md-4">
                <form method="POST" onsubmit="return confirm('Setujui pengajuan ini?');">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id_peminjaman" value="<?= (int)$pinjam['id_peminjaman'] ?>">
                    <input type="hidden" name="aksi" value="setujui">
                    <button type="submit" class="btn btn-success w-100">Setujui</button>
                </form>
            </div>
            <div class="col-md-8">
                <form method="POST" class="d-flex gap-2" onsubmit="return confirm('Tolak pengajuan ini?');">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="id_peminjaman" value="<?= (int)$pinjam['id_peminjaman'] ?>">
                    <input type="hidden" name="aksi" value="tolak">
                    <input type="text" name="alasan" class="form-control" maxlength="200" placeholder="Alasan penolakan (opsional)">
                    <button type="submit" class="btn btn-danger">Tolak</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>