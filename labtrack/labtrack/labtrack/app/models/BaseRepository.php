<?php

require_once __DIR__ . '/../interfaces/CrudInterface.php';

// Abstract: tidak dibuat langsung, hanya diwarisi.
// Menyimpan koneksi dan logika yang sama untuk semua repository.
abstract class BaseRepository implements CrudInterface
{
    // protected: bisa dipakai class turunan, tidak bisa dari luar
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Abstract method: tiap turunan wajib menyebutkan tabel dan kolom primary key-nya
    abstract protected function table(): string;
    abstract protected function primaryKey(): string;

    public function find(int $id): ?array
    {
        $sql = 'SELECT * FROM ' . $this->table() . ' WHERE ' . $this->primaryKey() . ' = ? LIMIT 1';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM ' . $this->table() . ' WHERE ' . $this->primaryKey() . ' = ?';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id]);
    }
}