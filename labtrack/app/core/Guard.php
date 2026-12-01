<?php

class Guard
{
    // Wajib login. Kalau belum, lempar ke halaman login.
    public static function requireLogin(): User
    {
        $user = Auth::user();

        if (!$user) {
            Session::flash('warning', 'Silakan login terlebih dahulu.');
            redirect('auth/login.php');
        }

        return $user;
    }

    // Wajib login DAN punya role yang sesuai. Kalau tidak, tampilkan 403.
    public static function requireRole(string $role): User
    {
        $user = self::requireLogin();

        if ($user->getRole() !== $role) {
            http_response_code(403);
            exit('<h1>403 - Forbidden</h1><p>Anda tidak memiliki hak akses ke halaman ini.</p>'
                . '<p><a href="' . e($user->getDashboardUrl()) . '">Kembali ke dashboard</a></p>');
        }

        return $user;
    }
}