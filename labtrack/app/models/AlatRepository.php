<?php

require_once __DIR__ . '/BaseRepository.php';

class AlatRepository extends BaseRepository
{
    protected function table(): string
    {
        return 'alat';
    }

    protected function primaryKey(): string
    {
        return 'id_alat';
    }

    // Daftar alat + nama kategori + jumlah unit. Filter: kata kunci ($q) dan kategori ($idKategori)
    public function all(string $q = '', int $idKategori = 0): array
    {
        $sql = 'SELECT a.id_alat, a.id_kategori, a.nama_alat, a.merek, a.model, a.deskripsi,
                       k.nama_kategori, COUNT(u.id_unit) AS jumlah_unit
                FROM alat a
                JOIN kategori k ON k.id_kategori = a.id_kategori
                LEFT JOIN unit_alat u ON u.id_alat = a.id_alat';
        $where = [];
        $params = [];

        if ($q !== '') {
            $where[] = '(a.nama_alat LIKE ? OR a.merek LIKE ? OR a.model LIKE ?)';
            $like = '%' . $q . '%';
            array_push($params, $like, $like, $like);
        }
        if ($idKategori > 0) {
            $where[] = 'a.id_kategori = ?';
            $params[] = $idKategori;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' GROUP BY a.id_alat, a.id_kategori, a.nama_alat, a.merek, a.model, a.deskripsi, k.nama_kategori
                  ORDER BY a.nama_alat';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO alat (id_kategori, nama_alat, merek, model, deskripsi) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['id_kategori'],
            $data['nama_alat'],
            $data['merek'] !== '' ? $data['merek'] : null,
            $data['model'] !== '' ? $data['model'] : null,
            $data['deskripsi'] !== '' ? $data['deskripsi'] : null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE alat SET id_kategori = ?, nama_alat = ?, merek = ?, model = ?, deskripsi = ? WHERE id_alat = ?'
        );
        return $stmt->execute([
            $data['id_kategori'],
            $data['nama_alat'],
            $data['merek'] !== '' ? $data['merek'] : null,
            $data['model'] !== '' ? $data['model'] : null,
            $data['deskripsi'] !== '' ? $data['deskripsi'] : null,
            $id,
        ]);
    }

    // Berapa unit yang dimiliki alat ini
    public function countUnit(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM unit_alat WHERE id_alat = ?');
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }
}