<?php

class PeminjamanRepository
{
    public const STATUS = ['menunggu', 'disetujui', 'ditolak', 'berlangsung', 'selesai'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Membuat pengajuan + detail unit dalam SATU transaksi.
    public function createPengajuan(
        int $idUser,
        string $tanggalPinjam,
        string $tanggalKembali,
        ?string $catatan,
        array $idUnits
    ): int {
        $this->db->beginTransaction();

        try {
            $in = implode(',', array_fill(0, count($idUnits), '?'));
            $cek = $this->db->prepare(
                "SELECT id_unit FROM unit_alat
                 WHERE id_unit IN ($in) AND status_unit = 'tersedia' AND kondisi = 'baik'
                 FOR UPDATE"
            );
            $cek->execute($idUnits);

            if (count($cek->fetchAll()) !== count($idUnits)) {
                throw new RuntimeException('Ada unit yang sudah tidak tersedia. Silakan pilih ulang.');
            }

            $ins = $this->db->prepare(
                "INSERT INTO peminjaman (id_user, tanggal_pinjam, tanggal_rencana_kembali, status, catatan)
                 VALUES (?, ?, ?, 'menunggu', ?)"
            );
            $ins->execute([$idUser, $tanggalPinjam, $tanggalKembali, $catatan]);
            $idPeminjaman = (int)$this->db->lastInsertId();

            $det = $this->db->prepare('INSERT INTO detail_peminjaman (id_peminjaman, id_unit) VALUES (?, ?)');
            foreach ($idUnits as $idUnit) {
                $det->execute([$idPeminjaman, $idUnit]);
            }

            $this->db->commit();
            return $idPeminjaman;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // Daftar peminjaman + nama peminjam + jumlah unit. Filter status dan kata kunci.
    public function all(string $status = '', string $q = ''): array
    {
        $sql = 'SELECT p.id_peminjaman, p.tanggal_pengajuan, p.tanggal_pinjam, p.tanggal_rencana_kembali,
                       p.status, p.catatan, u.nama AS nama_peminjam, u.username,
                       (SELECT COUNT(*) FROM detail_peminjaman d WHERE d.id_peminjaman = p.id_peminjaman) AS jumlah_unit
                FROM peminjaman p
                JOIN users u ON u.id_user = p.id_user';
        $where = [];
        $params = [];

        if (in_array($status, self::STATUS, true)) {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(u.nama LIKE ? OR u.username LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like);
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY p.tanggal_pengajuan DESC, p.id_peminjaman DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Satu peminjaman + nama peminjam + nama admin pemroses
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, u.nama AS nama_peminjam, u.username, ad.nama AS nama_admin
             FROM peminjaman p
             JOIN users u ON u.id_user = p.id_user
             LEFT JOIN users ad ON ad.id_user = p.id_admin
             WHERE p.id_peminjaman = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Unit-unit dalam satu peminjaman
    public function details(int $id): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.id_detail, un.id_unit, un.kode_unit, un.nomor_seri, un.lokasi_penyimpanan,
                    un.kondisi, un.status_unit, a.nama_alat, a.merek, a.model
             FROM detail_peminjaman d
             JOIN unit_alat un ON un.id_unit = d.id_unit
             JOIN alat a ON a.id_alat = un.id_alat
             WHERE d.id_peminjaman = ?
             ORDER BY un.kode_unit'
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    // SETUJUI: kunci unit, cek ketersediaan, ubah status unit dan peminjaman (satu transaksi)
    public function setujui(int $idPeminjaman, int $idAdmin): void
    {
        $this->db->beginTransaction();

        try {
            // Kunci baris peminjaman supaya tidak diproses dua kali bersamaan
            $p = $this->db->prepare('SELECT status FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE');
            $p->execute([$idPeminjaman]);
            $status = $p->fetchColumn();

            if ($status !== 'menunggu') {
                throw new RuntimeException('Pengajuan ini sudah diproses atau tidak ditemukan.');
            }

            $d = $this->db->prepare('SELECT id_unit FROM detail_peminjaman WHERE id_peminjaman = ?');
            $d->execute([$idPeminjaman]);
            $idUnits = array_map('intval', $d->fetchAll(PDO::FETCH_COLUMN));

            if (!$idUnits) {
                throw new RuntimeException('Pengajuan tidak memiliki unit.');
            }

            // Kunci unit lalu pastikan semuanya masih tersedia dan baik
            $in = implode(',', array_fill(0, count($idUnits), '?'));
            $cek = $this->db->prepare(
                "SELECT id_unit FROM unit_alat
                 WHERE id_unit IN ($in) AND status_unit = 'tersedia' AND kondisi = 'baik'
                 FOR UPDATE"
            );
            $cek->execute($idUnits);

            if (count($cek->fetchAll()) !== count($idUnits)) {
                throw new RuntimeException('Ada unit yang sudah tidak tersedia (mungkin dipinjam transaksi lain atau kondisinya berubah). Pengajuan tidak bisa disetujui.');
            }

            $upUnit = $this->db->prepare("UPDATE unit_alat SET status_unit = 'dipinjam' WHERE id_unit IN ($in)");
            $upUnit->execute($idUnits);

            $upPinjam = $this->db->prepare(
                "UPDATE peminjaman SET status = 'disetujui', id_admin = ? WHERE id_peminjaman = ?"
            );
            $upPinjam->execute([$idAdmin, $idPeminjaman]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // TOLAK: hanya ubah status peminjaman, unit tidak disentuh
    public function tolak(int $idPeminjaman, int $idAdmin, ?string $alasan): void
    {
        $this->db->beginTransaction();

        try {
            $p = $this->db->prepare('SELECT status, catatan FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE');
            $p->execute([$idPeminjaman]);
            $row = $p->fetch();

            if (!$row || $row['status'] !== 'menunggu') {
                throw new RuntimeException('Pengajuan ini sudah diproses atau tidak ditemukan.');
            }

            // Alasan penolakan ditambahkan ke catatan yang sudah ada
            $catatan = $row['catatan'];
            if ($alasan !== null && $alasan !== '') {
                $tambah = 'Ditolak: ' . $alasan;
                $catatan = $catatan ? $catatan . ' | ' . $tambah : $tambah;
            }

            $up = $this->db->prepare(
                "UPDATE peminjaman SET status = 'ditolak', id_admin = ?, catatan = ? WHERE id_peminjaman = ?"
            );
            $up->execute([$idAdmin, $catatan, $idPeminjaman]);

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // Riwayat milik SATU peminjam saja
    public function byUser(int $idUser, string $status = ''): array
    {
        $sql = 'SELECT p.id_peminjaman, p.tanggal_pengajuan, p.tanggal_pinjam, p.tanggal_rencana_kembali,
                       p.status, p.catatan,
                       (SELECT COUNT(*) FROM detail_peminjaman d WHERE d.id_peminjaman = p.id_peminjaman) AS jumlah_unit
                FROM peminjaman p
                WHERE p.id_user = ?';
        $params = [$idUser];

        if (in_array($status, self::STATUS, true)) {
            $sql .= ' AND p.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY p.tanggal_pengajuan DESC, p.id_peminjaman DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Satu peminjaman, HANYA kalau milik user ini (cegah akses data orang lain)
    public function findForUser(int $id, int $idUser): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, ad.nama AS nama_admin
             FROM peminjaman p
             LEFT JOIN users ad ON ad.id_user = p.id_admin
             WHERE p.id_peminjaman = ? AND p.id_user = ?'
        );
        $stmt->execute([$id, $idUser]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    // Peminjaman yang melewati tanggal rencana kembali dan belum selesai
    public function terlambat(): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.id_peminjaman, p.tanggal_rencana_kembali, u.nama AS nama_peminjam
             FROM peminjaman p
             JOIN users u ON u.id_user = p.id_user
             WHERE p.status IN ('disetujui','berlangsung') AND p.tanggal_rencana_kembali < ?
             ORDER BY p.tanggal_rencana_kembali"
        );
        $stmt->execute([date('Y-m-d')]);
        return $stmt->fetchAll();
    }

    // Peminjaman aktif milik satu peminjam
    public function aktifByUser(int $idUser): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.id_peminjaman, p.tanggal_pinjam, p.tanggal_rencana_kembali, p.status,
                    (SELECT COUNT(*) FROM detail_peminjaman d WHERE d.id_peminjaman = p.id_peminjaman) AS jumlah_unit
             FROM peminjaman p
             WHERE p.id_user = ? AND p.status IN ('menunggu','disetujui','berlangsung')
             ORDER BY p.tanggal_rencana_kembali"
        );
        $stmt->execute([$idUser]);
        return $stmt->fetchAll();
    }
    }