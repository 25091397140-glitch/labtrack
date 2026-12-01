<?php

class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    // Ambil satu baris user berdasarkan username (untuk login)
    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_user, nama, username, password, role FROM users WHERE username = ? LIMIT 1'
        );
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function usernameExists(string $username): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        return (bool)$stmt->fetchColumn();
    }

    // Registrasi publik: role SELALU 'peminjam' (di-hardcode, tidak dari input)
    public function createPeminjam(string $nama, string $username, string $passwordHash): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, 'peminjam')"
        );
        $stmt->execute([$nama, $username, $passwordHash]);
        return (int)$this->db->lastInsertId();
    }
}