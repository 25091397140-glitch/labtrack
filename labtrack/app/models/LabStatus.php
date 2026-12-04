<?php

// Status buka/tutup lab yang diatur admin. Disimpan di tabel `pengaturan` (dibuat otomatis kalau belum ada).
class LabStatus
{
    private static ?array $cache = null;

    // Kembalikan ['buka' => bool, 'teks' => 'Lab buka', 'sejak' => 'sejak 14.32 WIB']
    public static function get(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        date_default_timezone_set('Asia/Jakarta');
        $row = null;

        try {
            $db = Database::getInstance()->getConnection();
            try {
                $row = self::baca($db);
            } catch (PDOException $e) {
                self::buatTabel($db);   // tabel belum ada: buat lalu baca lagi
                $row = self::baca($db);
            }
        } catch (Throwable $e) {
            $row = null;                // jangan sampai halaman mati hanya karena status lab
        }

        if ($row) {
            $buka  = $row['nilai'] === 'buka';
            $sejak = self::format($row['diubah_pada']);
        } else {
            $buka  = self::dariJadwal(); // belum pernah diatur admin: ikuti jadwal
            $sejak = 'sesuai jadwal';
        }

        return self::$cache = ['buka' => $buka, 'teks' => $buka ? 'Lab buka' : 'Lab tutup', 'sejak' => $sejak];
    }

    public static function set(bool $buka, int $idUser): void
    {
        date_default_timezone_set('Asia/Jakarta');
        $db = Database::getInstance()->getConnection();

        try {
            self::simpan($db, $buka, $idUser);
        } catch (PDOException $e) {
            self::buatTabel($db);
            self::simpan($db, $buka, $idUser);
        }

        self::$cache = null;
    }

    private static function baca(PDO $db): ?array
    {
        $stmt = $db->query("SELECT nilai, diubah_pada FROM pengaturan WHERE kunci = 'lab_status' LIMIT 1");
        if ($stmt === false) {
            throw new PDOException('Tabel pengaturan belum ada');
        }
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private static function simpan(PDO $db, bool $buka, int $idUser): void
    {
        $sql = "INSERT INTO pengaturan (kunci, nilai, diubah_oleh, diubah_pada) VALUES ('lab_status', ?, ?, ?)
                ON DUPLICATE KEY UPDATE nilai = VALUES(nilai), diubah_oleh = VALUES(diubah_oleh), diubah_pada = VALUES(diubah_pada)";
        $stmt = $db->prepare($sql);
        $stmt->execute([$buka ? 'buka' : 'tutup', $idUser, date('Y-m-d H:i:s')]);
    }

    private static function buatTabel(PDO $db): void
    {
        $db->exec("CREATE TABLE IF NOT EXISTS pengaturan (
            kunci VARCHAR(50) NOT NULL PRIMARY KEY,
            nilai VARCHAR(255) NOT NULL,
            diubah_oleh INT NULL,
            diubah_pada DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    private static function dariJadwal(): bool
    {
        return (int)date('N') <= 5 && (int)date('H') >= 8 && (int)date('H') < 16;
    }

    private static function format(?string $waktu): string
    {
        if (!$waktu) {
            return 'sesuai jadwal';
        }
        $t = strtotime($waktu);
        $jam = date('H.i', $t) . ' WIB';
        return date('Y-m-d', $t) === date('Y-m-d') ? 'sejak ' . $jam : 'sejak ' . tanggal_id($waktu) . ', ' . $jam;
    }
}
