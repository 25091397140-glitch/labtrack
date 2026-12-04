<?php

require_once __DIR__ . '/BaseRepository.php';

class KategoriRepository extends BaseRepository
{
    protected function table(): string
    {
        return 'kategori';
    }

    protected function primaryKey(): string
    {
        return 'id_kategori';
    }

    // Daftar kategori + jumlah alat di tiap kategori. $q = kata kunci pencarian (opsional)
    public function all(string $q = ''): array
    {
        $sql = 'SELECT k.id_kategori, k.nama_kategori, k.deskripsi, COUNT(a.id_alat) AS jumlah_alat
                FROM kategori k
                LEFT JOIN alat a ON a.id_kategori = k.id_kategori';
        $params = [];

        if ($q !== '') {
            $sql .= ' WHERE k.nama_kategori LIKE ?';
            $params[] = '%' . $q . '%';
        }

        $sql .= ' GROUP BY k.id_kategori, k.nama_kategori, k.deskripsi ORDER BY k.nama_kategori';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Cek nama kategori sudah ada (UNIQUE di database). $exceptId dipakai saat edit.
    public function namaExists(string $nama, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM kategori WHERE nama_kategori = ? AND id_kategori <> ? LIMIT 1');
        $stmt->execute([$nama, $exceptId]);
        return (bool)$stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare('INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)');
        $stmt->execute([$data['nama_kategori'], $data['deskripsi'] !== '' ? $data['deskripsi'] : null]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare('UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?');
        return $stmt->execute([$data['nama_kategori'], $data['deskripsi'] !== '' ? $data['deskripsi'] : null, $id]);
    }

    // Berapa alat yang memakai kategori ini
    public function countAlat(int $id): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM alat WHERE id_kategori = ?');
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }
}