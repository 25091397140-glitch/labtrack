<?php
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('admin');

$peminjamanRepo = new PeminjamanRepository();
$unitRepo       = new UnitRepository();

// Data langsung dari database
$antrian         = $peminjamanRepo->all('menunggu');
$perluPersetujuan = count($antrian);
$sedangDipinjam  = count($unitRepo->all('', 0, '', 'dipinjam'));
$totalUnit       = count($unitRepo->all());
$terlambat       = count($peminjamanRepo->terlambat());

$pageTitle = 'Dashboard Admin';
$topAction = ['label' => 'Tambah alat', 'href' => url('admin/alat.php'), 'class' => 'btn-yellow'];
require __DIR__ . '/../includes/header.php';
?>

<div class="head">
    <h1>Sirkulasi dan inventaris</h1>
    <div class="acts">
        <a class="btn btn-outline-primary" href="<?= e(url('admin/riwayat_pengembalian.php')) ?>">Log pengembalian</a>
        <a class="btn btn-primary" href="<?= e(url('admin/pengembalian.php')) ?>">Proses pengembalian</a>
    </div>
</div>

<div class="strip">
    <div><span class="num"><?= $perluPersetujuan ?></span><p>permintaan menunggu persetujuan</p></div>
    <div><span class="num"><?= $sedangDipinjam ?></span><p>unit sedang dipinjam</p></div>
    <div><span class="num"><?= $totalUnit ?></span><p>unit aset terdaftar</p></div>
    <div>
        <span class="num"><?= $terlambat ?></span>
        <p>unit terlambat kembali</p>
        <small class="<?= $terlambat > 0 ? 'bad' : 'ok' ?>"><?= $terlambat > 0 ? 'Lewat tenggat, segera tindak lanjuti' : 'Semua tepat waktu' ?></small>
    </div>
</div>

<h2 class="sec">Antrean persetujuan</h2>
<div class="sub">
    <span>Periksa permintaan mahasiswa sebelum unit diserahkan.</span>
    <a href="<?= e(url('admin/peminjaman.php')) ?>">Lihat semua transaksi</a>
</div>

<?php if (!$antrian): ?>
    <div class="empty">Tidak ada pengajuan yang menunggu. Permintaan baru akan muncul di sini.</div>
<?php endif; ?>

<?php foreach ($antrian as $p):
    $detail = $peminjamanRepo->details((int)$p['id_peminjaman']);
    $namaAlat = $detail ? $detail[0]['nama_alat'] : '-';
    $jumlah = (int)$p['jumlah_unit'];
    $sama = $p['tanggal_pinjam'] === $p['tanggal_rencana_kembali'];
?>
    <article class="ticket">
        <div class="stub">
            <b>#REQ-<?= (int)$p['id_peminjaman'] ?></b>
            <div class="bcw"><?= barcode_svg('REQ' . (int)$p['id_peminjaman']) ?></div>
        </div>
        <dl>
            <div><dt>Peminjam</dt><dd><?= e($p['nama_peminjam']) ?><small><?= e($p['username']) ?><?= !empty($p['catatan']) ? ', ' . e($p['catatan']) : '' ?></small></dd></div>
            <div><dt>Alat diminta</dt><dd><?= e($namaAlat) ?><small><?= $jumlah ?> unit</small></dd></div>
            <div><dt>Jadwal</dt><dd><?= e(tanggal_id($p['tanggal_pinjam'])) ?><small><?= $sama ? 'dikembalikan hari yang sama' : 'kembali ' . e(tanggal_id($p['tanggal_rencana_kembali'])) ?></small></dd></div>
        </dl>
        <div class="act">
            <span class="stamp">Menunggu</span>
            <a class="btn btn-primary" href="<?= e(url('admin/peminjaman_detail.php?id=' . (int)$p['id_peminjaman'])) ?>">Tinjau dan proses</a>
        </div>
    </article>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
