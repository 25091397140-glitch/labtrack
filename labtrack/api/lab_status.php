<?php
// GET  : status lab saat ini (semua pengguna yang login)  -> JSON
// POST : ubah status lab (khusus admin, wajib token CSRF) -> JSON, atau redirect bila tanpa JavaScript
require_once __DIR__ . '/../app/bootstrap.php';

function lab_json(int $kode, array $data): void
{
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$user = Auth::user();
if (!$user) {
    lab_json(401, ['ok' => false, 'pesan' => 'Silakan login terlebih dahulu.']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lewatJs = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

    if ($user->getRole() !== 'admin') {
        lab_json(403, ['ok' => false, 'pesan' => 'Hanya admin yang boleh mengubah status lab.']);
    }

    $kirim = $_POST['csrf_token'] ?? '';
    if (!is_string($kirim) || !hash_equals(Csrf::token(), $kirim)) {
        lab_json(419, ['ok' => false, 'pesan' => 'Token keamanan tidak valid. Muat ulang halaman.']);
    }

    $buka = ($_POST['status'] ?? '') === 'buka';

    try {
        LabStatus::set($buka, $user->getId());
    } catch (Throwable $e) {
        lab_json(500, ['ok' => false, 'pesan' => 'Status lab gagal disimpan.']);
    }

    if (!$lewatJs) {
        Session::flash('success', $buka ? 'Lab ditandai sudah buka.' : 'Lab ditandai masih tutup.');
        $asal = $_SERVER['HTTP_REFERER'] ?? '';
        header('Location: ' . (strpos($asal, BASE_URL) === 0 ? $asal : url('admin/dashboard.php')));
        exit;
    }
}

lab_json(200, ['ok' => true] + LabStatus::get());
