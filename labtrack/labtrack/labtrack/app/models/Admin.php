<?php

require_once __DIR__ . '/User.php';

// Inheritance: Admin mewarisi semua milik User
class Admin extends User
{
    public function getRole(): string
    {
        return 'admin';
    }

    public function getDashboardUrl(): string
    {
        return url('admin/dashboard.php');
    }

    public function getMenu(): array
    {
        return [
            'Dashboard'    => url('admin/dashboard.php'),
            'Kategori'     => url('admin/kategori.php'),
            'Alat'         => url('admin/alat.php'),
            'Unit Alat'    => url('admin/unit.php'),
            'Pengajuan'    => url('admin/peminjaman.php'),
            'Pengembalian' => url('admin/pengembalian.php'),
            'Riwayat Kembali' => url('admin/riwayat_pengembalian.php'),
        ];
    }
}