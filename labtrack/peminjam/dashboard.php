<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('peminjam');
$idUser = $user->getId();

$peminjamanRepo = new PeminjamanRepository();
$alatRepo       = new AlatRepository();
$unitRepo       = new UnitRepository();

// Unit yang siap dipinjam, dikelompokkan per alat
$unitSiap = [];
foreach ($unitRepo->all('', 0, '', 'tersedia') as $u) {
    if ($u['kondisi'] !== 'baik') { continue; }
    $unitSiap[(int)$u['id_alat']][] = $u['kode_unit'];
}
$unitTersedia = array_sum(array_map('count', $unitSiap));

$pinjamanAktif = count($peminjamanRepo->byUser($idUser, 'berlangsung'));
$menunggu      = count($peminjamanRepo->byUser($idUser, 'menunggu'));
$totalRiwayat  = count($peminjamanRepo->byUser($idUser, 'selesai'));

$daftarAlat = array_filter($alatRepo->all(), fn($a) => (int)$a['jumlah_unit'] > 0);

$pageTitle = 'Dashboard Peminjam';
$topAction = ['label' => 'Ajukan peminjaman', 'href' => url('peminjam/ajukan.php'), 'class' => 'btn-teal'];
require __DIR__ . '/../includes/header.php';
?>

<div class="alert alert-warning" data-lab-note<?= LabStatus::get()['buka'] ? ' hidden' : '' ?>>Lab sedang tutup. Pengajuan tetap bisa dibuat, tetapi alat baru diserahkan saat lab buka.</div>

<div class="head">
    <h1>Alat yang bisa dipinjam hari ini</h1>
    <span class="pill">Akun aktif</span>
</div>

<div class="board">
    <div class="big">
        <span class="num"><?= $unitTersedia ?></span>
        <div><p>unit siap dipinjam</p><a href="<?= e(url('peminjam/alat.php')) ?>">Buka katalog</a></div>
    </div>
    <ul>
        <li><span>Sedang dipinjam</span><span class="num"><?= $pinjamanAktif ?></span><a href="<?= e(url('peminjam/riwayat.php?status=berlangsung')) ?>">Detail</a></li>
        <li><span>Menunggu validasi</span><span class="num"><?= $menunggu ?></span><a href="<?= e(url('peminjam/riwayat.php?status=menunggu')) ?>">Cek status</a></li>
        <li><span>Transaksi selesai</span><span class="num"><?= $totalRiwayat ?></span><a href="<?= e(url('peminjam/riwayat.php?status=selesai')) ?>">Arsip</a></li>
    </ul>
</div>

<h2 class="sec">Rak alat</h2>
<div class="sub">
    <span>Stok langsung dari database inventaris laboratorium.</span>
    <a href="<?= e(url('peminjam/alat.php')) ?>">Lihat semua katalog</a>
</div>

<?php if (!$daftarAlat): ?>
    <div class="empty">Belum ada alat yang terdaftar di inventaris.</div>
<?php else: ?>
<div class="shelf">
    <?php foreach ($daftarAlat as $a):
        $kode  = $unitSiap[(int)$a['id_alat']] ?? [];
        $sedia = count($kode);
    ?>
        <div class="item">
            <div>
                <h3><?= e($a['nama_alat']) ?></h3>
                <small><?= e(trim($a['merek'] . ' ' . $a['model'])) ?></small>
            </div>
            <div><small>Kategori</small><br><?= e($a['nama_kategori']) ?></div>
            <div>
                <?php if ($sedia === 0): ?>
                    <span class="full">Habis</span>
                <?php elseif ($sedia <= 2): ?>
                    <span class="low">Terbatas, <?= $sedia ?> unit</span>
                <?php else: ?>
                    <span class="many">Tersedia, <?= $sedia ?> unit</span>
                <?php endif; ?>
                <div class="chips">
                    <?php foreach (array_slice($kode, 0, 4) as $k): ?><span class="chip ok"><?= e($k) ?></span><?php endforeach; ?>
                    <?php if ($sedia > 4): ?><span class="chip">+<?= $sedia - 4 ?></span><?php endif; ?>
                </div>
            </div>
            <?php if ($sedia > 0): ?>
                <a class="btn btn-primary" href="<?= e(url('peminjam/ajukan.php?q=' . urlencode($a['nama_alat']))) ?>">Pinjam unit</a>
            <?php else: ?>
                <span></span>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
