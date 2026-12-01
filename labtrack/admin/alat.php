<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('admin');
$pageTitle = 'Alat';
$repo = new AlatRepository();
$kategoriRepo = new KategoriRepository();
$listKategori = $kategoriRepo->all();

$errors = [];
$editId = 0;
$form = ['id_kategori' => 0, 'nama_alat' => '', 'merek' => '', 'model' => '', 'deskripsi' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id_alat'] ?? 0);

    if ($aksi === 'simpan') {
        $form['id_kategori'] = (int)($_POST['id_kategori'] ?? 0);
        $form['nama_alat']   = trim($_POST['nama_alat'] ?? '');
        $form['merek']       = trim($_POST['merek'] ?? '');
        $form['model']       = trim($_POST['model'] ?? '');
        $form['deskripsi']   = trim($_POST['deskripsi'] ?? '');

        if (!$kategoriRepo->find($form['id_kategori'])) {
            $errors[] = 'Kategori wajib dipilih.';
        }
        if ($form['nama_alat'] === '' || mb_strlen($form['nama_alat']) > 100) {
            $errors[] = 'Nama alat wajib diisi (maksimal 100 karakter).';
        }
        if (mb_strlen($form['merek']) > 100) {
            $errors[] = 'Merek maksimal 100 karakter.';
        }
        if (mb_strlen($form['model']) > 100) {
            $errors[] = 'Model maksimal 100 karakter.';
        }
        if ($id > 0 && !$repo->find($id)) {
            $errors[] = 'Data alat tidak ditemukan.';
        }

        if (!$errors) {
            if ($id > 0) {
                $repo->update($id, $form);
                Session::flash('success', 'Alat berhasil diperbarui.');
            } else {
                $repo->create($form);
                Session::flash('success', 'Alat berhasil ditambahkan.');
            }
            redirect('admin/alat.php');
        }

        $editId = $id;
    }

    if ($aksi === 'hapus') {
        if ($repo->countUnit($id) > 0) {
            Session::flash('danger', 'Alat tidak bisa dihapus karena masih memiliki unit.');
        } elseif (!$repo->find($id)) {
            Session::flash('danger', 'Alat tidak ditemukan.');
        } else {
            try {
                $repo->delete($id);
                Session::flash('success', 'Alat berhasil dihapus.');
            } catch (PDOException $e) {
                Session::flash('danger', 'Alat tidak bisa dihapus karena masih terhubung dengan data lain.');
            }
        }
        redirect('admin/alat.php');
    }
}

// Mode edit: ?edit=ID
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $row = $repo->find((int)$_GET['edit']);
    if ($row) {
        $editId = (int)$row['id_alat'];
        $form = [
            'id_kategori' => (int)$row['id_kategori'],
            'nama_alat'   => $row['nama_alat'],
            'merek'       => (string)$row['merek'],
            'model'       => (string)$row['model'],
            'deskripsi'   => (string)$row['deskripsi'],
        ];
    }
}

$q = trim($_GET['q'] ?? '');
$filterKategori = (int)($_GET['kategori'] ?? 0);
$daftar = $repo->all($q, $filterKategori);

require __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Data Alat</h3>

<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h5 class="card-title"><?= $editId ? 'Ubah Alat' : 'Tambah Alat' ?></h5>
        <form method="POST" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_alat" value="<?= (int)$editId ?>">

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kategori</label>
                    <select name="id_kategori" class="form-select" required>
                        <option value="0">-- Pilih kategori --</option>
                        <?php foreach ($listKategori as $k): ?>
                            <option value="<?= (int)$k['id_kategori'] ?>" <?= (int)$form['id_kategori'] === (int)$k['id_kategori'] ? 'selected' : '' ?>>
                                <?= e($k['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Nama Alat</label>
                    <input type="text" name="nama_alat" class="form-control" value="<?= e($form['nama_alat']) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Merek</label>
                    <input type="text" name="merek" class="form-control" value="<?= e($form['merek']) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Model</label>
                    <input type="text" name="model" class="form-control" value="<?= e($form['model']) ?>">
                </div>
                <div class="col-md-10">
                    <label class="form-label">Deskripsi</label>
                    <input type="text" name="deskripsi" class="form-control" value="<?= e($form['deskripsi']) ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary"><?= $editId ? 'Simpan' : 'Tambah' ?></button>
                    <?php if ($editId): ?>
                        <a href="<?= e(url('admin/alat.php')) ?>" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="text" name="q" class="form-control" placeholder="Cari nama, merek, atau model..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-3">
        <select name="kategori" class="form-select">
            <option value="0">Semua kategori</option>
            <?php foreach ($listKategori as $k): ?>
                <option value="<?= (int)$k['id_kategori'] ?>" <?= $filterKategori === (int)$k['id_kategori'] ? 'selected' : '' ?>>
                    <?= e($k['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary">Filter</button>
        <?php if ($q !== '' || $filterKategori > 0): ?>
            <a href="<?= e(url('admin/alat.php')) ?>" class="btn btn-link">Reset</a>
        <?php endif; ?>
    </div>
</form>

<div class="table-responsive">
<table class="table table-striped table-hover bg-white align-middle">
    <thead class="table-light">
        <tr>
            <th>#</th><th>Nama Alat</th><th>Kategori</th><th>Merek</th><th>Model</th>
            <th>Jumlah Unit</th><th style="width:170px">Aksi</th>
        </tr>
    </thead>
    <tbody>
    <?php if (!$daftar): ?>
        <tr><td colspan="7" class="text-center text-muted">Belum ada data.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $i => $a): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($a['nama_alat']) ?></td>
            <td><?= e($a['nama_kategori']) ?></td>
            <td><?= e($a['merek']) ?></td>
            <td><?= e($a['model']) ?></td>
            <td><?= (int)$a['jumlah_unit'] ?></td>
            <td>
                <a href="<?= e(url('admin/alat.php?edit=' . (int)$a['id_alat'])) ?>" class="btn btn-sm btn-warning">Ubah</a>
                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus alat ini?');">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_alat" value="<?= (int)$a['id_alat'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>