<?php
// Nota satu peminjaman. Peminjam hanya bisa melihat nota miliknya sendiri, admin bisa melihat semuanya.
require_once __DIR__ . '/../app/bootstrap.php';

$user = Guard::requireLogin();
$repo = new PeminjamanRepository();
$kembaliRepo = new PengembalianRepository();
date_default_timezone_set('Asia/Jakarta');

$id = (int)($_GET['id'] ?? 0);
$admin = $user->getRole() === 'admin';

if ($admin) {
    $pinjam = $repo->find($id);
} else {
    $pinjam = $repo->findForUser($id, $user->getId());
    if ($pinjam) {
        $pinjam['nama_peminjam'] = $user->getNama();
        $pinjam['username']      = $user->getUsername();
    }
}

if (!$pinjam) {
    http_response_code(404);
    exit('<h1>404</h1><p>Nota tidak ditemukan.</p><p><a href="' . e(url('peminjam/riwayat.php')) . '">Kembali</a></p>');
}

$units  = $kembaliRepo->unitStatus($id);
$status = $pinjam['status'];
$kelas  = ['menunggu' => 'warn', 'disetujui' => 'ink', 'berlangsung' => 'teal', 'selesai' => 'ok', 'ditolak' => 'bad'][$status] ?? 'ink';
$noNota = sprintf('NP-%05d', (int)$pinjam['id_peminjaman']);
$balik  = $admin ? url('admin/peminjaman_detail.php?id=' . $id) : url('peminjam/riwayat_detail.php?id=' . $id);
$jam    = static fn(string $dt): string => date('H.i', strtotime($dt)) . ' WIB';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nota <?= e($noNota) ?> - <?= e(APP_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:wght@500;600;700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="<?= e(asset('assets/css/nota.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="bar noprint">
    <a href="<?= e($balik) ?>">&larr; Kembali</a>
    <span class="hint">Klik Unduh PDF, lalu pada pilihan printer pilih "Simpan sebagai PDF".</span>
    <button type="button" class="btn" data-print>Unduh PDF</button>
</div>

<main class="paper nota">
    <div class="head">
        <div class="brand">
            <span class="logo"><?= barcode_svg(APP_NAME) ?></span>
            <span><b><?= e(APP_NAME) ?></b><small>Inventaris laboratorium</small></span>
        </div>
        <div class="judul"><h1>Nota peminjaman</h1><span><?= e($noNota) ?></span></div>
    </div>

    <div class="kode"><?= barcode_svg($noNota) ?></div>
    <div class="baris">
        <div class="kode-teks"><?= e($noNota) ?></div>
        <span class="stamp <?= e($kelas) ?>"><?= e($status) ?></span>
    </div>

    <dl class="meta">
        <div><dt>Peminjam</dt><dd><?= e($pinjam['nama_peminjam']) ?></dd></div>
        <div><dt>Username</dt><dd><?= e($pinjam['username']) ?></dd></div>
        <div><dt>Diajukan</dt><dd><?= e(tanggal_id($pinjam['tanggal_pengajuan'])) ?>, <?= e($jam($pinjam['tanggal_pengajuan'])) ?></dd></div>
        <div><dt>Diproses oleh</dt><dd><?= e($pinjam['nama_admin'] ?? '-') ?></dd></div>
        <div><dt>Tanggal pinjam</dt><dd><?= e(tanggal_id($pinjam['tanggal_pinjam'])) ?></dd></div>
        <div><dt>Rencana kembali</dt><dd><?= e(tanggal_id($pinjam['tanggal_rencana_kembali'])) ?></dd></div>
    </dl>

    <div class="cut"></div>

    <table>
        <thead><tr><th class="no">No</th><th>Kode unit</th><th>Alat</th><th>Lokasi</th><th>Pengembalian</th></tr></thead>
        <tbody>
        <?php foreach ($units as $i => $u): ?>
            <tr>
                <td class="no"><?= $i + 1 ?></td>
                <td class="kd"><?= e($u['kode_unit']) ?></td>
                <td><?= e($u['nama_alat']) ?></td>
                <td><?= e($u['lokasi_penyimpanan']) ?></td>
                <td>
                    <?php if ($u['id_detail_pengembalian'] !== null): ?>
                        <span class="chip ok">Sudah kembali</span><br>
                        <small class="muted"><?= e(tanggal_id($u['tanggal_pengembalian'])) ?>, <?= e(str_replace('_', ' ', $u['kondisi_saat_kembali'])) ?></small>
                    <?php else: ?>
                        <span class="chip warn">Belum kembali</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="5">Total unit: <?= count($units) ?></td></tr></tfoot>
    </table>

    <?php if (!empty($pinjam['catatan'])): ?>
        <p class="catatan"><strong>Catatan:</strong> <?= e($pinjam['catatan']) ?></p>
    <?php endif; ?>

    <div class="ttd">
        <div><p><?= e($pinjam['nama_peminjam']) ?></p><small>Peminjam</small></div>
        <div><p><?= e($pinjam['nama_admin'] ?? '................') ?></p><small>Petugas lab</small></div>
    </div>

    <p class="foot">Dicetak <?= e(tanggal_id()) ?>, <?= e(date('H.i')) ?> WIB. Simpan nota ini sebagai bukti peminjaman.</p>
</main>

<script src="<?= e(asset('assets/js/nota.js')) ?>"></script>
</body>
</html>
