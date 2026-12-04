<?php

class PengembalianRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Unit dalam satu peminjaman + info apakah sudah dikembalikan
    public function unitStatus(int $idPeminjaman): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.id_detail, un.id_unit, un.kode_unit, un.nomor_seri, un.lokasi_penyimpanan,
                    a.nama_alat, dp.id_detail_pengembalian, dp.kondisi_saat_kembali, dp.catatan AS catatan_kembali,
                    pg.tanggal_pengembalian
             FROM detail_peminjaman d
             JOIN unit_alat un ON un.id_unit = d.id_unit
             JOIN alat a ON a.id_alat = un.id_alat
             LEFT JOIN detail_pengembalian dp ON dp.id_detail = d.id_detail
             LEFT JOIN pengembalian pg ON pg.id_pengembalian = dp.id_pengembalian
             WHERE d.id_peminjaman = ?
             ORDER BY un.kode_unit'
        );
        $stmt->execute([$idPeminjaman]);
        return $stmt->fetchAll();
    }

    // Daftar pengembalian untuk satu peminjaman (riwayat)
    public function riwayat(int $idPeminjaman): array
    {
        $stmt = $this->db->prepare(
            'SELECT pg.id_pengembalian, pg.tanggal_pengembalian, pg.catatan, ad.nama AS nama_admin
             FROM pengembalian pg
             JOIN users ad ON ad.id_user = pg.id_admin
             WHERE pg.id_peminjaman = ?
             ORDER BY pg.tanggal_pengembalian DESC, pg.id_pengembalian DESC'
        );
        $stmt->execute([$idPeminjaman]);
        return $stmt->fetchAll();
    }

    /**
     * Proses pengembalian dalam satu transaksi.
     * $items = [ id_detail => ['kondisi' => 'baik|rusak|perlu_perbaikan', 'catatan' => '...'], ... ]
     */
    public function proses(int $idPeminjaman, int $idAdmin, ?string $catatan, array $items): int
    {
        if (!$items) {
            throw new RuntimeException('Pilih minimal satu unit yang dikembalikan.');
        }

        $this->db->beginTransaction();

        try {
            // Kunci peminjaman, pastikan statusnya boleh diproses
            $p = $this->db->prepare('SELECT status FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE');
            $p->execute([$idPeminjaman]);
            $status = $p->fetchColumn();

            if (!in_array($status, ['disetujui', 'berlangsung'], true)) {
                throw new RuntimeException('Peminjaman ini tidak dalam status yang bisa dikembalikan.');
            }

            // Ambil detail yang belum dikembalikan (dikunci)
            $d = $this->db->prepare(
                'SELECT d.id_detail, d.id_unit
                 FROM detail_peminjaman d
                 LEFT JOIN detail_pengembalian dp ON dp.id_detail = d.id_detail
                 WHERE d.id_peminjaman = ? AND dp.id_detail IS NULL
                 FOR UPDATE'
            );
            $d->execute([$idPeminjaman]);
            $belum = [];
            foreach ($d->fetchAll() as $row) {
                $belum[(int)$row['id_detail']] = (int)$row['id_unit'];
            }

            // Semua id_detail yang dikirim harus termasuk yang belum dikembalikan
            foreach (array_keys($items) as $idDetail) {
                if (!isset($belum[$idDetail])) {
                    throw new RuntimeException('Ada unit yang tidak valid atau sudah dikembalikan.');
                }
            }

            $insPg = $this->db->prepare(
                'INSERT INTO pengembalian (id_peminjaman, id_admin, catatan) VALUES (?, ?, ?)'
            );
            $insPg->execute([$idPeminjaman, $idAdmin, $catatan]);
            $idPengembalian = (int)$this->db->lastInsertId();

            $insDet = $this->db->prepare(
                'INSERT INTO detail_pengembalian (id_pengembalian, id_detail, kondisi_saat_kembali, catatan)
                 VALUES (?, ?, ?, ?)'
            );
            $upUnit = $this->db->prepare(
                'UPDATE unit_alat SET kondisi = ?, status_unit = ? WHERE id_unit = ?'
            );

            foreach ($items as $idDetail => $item) {
                $kondisi = $item['kondisi'];
                $insDet->execute([$idPengembalian, $idDetail, $kondisi, $item['catatan']]);

                $statusUnit = $kondisi === 'baik' ? 'tersedia' : 'tidak_tersedia';
                $upUnit->execute([$kondisi, $statusUnit, $belum[$idDetail]]);
            }

            // Status peminjaman: selesai kalau semua unit sudah kembali, selain itu berlangsung
            $sisa = count($belum) - count($items);
            $statusBaru = $sisa === 0 ? 'selesai' : 'berlangsung';
            $upP = $this->db->prepare('UPDATE peminjaman SET status = ? WHERE id_peminjaman = ?');
            $upP->execute([$statusBaru, $idPeminjaman]);

            $this->db->commit();
            return $idPengembalian;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }


    // Semua pengembalian (untuk halaman riwayat admin), bisa dicari dengan nama/username/kode unit
    public function semua(string $q = ''): array
    {
        $sql = "SELECT pg.id_pengembalian, pg.id_peminjaman, pg.tanggal_pengembalian, pg.catatan,
                       ad.nama AS nama_admin, pm.nama AS nama_peminjam,
                       GROUP_CONCAT(CONCAT(un.kode_unit, ' (', REPLACE(dp.kondisi_saat_kembali, '_', ' '), ')')
                                    ORDER BY un.kode_unit SEPARATOR ', ') AS unit_kembali
                FROM pengembalian pg
                JOIN users ad ON ad.id_user = pg.id_admin
                JOIN peminjaman p ON p.id_peminjaman = pg.id_peminjaman
                JOIN users pm ON pm.id_user = p.id_user
                JOIN detail_pengembalian dp ON dp.id_pengembalian = pg.id_pengembalian
                JOIN detail_peminjaman d ON d.id_detail = dp.id_detail
                JOIN unit_alat un ON un.id_unit = d.id_unit";
        $params = [];

        if ($q !== '') {
            $sql .= ' WHERE (pm.nama LIKE ? OR pm.username LIKE ? OR un.kode_unit LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }

        $sql .= ' GROUP BY pg.id_pengembalian, pg.id_peminjaman, pg.tanggal_pengembalian, pg.catatan, ad.nama, pm.nama
                  ORDER BY pg.tanggal_pengembalian DESC, pg.id_pengembalian DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    }