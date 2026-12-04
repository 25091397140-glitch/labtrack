<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('peminjam');
$pageTitle = 'Daftar Alat';

$db = Database::getInstance()->getConnection();
$kategoriRepo = new KategoriRepository();
$listKategori = $kategoriRepo->all();

$q = trim($_GET['q'] ?? '');
$fKategori = (int)($_GET['kategori'] ?? 0);

$sql = "SELECT a.id_alat, a.nama_alat, a.merek, a.model, a.deskripsi, k.nama_kategori,
               COUNT(u.id_unit) AS total_unit,
               COALESCE(SUM(u.status_unit = 'tersedia' AND u.kondisi = 'baik'), 0) AS unit_tersedia
        FROM alat a
        JOIN kategori k ON k.id_kategori = a.id_kategori
        LEFT JOIN unit_alat u ON u.id_alat = a.id_alat";
$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(a.nama_alat LIKE ? OR a.merek LIKE ? OR a.model LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($fKategori > 0) {
    $where[] = 'a.id_kategori = ?';
    $params[] = $fKategori;
}
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' GROUP BY a.id_alat, a.nama_alat, a.merek, a.model, a.deskripsi, k.nama_kategori ORDER BY a.nama_alat';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$daftar = $stmt->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<h3 class="mb-4">Daftar Alat</h3>

<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4">
        <input type="text" name="q" class="form-control" placeholder="Cari nama, merek, atau model..." value="<?= e($q) ?>">
    </div>
    <div class="col-md-3">
        <select name="kategori" class="form-select">
            <option value="0">Semua kategori</option>
            <?php foreach ($listKategori as $k): ?>
                <option value="<?= (int)$k['id_kategori'] ?>" <?= $fKategori === (int)$k['id_kategori'] ? 'selected' : '' ?>>
                    <?= e($k['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto">
        <button class="btn btn-outline-primary">Filter</button>
        <?php if ($q !== '' || $fKategori > 0): ?><a href="<?= e(url('peminjam/alat.php')) ?>" class="btn btn-link">Reset</a><?php endif; ?>
    </div>
</form>

<div class="row g-3">
<?php if (!$daftar): ?>
    <div class="col-12"><div class="alert alert-secondary mb-0">Belum ada alat.</div></div>
<?php endif; ?>
<?php foreach ($daftar as $a): ?>
    <div class="col-md-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <span class="badge text-bg-secondary mb-2"><?= e($a['nama_kategori']) ?></span>
                <h5 class="card-title"><?= e($a['nama_alat']) ?></h5>
                <p class="text-muted mb-2"><?= e(trim(($a['merek'] ?? '') . ' ' . ($a['model'] ?? ''))) ?></p>
                <p class="small"><?= e($a['deskripsi'] ?? '') ?></p>
                <p class="mb-0">
                    Tersedia:
                    <strong class="<?= (int)$a['unit_tersedia'] > 0 ? 'text-success' : 'text-danger' ?>">
                        <?= (int)$a['unit_tersedia'] ?>
                    </strong> dari <?= (int)$a['total_unit'] ?> unit
                </p>
            </div>
            <?php if ((int)$a['unit_tersedia'] > 0): ?>
            <div class="card-footer bg-white border-0">
                <a href="<?= e(url('peminjam/ajukan.php?q=' . urlencode($a['nama_alat']))) ?>" class="btn btn-sm btn-primary">Ajukan pinjam</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>