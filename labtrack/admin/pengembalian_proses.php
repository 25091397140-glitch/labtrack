<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('admin');
$pageTitle = 'Proses Pengembalian';
$pinjamRepo = new PeminjamanRepository();
$kembaliRepo = new PengembalianRepository();

$id = (int)($_GET['id'] ?? $_POST['id_peminjaman'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();

    $kondisiValid = ['baik', 'rusak', 'perlu_perbaikan'];
    $items = [];

    // Unit yang dicentang: kembalian[ID_DETAIL] = 1, kondisi[ID_DETAIL], catatan_unit[ID_DETAIL]
    $dicentang = $_POST['kembali'] ?? [];
    $kondisiPost = $_POST['kondisi'] ?? [];
    $catatanPost = $_POST['catatan_unit'] ?? [];

    try {
        if (is_array($dicentang)) {
            foreach ($dicentang as $idDetail => $v) {
                $idDetail = (int)$idDetail;
                $kondisi = is_array($kondisiPost) ? ($kondisiPost[$idDetail] ?? '') : '';
                $cat = is_array($catatanPost) ? trim((string)($catatanPost[$idDetail] ?? '')) : '';

                if (!in_array($kondisi, $kondisiValid, true)) {
                    throw new RuntimeException('Kondisi unit tidak valid.');
                }
                if (mb_strlen($cat) > 200) {
                    throw new RuntimeException('Catatan unit maksimal 200 karakter.');
                }
                $items[$idDetail] = ['kondisi' => $kondisi, 'catatan' => $cat !== '' ? $cat : null];
            }
        }

        $catatan = trim($_POST['catatan'] ?? '');
        if (mb_strlen($catatan) > 500) {
            throw new RuntimeException('Catatan maksimal 500 karakter.');
        }

        $kembaliRepo->proses($id, $user->getId(), $catatan !== '' ? $catatan : null, $items);
        Session::flash('success', 'Pengembalian berhasil dicatat.');
    } catch (RuntimeException $e) {
        Session::flash('danger', $e->getMessage());
    } catch (PDOException $ex) {
        error_log('Gagal memproses pengembalian: ' . $ex->getMessage());
        Session::flash('danger', 'Terjadi kesalahan saat memproses pengembalian.');
    }

    redirect('admin/pengembalian_proses.php?id=' . $id);
}

$pinjam = $pinjamRepo->find($id);
if (!$pinjam) {
    http_response_code(404);
    exit('<h1>404</h1><p>Data peminjaman tidak ditemukan.</p><p><a href="' . e(url('admin/pengembalian.php')) . '">Kembali</a></p>');
}

$units = $kembaliRepo->unitStatus($id);
$riwayat = $kembaliRepo->riwayat($id);
$bisaProses = in_array($pinjam['status'], ['disetujui', 'berlangsung'], true);

require __DIR__ . '/../includes/header.php';
?>

<a href="<?= e(url('admin/pengembalian.php')) ?>" class="btn btn-link px-0">&larr; Kembali ke daftar</a>
<h3 class="mb-4">Proses Pengembalian #<?= (int)$pinjam['id_peminjaman'] ?></h3>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <p class="mb-1"><strong>Peminjam:</strong> <?= e($pinjam['nama_peminjam']) ?> (<?= e($pinjam['username']) ?>)</p>
        <p class="mb-1"><strong>Pinjam:</strong> <?= e(date('d/m/Y', strtotime($pinjam['tanggal_pinjam']))) ?>
            &nbsp; <strong>Rencana kembali:</strong> <?= e(date('d/m/Y', strtotime($pinjam['tanggal_rencana_kembali']))) ?></p>
        <p class="mb-0"><strong>Status:</strong> <span class="badge text-bg-secondary"><?= e($pinjam['status']) ?></span></p>
    </div>
</div>

<form method="POST" novalidate>
    <?= Csrf::field() ?>
    <input type="hidden" name="id_peminjaman" value="<?= (int)$pinjam['id_peminjaman'] ?>">

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="card-title">Unit dalam peminjaman ini</h5>
            <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th style="width:50px"></th><th>Kode</th><th>Alat</th><th>Kondisi saat kembali</th><th>Catatan unit</th><th>Keterangan</th></tr>
                </thead>
                <tbody>
                <?php foreach ($units as $u): ?>
                    <?php $sudah = $u['id_detail_pengembalian'] !== null; ?>
                    <tr>
                        <td>
                            <?php if (!$sudah && $bisaProses): ?>
                                <input class="form-check-input" type="checkbox" name="kembali[<?= (int)$u['id_detail'] ?>]" value="1">
                            <?php endif; ?>
                        </td>
                        <td><strong><?= e($u['kode_unit']) ?></strong></td>
                        <td><?= e($u['nama_alat']) ?></td>
                        <?php if ($sudah): ?>
                            <td><?= e(str_replace('_', ' ', $u['kondisi_saat_kembali'])) ?></td>
                            <td><?= e($u['catatan_kembali'] ?? '-') ?></td>
                            <td><span class="badge text-bg-success">Sudah kembali</span>
                                <small class="text-muted"><?= e(date('d/m/Y H:i', strtotime($u['tanggal_pengembalian']))) ?></small></td>
                        <?php elseif ($bisaProses): ?>
                            <td>
                                <select name="kondisi[<?= (int)$u['id_detail'] ?>]" class="form-select form-select-sm">
                                    <option value="baik">baik</option>
                                    <option value="rusak">rusak</option>
                                    <option value="perlu_perbaikan">perlu perbaikan</option>
                                </select>
                            </td>
                            <td><input type="text" name="catatan_unit[<?= (int)$u['id_detail'] ?>]" class="form-control form-control-sm" maxlength="200"></td>
                            <td><span class="badge text-bg-warning">Belum kembali</span></td>
                        <?php else: ?>
                            <td>-</td><td>-</td><td><span class="badge text-bg-secondary">Tidak ada pengembalian</span></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <?php if ($bisaProses): ?>
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <label class="form-label">Catatan pengembalian (opsional)</label>
            <input type="text" name="catatan" class="form-control mb-3" maxlength="500">
            <button type="submit" class="btn btn-success">Simpan Pengembalian</button>
        </div>
    </div>
    <?php endif; ?>
</form>

<?php if ($riwayat): ?>
<div class="card shadow-sm">
    <div class="card-body">
        <h5 class="card-title">Riwayat pengembalian</h5>
        <ul class="mb-0">
        <?php foreach ($riwayat as $r): ?>
            <li>
                #<?= (int)$r['id_pengembalian'] ?> -
                <?= e(date('d/m/Y H:i', strtotime($r['tanggal_pengembalian']))) ?>
                oleh <?= e($r['nama_admin']) ?>
                <?= $r['catatan'] ? '(' . e($r['catatan']) . ')' : '' ?>
            </li>
        <?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>