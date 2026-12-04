<aside class="auth-aside">
    <div class="brand">
        <span class="logo"><?= barcode_svg(APP_NAME) ?></span>
        <span>
            <b><?= e(APP_NAME) ?></b>
            <small>Inventaris laboratorium</small>
        </span>
    </div>

    <h2 class="auth-headline">Pinjam alat lab, pantau statusnya.</h2>
    <p class="auth-lead">Ajukan peminjaman, tunggu persetujuan admin, lalu kembalikan sebelum tanggal rencana kembali.</p>

    <div class="asset-tag">
        <div class="asset-code">PC001</div>
        <div class="asset-meta">Komputer Desktop, Lab Komputer 1</div>
        <span class="tag-ok">Tersedia</span>
        <div class="asset-bars"><?= barcode_svg('PC001') ?></div>
    </div>

    <p class="auth-note">Setiap unit punya kode sendiri, jadi riwayat peminjamannya bisa dilacak.</p>
</aside>
