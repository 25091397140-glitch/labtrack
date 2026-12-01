<?php

// Zona waktu supaya semua jam konsisten (WIB)
date_default_timezone_set('Asia/Jakarta');

// Pengaturan koneksi database (XAMPP default)
define('DB_HOST', 'localhost');
define('DB_NAME', 'labtrack');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Pengaturan aplikasi
define('APP_NAME', 'LABTRACK');
define('BASE_URL', 'http://localhost/labtrack');