<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('peminjam');
$pageTitle = 'Ajukan Peminjaman';

$unitRepo = new UnitRepository();
$pinjamRepo = new PeminjamanRepository();

$errors = [];
$hariIni = date('Y-m-d');
$form = [
    'tanggal_pinjam' => $hariIni,
    'tanggal_rencana_kembali' => '',
    'catatan' => '',
];
$terpilih = [];

// Validasi format tanggal Y-m-d yang benar-benar ada di kalender
function tanggalValid(string $t): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();

    $form['tanggal_pinjam']           = trim($_POST['tanggal_pinjam'] ?? '');
    $form['tanggal_rencana_kembali']  = trim($_POST['tanggal_rencana_kembali'] ?? '');
    $form['catatan']                  = trim($_POST['catatan'] ?? '');

    // Ambil id unit yang dicentang, pastikan angka positif dan tanpa duplikat
    $kiriman = $_POST['unit'] ?? [];
    $terpilih = is_array($kiriman)
        ? array_values(array_unique(array_filter(array_map('intval', $kiriman), fn($v) => $v > 0)))
        : [];

    if (!$terpilih) {
        $errors[] = 'Pilih minimal satu unit.';
    } elseif (count($terpilih) > 10) {
        $errors[] = 'Maksimal 10 unit per pengajuan.';
    }

    if (!tanggalValid($form['tanggal_pinjam'])) {
        $errors[] = 'Tanggal pinjam tidak valid.';
    } elseif ($form['tanggal_pinjam'] < $hariIni) {
        $errors[] = 'Tanggal pinjam tidak boleh sebelum hari ini.';
    }

    if (!tanggalValid($form['tanggal_rencana_kembali'])) {
        $errors[] = 'Tanggal rencana kembali tidak valid.';
    } elseif (tanggalValid($form['tanggal_pinjam']) && $form['tanggal_rencana_kembali'] < $form['tanggal_pinjam']) {
        $errors[] = 'Tanggal kembali tidak boleh sebelum tanggal pinjam.';
    }

    if (mb_strlen($form['catatan']) > 500) {
        $errors[] = 'Catatan maksimal 500 karakter.';
    }

    if (!$errors) {
        try {
            $pinjamRepo->createPengajuan(
                $user->getId(),
                $form['tanggal_pinjam'],
                $form['tanggal_rencana_kembali'],
                $form['catatan'] !== '' ? $form['catatan'] : null,
                $terpilih
            );
            Session::flash('success', 'Pengajuan berhasil dikirim. Menunggu persetujuan admin.');
            redirect('peminjam/dashboard.php');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        } catch (PDOException $ex) {
            error_log('Gagal membuat pengajuan: ' . $ex->getMessage());
            $errors[] = 'Terjadi kesalahan saat menyimpan pengajuan.';
        }
    }
}

// Hanya unit yang boleh dipinjam: kondisi baik dan status tersedia
$q = trim($_GET['q'] ?? '');
$daftar = $unitRepo->all($q, 0, 'baik', 'tersedia');

require __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Ajukan Peminjaman</h3>

<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="text" name="q" class="form-control" placeholder="Cari kode, alat, lokasi..." value="<?= e($q) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary">Cari</button>
        <?php if ($q !== ''): ?><a href="<?= e(url('peminjam/ajukan.php')) ?>" class="btn btn-link">Reset</a><?php endif; ?>
    </div>
</form>

<form method="POST" novalidate>
    <?= Csrf::field() ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="card-title">1. Pilih unit yang tersedia</h5>
            <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th style="width:50px"></th><th>Kode</th><th>Alat</th><th>Merek / Model</th><th>Lokasi</th></tr>
                </thead>
                <tbody>
                <?php if (!$daftar): ?>
                    <tr><td colspan="5" class="text-center text-muted">Tidak ada unit tersedia.</td></tr>
                <?php endif; ?>
                <?php foreach ($daftar as $u): ?>
                    <tr>
                        <td>
                            <input class="form-check-input" type="checkbox" name="unit[]"
                                   value="<?= (int)$u['id_unit'] ?>"
                                   <?= in_array((int)$u['id_unit'], $terpilih, true) ? 'checked' : '' ?>>
                        </td>
                        <td><strong><?= e($u['kode_unit']) ?></strong></td>
                        <td><?= e($u['nama_alat']) ?></td>
                        <td><?= e(trim(($u['merek'] ?? '') . ' ' . ($u['model'] ?? ''))) ?></td>
                        <td><?= e($u['lokasi_penyimpanan']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h5 class="card-title">2. Tanggal dan keperluan</h5>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Tanggal Pinjam</label>
                    <input type="date" name="tanggal_pinjam" class="form-control"
                           min="<?= e($hariIni) ?>" value="<?= e($form['tanggal_pinjam']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Rencana Kembali</label>
                    <input type="date" name="tanggal_rencana_kembali" class="form-control"
                           min="<?= e($hariIni) ?>" value="<?= e($form['tanggal_rencana_kembali']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Catatan / Keperluan (opsional)</label>
                    <input type="text" name="catatan" class="form-control" maxlength="500" value="<?= e($form['catatan']) ?>">
                </div>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>