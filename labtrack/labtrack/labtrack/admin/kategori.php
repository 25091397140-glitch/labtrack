<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('admin');
$pageTitle = 'Kategori';
$repo = new KategoriRepository();

$errors = [];
$editData = null;
$form = ['nama_kategori' => '', 'deskripsi' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Csrf::verify();
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id_kategori'] ?? 0);

    if ($aksi === 'simpan') {
        $form['nama_kategori'] = trim($_POST['nama_kategori'] ?? '');
        $form['deskripsi']     = trim($_POST['deskripsi'] ?? '');

        if ($form['nama_kategori'] === '' || mb_strlen($form['nama_kategori']) > 100) {
            $errors[] = 'Nama kategori wajib diisi (maksimal 100 karakter).';
        } elseif ($repo->namaExists($form['nama_kategori'], $id)) {
            $errors[] = 'Nama kategori sudah digunakan.';
        }

        if (!$errors) {
            if ($id > 0) {
                $repo->update($id, $form);
                Session::flash('success', 'Kategori berhasil diperbarui.');
            } else {
                $repo->create($form);
                Session::flash('success', 'Kategori berhasil ditambahkan.');
            }
            redirect('admin/kategori.php');
        }

        // Ada error: tampilkan lagi form dengan data yang diketik
        if ($id > 0) {
            $editData = ['id_kategori' => $id];
        }
    }

    if ($aksi === 'hapus') {
        if ($repo->countAlat($id) > 0) {
            Session::flash('danger', 'Kategori tidak bisa dihapus karena masih dipakai oleh alat.');
        } elseif (!$repo->find($id)) {
            Session::flash('danger', 'Kategori tidak ditemukan.');
        } else {
            try {
                $repo->delete($id);
                Session::flash('success', 'Kategori berhasil dihapus.');
            } catch (PDOException $e) {
                Session::flash('danger', 'Kategori tidak bisa dihapus karena masih terhubung dengan data lain.');
            }
        }
        redirect('admin/kategori.php');
    }
}

// Mode edit: ?edit=ID
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['edit'])) {
    $row = $repo->find((int)$_GET['edit']);
    if ($row) {
        $editData = $row;
        $form = ['nama_kategori' => $row['nama_kategori'], 'deskripsi' => (string)$row['deskripsi']];
    }
}

$q = trim($_GET['q'] ?? '');
$daftar = $repo->all($q);

require __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Kategori Alat</h3>

<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <h5 class="card-title"><?= $editData ? 'Ubah Kategori' : 'Tambah Kategori' ?></h5>
        <form method="POST" novalidate>
            <?= Csrf::field() ?>
            <input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_kategori" value="<?= (int)($editData['id_kategori'] ?? 0) ?>">

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Nama Kategori</label>
                    <input type="text" name="nama_kategori" class="form-control" value="<?= e($form['nama_kategori']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Deskripsi</label>
                    <input type="text" name="deskripsi" class="form-control" value="<?= e($form['deskripsi']) ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary"><?= $editData ? 'Simpan' : 'Tambah' ?></button>
                    <?php if ($editData): ?>
                        <a href="<?= e(url('admin/kategori.php')) ?>" class="btn btn-secondary">Batal</a>
                    <?php endif; ?>
                </div>
            </div>
        </form>
    </div>
</div>

<form method="GET" class="row g-2 mb-3">
    <div class="col-auto">
        <input type="text" name="q" class="form-control" placeholder="Cari kategori..." value="<?= e($q) ?>">
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary">Cari</button>
        <?php if ($q !== ''): ?><a href="<?= e(url('admin/kategori.php')) ?>" class="btn btn-link">Reset</a><?php endif; ?>
    </div>
</form>

<div class="table-responsive">
<table class="table table-striped table-hover bg-white align-middle">
    <thead class="table-light">
        <tr><th>#</th><th>Nama</th><th>Deskripsi</th><th>Jumlah Alat</th><th style="width:170px">Aksi</th></tr>
    </thead>
    <tbody>
    <?php if (!$daftar): ?>
        <tr><td colspan="5" class="text-center text-muted">Belum ada data.</td></tr>
    <?php endif; ?>
    <?php foreach ($daftar as $i => $k): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td><?= e($k['nama_kategori']) ?></td>
            <td><?= e($k['deskripsi']) ?></td>
            <td><?= (int)$k['jumlah_alat'] ?></td>
            <td>
                <a href="<?= e(url('admin/kategori.php?edit=' . (int)$k['id_kategori'])) ?>" class="btn btn-sm btn-warning">Ubah</a>
                <form method="POST" class="d-inline" onsubmit="return confirm('Hapus kategori ini?');">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id_kategori" value="<?= (int)$k['id_kategori'] ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>