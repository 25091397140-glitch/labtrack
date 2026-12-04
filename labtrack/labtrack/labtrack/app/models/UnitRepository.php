<?php

require_once __DIR__ . '/BaseRepository.php';

class UnitRepository extends BaseRepository
{
    public const KONDISI = ['baik', 'rusak', 'perlu_perbaikan'];
    public const STATUS  = ['tersedia', 'dipinjam', 'tidak_tersedia'];

    protected function table(): string
    {
        return 'unit_alat';
    }

    protected function primaryKey(): string
    {
        return 'id_unit';
    }

    // Daftar unit + info alat. Filter: kata kunci, alat, kondisi, status
    public function all(string $q = '', int $idAlat = 0, string $kondisi = '', string $status = ''): array
    {
        $sql = 'SELECT u.id_unit, u.id_alat, u.kode_unit, u.nomor_seri, u.lokasi_penyimpanan,
                       u.kondisi, u.status_unit, a.nama_alat, a.merek, a.model
                FROM unit_alat u
                JOIN alat a ON a.id_alat = u.id_alat';
        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = '(u.kode_unit LIKE ? OR u.nomor_seri LIKE ? OR u.lokasi_penyimpanan LIKE ? OR a.nama_alat LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($idAlat > 0) {
            $where[] = 'u.id_alat = ?';
            $params[] = $idAlat;
        }
        if (in_array($kondisi, self::KONDISI, true)) {
            $where[] = 'u.kondisi = ?';
            $params[] = $kondisi;
        }
        if (in_array($status, self::STATUS, true)) {
            $where[] = 'u.status_unit = ?';
            $params[] = $status;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY u.kode_unit';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Cek kode unit sudah dipakai. $exceptId dipakai saat edit.
    public function kodeExists(string $kode, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM unit_alat WHERE kode_unit = ? AND id_unit <> ? LIMIT 1');
        $stmt->execute([$kode, $exceptId]);
        return (bool)$stmt->fetchColumn();
    }

    // Cek nomor seri sudah dipakai (hanya kalau diisi)
    public function serialExists(string $serial, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM unit_alat WHERE nomor_seri = ? AND id_unit <> ? LIMIT 1');
        $stmt->execute([$serial, $exceptId]);
        return (bool)$stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO unit_alat (id_alat, kode_unit, nomor_seri, lokasi_penyimpanan, kondisi, status_unit)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['id_alat'],
            $data['kode_unit'],
            $data['nomor_seri'] !== '' ? $data['nomor_seri'] : null,   // kosong => NULL
            $data['lokasi_penyimpanan'],
            $data['kondisi'],
            $data['status_unit'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE unit_alat
             SET id_alat = ?, kode_unit = ?, nomor_seri = ?, lokasi_penyimpanan = ?, kondisi = ?, status_unit = ?
             WHERE id_unit = ?'
        );
        return $stmt->execute([
            $data['id_alat'],
            $data['kode_unit'],
            $data['nomor_seri'] !== '' ? $data['nomor_seri'] : null,
            $data['lokasi_penyimpanan'],
            $data['kondisi'],
            $data['status_unit'],
            $id,
        ]);
    }

    // Apakah unit pernah dipakai di transaksi peminjaman (riwayat)
    public function pernahDipinjam(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM detail_peminjaman WHERE id_unit = ? LIMIT 1');
        $stmt->execute([$id]);
        return (bool)$stmt->fetchColumn();
    }
}