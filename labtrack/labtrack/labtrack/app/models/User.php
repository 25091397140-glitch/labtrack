<?php

require_once __DIR__ . '/../interfaces/Authenticatable.php';

// Abstract class: tidak boleh dibuat langsung (new User() akan error)
abstract class User implements Authenticatable
{
    // Encapsulation: properti private, diakses lewat getter
    private int $idUser;
    private string $nama;
    private string $username;

    public function __construct(int $idUser, string $nama, string $username)
    {
        $this->idUser   = $idUser;
        $this->nama     = $nama;
        $this->username = $username;
    }

    // Getter (method yang boleh dipakai dari luar)
    public function getId(): int
    {
        return $this->idUser;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    // Abstract method: tidak ada isinya di sini, WAJIB diisi oleh class turunan
    abstract public function getRole(): string;
    abstract public function getDashboardUrl(): string;
    abstract public function getMenu(): array;

    // Factory: membuat objek Admin atau Peminjam sesuai role dari database
    public static function fromRow(array $row): User
    {
        switch ($row['role']) {
            case 'admin':
                return new Admin((int)$row['id_user'], $row['nama'], $row['username']);
            case 'peminjam':
                return new Peminjam((int)$row['id_user'], $row['nama'], $row['username']);
            default:
                throw new InvalidArgumentException('Role tidak dikenali.');
        }
    }
}