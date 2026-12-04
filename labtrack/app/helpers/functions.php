<?php

// Escape output supaya aman dari XSS
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Pindah halaman lalu hentikan script
function redirect(string $path): void
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

// Membuat URL lengkap
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

// Barcode dekoratif dari kode unit (SVG). Pola selalu sama untuk kode yang sama.
function barcode_svg(string $code): string
{
    $s = $code . '|';
    $len = strlen($s);
    $x = 4;
    $bars = '<rect x="0" y="0" width="3" height="40"/>';
    for ($i = 0; $i < 46; $i++) {
        $c = ord($s[$i % $len]);
        $w = 1 + (($c * ($i + 3) + $i) % 3);
        $g = 1 + (($c + $i) % 2);
        if ($i % 2 === 0) {
            $bars .= '<rect x="' . $x . '" y="0" width="' . $w . '" height="40"/>';
        }
        $x += $w + ($i % 2 ? $g : 1);
    }
    $bars .= '<rect x="' . $x . '" y="0" width="3" height="40"/>';
    return '<svg class="bc" viewBox="0 0 ' . ($x + 4) . ' 40" preserveAspectRatio="none" fill="currentColor" aria-hidden="true">' . $bars . '</svg>';
}

// Tanggal Indonesia, contoh: 1 Desember 2026
function tanggal_id(?string $date = null): string
{
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = $date ? strtotime($date) : time();
    return (int)date('j', $t) . ' ' . $bulan[(int)date('n', $t)] . ' ' . date('Y', $t);
}


// Alamat file CSS/JS dengan versi otomatis. Setiap file diubah, versinya ikut berubah,
// jadi browser tidak memakai salinan lama dari cache.
function asset(string $path): string
{
    $file = __DIR__ . '/../../' . ltrim($path, '/');
    $versi = is_file($file) ? filemtime($file) : time();
    return url($path) . '?v=' . $versi;
}
