<?php

class Database
{
    // Properti private: tidak bisa diakses/diubah dari luar class (Encapsulation)
    private static ?Database $instance = null;
    private PDO $connection;

    // Constructor private: objek tidak bisa dibuat dengan "new Database()" dari luar
    private function __construct()
    {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // error jadi exception
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // hasil berupa array asosiatif
            PDO::ATTR_EMULATE_PREPARES   => false,                    // prepared statement asli (anti SQL injection)
        ];

        try {
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Detail error hanya masuk log, tidak ditampilkan ke pengguna
            error_log('Koneksi database gagal: ' . $e->getMessage());
            die('Koneksi database gagal.');
        }
    }

    // Satu-satunya pintu untuk mendapatkan objek Database (pola Singleton)
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    // Method publik untuk mengambil koneksi PDO
    public function getConnection(): PDO
    {
        return $this->connection;
    }

    // Mencegah objek di-clone (supaya tetap satu koneksi)
    private function __clone() {}
}