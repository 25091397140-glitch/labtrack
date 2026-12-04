<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('admin');
$pageTitle = 'Unit Alat';
$repo = new UnitRepository();
$alatRepo = new AlatRepository();
$listAlat = $alatRepo->all();

$errors = [];
$editId = 0;
$form = [
    'id_alat' => 0, 'kode_unit' => '', 'nomor_seri' => '',
    'lokasi_penyimpanan' => '', 'kondisi' => 'baik', 'status_unit' => 'tersedia',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id_unit'] ?? 0);

    if ($aksi === 'simpan') {
        $form['id_alat']             = (int)($_POST['id_alat'] ?? 0);
        $form['kode_unit']           = trim($_POST['kode_unit'] ?? '');
        $form['nomor_seri']          = trim($_POST['nomor_seri'] ?? '');
        $form['lokasi_penyimpanan']  = trim($_POST['lokasi_penyimpanan'] ?? '');
        $form['kondisi']             = $_POST['kondisi'] ?? '';
        $form['status_unit']         = $_POST['status_unit'] ?? '';

        $lama = $id > 0 ? $repo->find($id) : null;

        if (!$alatRepo->find($form['id_alat'])) {
            $errors[] = 'Alat wajib dipilih.';
        }
        if ($form['kode_unit'] === '' || mb_strlen($form['kode_unit']) > 30) {
            $errors[] = 'Kode unit wajib diisi (maksimal 30 karakter).';
        } elseif ($repo->kodeExists($form['kode_unit'], $id)) {
            $errors[] = 'Kode unit sudah digunakan.';
        }
        if (mb_strlen($form['nomor_seri']) > 100) {
            $errors[] = 'Nomor seri maksimal 100 karakter.';
        } elseif ($form['nomor_seri'] !== '' && $repo->serialExists($form['nomor_seri'], $id)) {
            $errors[] = 'Nomor seri sudah digunakan.';
        }
        if ($form['lokasi_penyimpanan'] === '' || mb_strlen($form['lokasi_penyimpanan']) > 100) {
            $errors[] = 'Lokasi penyimpanan wajib diisi (maksimal 100 karakter).';
        }
        if (!in_array($form['kondisi'], UnitRepository::KONDISI, true)) {
            $errors[] = 'Kondisi tidak valid.';
        }
        if (!in_array($form['status_unit'], UnitRepository::STATUS, true)) {
            $errors[] = 'Status unit tidak valid.';
        }
        if ($id > 0 && !$lama) {
            $errors[] = 'Data unit tidak ditemukan.';
        }

        // Aturan bisnis: status "dipinjam" hanya boleh diatur lewat alur peminjaman
        if (!$errors) {
            $statusLama = $lama['status_unit'] ?? null;
            if ($form['status_unit'] === 'dipinjam' && $statusLama !== 'dipinjam') {
                $errors[] = 'Status "dipinjam" hanya bisa diatur lewat proses peminjaman.';
            }
            if ($statusLama === 'dipinjam' && $form['status_unit'] !== 'dipinjam') {
                $errors[] = 'Unit sedang dipinjam. Status berubah otomatis saat proses pengembalian.';
            }
        }

        if (!$errors) {
            if ($id > 0) {
                $repo->update($id, $form);
                Session::flash('success', 'Unit berhasil diperbarui.');
            } else {
                $repo->create($form);
                Session::flash('success', 'Unit berhasil ditambahkan.');
            }
            redirect('admin/unit.php');
        }

        $editId = $id;
    }

    if ($aksi === 'hapus') {
        $row = $repo->find($id);

        if (!$row) {
            Session::flash('danger', 'Unit tidak ditemukan.');
        } elseif ($row['status_unit'] === 'dipinjam') {
            Session::flash('danger', 'Unit sedang dipinjam dan tidak bisa dihapus.');
        } elseif ($repo->pernahDipinjam($id)) {
            Session::flash('danger', 'Unit tidak bisa dihapus karena sudah punya riwayat peminjaman. Ubah status menjadi "tidak tersedia" bila tidak dipakai lagi.');
        } else {
            try {
                $repo->delete($id);
                Session::flash('success', 'Unit berhasil dihapus.');
            } catch (PDOException $e) {
                Session::flash('danger', 'Unit tidak bisa dihapus karena masih terhubung dengan data lain.');
            }
        }
        redirect('admin/unit.php');
    }
}

// Mode edit: ?edit=ID
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $row = $repo->find((int)$_GET['edit']);
    if ($row) {
        $editId = (int)$row['id_unit'];
        $form = [
            'id_alat'            => (int)$row['id_alat'],
            'kode_unit'          => $row['kode_unit'],
            'nomor_seri'         => (string)$row['nomor_seri'],
            'lokasi_penyimpanan' => $row['lokasi_penyimpanan'],
            'kondisi'            => $row['kondisi'],
            'status_unit'        => $row['status_unit'],
        ];
    }
}

// Filter daftar
$q = trim($_GET['q'] ?? '');
$fAlat    = (int)($_GET['alat'] ?? 0);
$fKondisi = $_GET['kondisi'] ?? '';
$fStatus  = $_GET['status'] ?? '';
$daftar = $repo->all($q, $fAlat, $fKondisi, $fStatus);

function badgeKondisi(string $k): string
{
    return match ($k) {
        'baik' => 'success',
        'rusak' => 'danger',
        default => 'warning',
    };
}

function badgeStatus(string $s): string
{
    return match ($s) {
        'tersedia' => 'success',
        'dipinjam' => 'primary',
        default => 'secondary',
    };
}

require __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Unit Alat</h3>

<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h5 class="card-title"><?= $editId ? 'Ubah Unit' : 'Tambah Unit' ?></h5>
        <form method="POST" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_unit" value="<?= (int)$editId ?>">

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Alat</label>
                    <select name="id_alat" class="form-select" required>
                        <option value="0">-- Pilih alat --</option>
                        <?php foreach ($listAlat as $a): ?>
                            <option value="<?= (int)$a['id_alat'] ?>" <?= (int)$form['id_alat'] === (int)$a['id_alat'] ? 'selected' : '' ?>>
                                <?= e($a['nama_alat']) ?><?= $a['merek'] ? ' - ' . e($a['merek']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Kode Unit</label>
                    <input type="text" name="kode_unit" class="form-control" value="<?= e($form['kode_unit']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Nomor Seri (opsional)</label>
                    <input type="text" name="nomor_seri" class="form-control" value="<?= e($form['nomor_seri']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Lokasi Penyimpanan</label>
                    <input type="text" name="lokasi_penyimpanan" class="form-control" value="<?= e($form['lokasi_penyimpanan']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kondisi</label>
                    <select name="kondisi" class="form-select">
                        <?php foreach (UnitRepository::KONDISI as $k): ?>
                            <option value="<?= e($k) ?>" <?= $form['kondisi'] === $k ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $k)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Status Unit</label>
                    <select name="status_unit" class="form-select">
                        <?php foreach (UnitRepository::STATUS as $s): ?>
                            <option value="<?= e($s) ?>" <?= $form['status_unit'] === $s ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $s)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary"><?= $editId ? 'Simpan' : 'Tambah' ?></button>
                    <?php if ($editId): ?>
                        <a href="<?= e(url('admin/unit.php')) ?>" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <input type="text" name="q" class="form-control" placeholder="Cari kode, serial, lokasi..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-3">
        <select name="alat" class="form-select">
            <option value="0">Semua alat</option>
            <?php foreach ($listAlat as $a): ?>
                <option value="<?= (int)$a['id_alat'] ?>" <?= $fAlat === (int)$a['id_alat'] ? 'selected' : '' ?>><?= e($a['nama_alat']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="kondisi" class="form-select">
            <option value="">Semua kondisi</option>
            <?php foreach (UnitRepository::KONDISI as $k): ?>
                <option value="<?= e($k) ?>" <?= $fKondisi === $k ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $k)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Semua status</option>
            <?php foreach (UnitRepository::STATUS as $s): ?>
                <option value="<?= e($s) ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $s)) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary">Filter</button>
        <?php if ($q !== '' || $fAlat > 0 || $fKondisi !== '' || $fStatus !== ''): ?>
            <a href="<?= e(url('admin/unit.php')) ?>" class="btn btn-link">Reset</a>
        <?php endif; ?>
    </div>
</form>

<div class="table-responsive">
<table class="table table-striped table-hover bg-white align-middle">
    <thead class="table-light">
        <tr>
            <th>#</th><th>Kode</th><th>Alat</th><th>Nomor Seri</th><th>Lokasi</th>
            <th>Kondisi</th><th>Status</th><th style="width:170px">Aksi</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$daftar): ?>
        <tr><td colspan="8" class="text-center text-muted">Belum ada data.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $i => $u): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><strong><?= e($u['kode_unit']) ?></strong></td>
            <td><?= e($u['nama_alat']) ?></td>
            <td><?= e($u['nomor_seri'] ?? '-') ?></td>
            <td><?= e($u['lokasi_penyimpanan']) ?></td>
            <td><span class="badge text-bg-<?= badgeKondisi($u['kondisi']) ?>"><?= e(str_replace('_', ' ', $u['kondisi'])) ?></span></td>
            <td><span class="badge text-bg-<?= badgeStatus($u['status_unit']) ?>"><?= e(str_replace('_', ' ', $u['status_unit'])) ?></span></td>
            <td>
                <a href="<?= e(url('admin/unit.php?edit=' . (int)$u['id_unit'])) ?>" class="btn btn-sm btn-warning">Ubah</a>
                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus unit ini?');">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_unit" value="<?= (int)$u['id_unit'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>