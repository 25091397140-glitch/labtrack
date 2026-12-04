<?php
// Rekap riwayat peminjaman milik peminjam yang login, mengikuti filter status di halaman riwayat.
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireRole('peminjam');
$repo = new PeminjamanRepository();
date_default_timezone_set('Asia/Jakarta');

$fStatus = $_GET['status'] ?? '';
if (!in_array($fStatus, PeminjamanRepository::STATUS, true)) {
    $fStatus = '';
}
$daftar = $repo->byUser($user->getId(), $fStatus);

$kelas = ['menunggu' => 'warn', 'disetujui' => 'ink', 'berlangsung' => 'teal', 'selesai' => 'ok', 'ditolak' => 'bad'];

// Ringkasan angka
$totalUnit = 0;
$perStatus = [];
$awal = $akhir = null;
foreach ($daftar as $p) {
    $totalUnit += (int)$p['jumlah_unit'];
    $perStatus[$p['status']] = ($perStatus[$p['status']] ?? 0) + 1;
    $awal  = $awal === null  || $p['tanggal_pinjam'] < $awal  ? $p['tanggal_pinjam'] : $awal;
    $akhir = $akhir === null || $p['tanggal_pinjam'] > $akhir ? $p['tanggal_pinjam'] : $akhir;
}

// "Komputer Desktop: PC001, PC002"
function ringkasUnit(PeminjamanRepository $repo, int $id): string
{
    $grup = [];
    foreach ($repo->details($id) as $d) {
        $grup[$d['nama_alat']][] = $d['kode_unit'];
    }
    $out = [];
    foreach ($grup as $alat => $kode) {
        $out[] = $alat . ': ' . implode(', ', $kode);
    }
    return implode('; ', $out);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap peminjaman - <?= e(APP_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:wght@500;600;700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= e(asset('assets/css/nota.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="bar noprint">
    <a href="<?= e(url('peminjam/riwayat.php' . ($fStatus !== '' ? '?status=' . urlencode($fStatus) : ''))) ?>">&larr; Kembali</a>
    <span class="hint">Klik Unduh PDF, lalu pada pilihan printer pilih "Simpan sebagai PDF".</span>
    <button type="button" class="btn" data-print>Unduh PDF</button>
</div>

<main class="paper rekap">
    <div class="head">
        <div class="brand">
            <span class="logo"><?= barcode_svg(APP_NAME) ?></span>
            <span><b><?= e(APP_NAME) ?></b><small>Inventaris laboratorium</small></span>
        </div>
        <div class="judul"><h1>Rekap peminjaman</h1><span><?= e($user->getNama()) ?></span></div>
    </div>

    <dl class="meta" style="grid-template-columns:repeat(4,1fr)">
        <div><dt>Peminjam</dt><dd><?= e($user->getNama()) ?></dd></div>
        <div><dt>Username</dt><dd><?= e($user->getUsername()) ?></dd></div>
        <div><dt>Filter status</dt><dd><?= $fStatus === '' ? 'Semua status' : e(ucfirst($fStatus)) ?></dd></div>
        <div><dt>Periode pinjam</dt><dd><?= $awal ? e(tanggal_id($awal)) . ($awal !== $akhir ? ' sampai ' . e(tanggal_id($akhir)) : '') : '-' ?></dd></div>
    </dl>

    <div class="ringkas">
        <div><b><?= count($daftar) ?></b><span>transaksi</span></div>
        <div><b><?= $totalUnit ?></b><span>unit dipinjam</span></div>
        <?php foreach ($perStatus as $s => $n): ?>
            <div><b><?= $n ?></b><span><?= e($s) ?></span></div>
        <?php endforeach; ?>
    </div>

    <div class="cut"></div>

    <table>
        <thead>
            <tr><th class="no">No</th><th>ID</th><th>Diajukan</th><th>Tgl pinjam</th><th>Rencana kembali</th><th>Alat dan kode unit</th><th>Unit</th><th>Status</th></tr>
        </thead>
        <tbody>
        <?php if (!$daftar): ?>
            <tr><td colspan="8" class="muted" style="text-align:center">Belum ada riwayat peminjaman.</td></tr>
        <?php endif; ?>
        <?php foreach ($daftar as $i => $p): ?>
            <tr>
                <td class="no"><?= $i + 1 ?></td>
                <td class="kd">#<?= (int)$p['id_peminjaman'] ?></td>
                <td><?= e(date('d/m/Y H.i', strtotime($p['tanggal_pengajuan']))) ?></td>
                <td><?= e(date('d/m/Y', strtotime($p['tanggal_pinjam']))) ?></td>
                <td><?= e(date('d/m/Y', strtotime($p['tanggal_rencana_kembali']))) ?></td>
                <td><?= e(ringkasUnit($repo, (int)$p['id_peminjaman'])) ?></td>
                <td><?= (int)$p['jumlah_unit'] ?></td>
                <td><span class="chip <?= e($kelas[$p['status']] ?? 'ink') ?>"><?= e($p['status']) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="6">Total</td><td colspan="2"><?= $totalUnit ?> unit</td></tr></tfoot>
    </table>

    <p class="foot">Dicetak <?= e(tanggal_id()) ?>, <?= e(date('H.i')) ?> WIB oleh <?= e($user->getNama()) ?>. Dokumen ini dibuat otomatis oleh <?= e(APP_NAME) ?>.</p>
</main>

<script src="<?= e(asset('assets/js/nota.js')) ?>"></script>
</body>
</html>
