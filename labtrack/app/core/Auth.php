<?php

class Auth
{
    // Coba login. Return true kalau berhasil.
    public static function attempt(string $username, string $password): bool
    {
        $repo = new UserRepository();
        $row  = $repo->findByUsername($username);

        // Pesan gagal sengaja dibuat sama, supaya tidak membocorkan username mana yang ada
        if (!$row || !password_verify($password, $row['password'])) {
            return false;
        }

        Session::regenerate(); // cegah session fixation
        Session::set('user_id', (int)$row['id_user']);
        Session::set('role', $row['role']);
        return true;
    }

    public static function check(): bool
    {
        return Session::has('user_id');
    }

    // Ambil objek user (Admin/Peminjam) yang sedang login, data segar dari database
    public static function user(): ?User
    {
        if (!self::check()) {
            return null;
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT id_user, nama, username, role FROM users WHERE id_user = ?');
        $stmt->execute([Session::get('user_id')]);
        $row = $stmt->fetch();

        if (!$row) {
            self::logout(); // akun sudah dihapus
            return null;
        }

        return User::fromRow($row);
    }

    public static function logout(): void
    {
        Session::destroy();
    }
}