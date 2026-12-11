<?php
// Konfigurasi Koneksi Database MySQL (PDO + Prepared Statements)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'simhs_db');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('<h3>Koneksi Database Gagal</h3><p>Pastikan MySQL di XAMPP aktif dan database <code>simhs_db</code> sudah diimpor dari <code>database/simhs_db.sql</code>.</p>');
}
