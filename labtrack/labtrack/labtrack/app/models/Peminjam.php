<?php

require_once __DIR__ . '/User.php';

class Peminjam extends User
{
    public function getRole(): string
    {
        return 'peminjam';
    }

    public function getDashboardUrl(): string
    {
        return url('peminjam/dashboard.php');
    }

    public function getMenu(): array
    {
        return [
            'Dashboard'      => url('peminjam/dashboard.php'),
            'Daftar Alat'    => url('peminjam/alat.php'),
            'Ajukan Pinjam'  => url('peminjam/ajukan.php'),
            'Riwayat'        => url('peminjam/riwayat.php'),
        ];
    }
}