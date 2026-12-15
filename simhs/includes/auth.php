<?php
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

function e($str): string {
    return htmlspecialchars((string)($str ?? ''), ENT_QUOTES, 'UTF-8');
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        set_flash('danger', 'Sesi formulir tidak valid. Silakan coba lagi.');
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(string $base = ''): array {
    $u = current_user();
    if (!$u) {
        set_flash('warning', 'Silakan login terlebih dahulu.');
        header('Location: ' . $base . 'login.php');
        exit;
    }
    return $u;
}

function require_role(string $role, string $base = '../'): array {
    $u = require_login($base);
    if ($u['role'] !== $role) {
        $dest = $u['role'] === 'admin' ? $base . 'admin/dashboard.php' : $base . 'mahasiswa/dashboard.php';
        header('Location: ' . $dest);
        exit;
    }
    return $u;
}

function active_ta(PDO $pdo): array {
    $row = $pdo->query("SELECT * FROM tahun_akademik WHERE status = 'Aktif' LIMIT 1")->fetch();
    if (!$row) {
        $row = $pdo->query("SELECT * FROM tahun_akademik ORDER BY id DESC LIMIT 1")->fetch();
    }
    return $row ?: ['id' => 1, 'tahun' => '2025/2026', 'semester' => 'Ganjil', 'periode_krs' => '1–14 Agu 2025'];
}

function score_to_grade(float $angka): array {
    if ($angka >= 86) return ['A', 4.0];
    if ($angka >= 76) return ['AB', 3.5];
    if ($angka >= 66) return ['B', 3.0];
    if ($angka >= 61) return ['BC', 2.5];
    if ($angka >= 56) return ['C', 2.0];
    if ($angka >= 41) return ['D', 1.0];
    return ['E', 0.0];
}

function calc_gpa(PDO $pdo, int $mhsId, ?int $taId = null): array {
    if ($taId) {
        $stmt = $pdo->prepare("SELECT n.bobot, mk.sks FROM nilai n JOIN mata_kuliah mk ON mk.id = n.mata_kuliah_id WHERE n.mahasiswa_id = ? AND n.tahun_akademik_id = ?");
        $stmt->execute([$mhsId, $taId]);
    } else {
        $stmt = $pdo->prepare("SELECT n.bobot, mk.sks FROM nilai n JOIN mata_kuliah mk ON mk.id = n.mata_kuliah_id WHERE n.mahasiswa_id = ?");
        $stmt->execute([$mhsId]);
    }
    $rows = $stmt->fetchAll();
    $sks = 0; $mutu = 0.0;
    foreach ($rows as $r) {
        $sks += (int)$r['sks'];
        $mutu += ((int)$r['sks']) * ((float)$r['bobot']);
    }
    $ip = $sks > 0 ? number_format($mutu / $sks, 2) : '0.00';
    return ['ip' => $ip, 'sks' => $sks, 'count' => count($rows)];
}

function log_activity(PDO $pdo, string $teks, string $tipe = 'info'): void {
    $stmt = $pdo->prepare("INSERT INTO aktivitas_log (teks, tipe) VALUES (?, ?)");
    $stmt->execute([$teks, $tipe]);
}

function push_notif(PDO $pdo, int $mhsId, string $judul, string $pesan): void {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE mahasiswa_id = ? LIMIT 1");
    $stmt->execute([$mhsId]);
    $uid = $stmt->fetchColumn();
    if ($uid) {
        $ins = $pdo->prepare("INSERT INTO notifikasi (user_id, judul, pesan) VALUES (?, ?, ?)");
        $ins->execute([$uid, $judul, $pesan]);
    }
}

function rupiah($num): string {
    return 'Rp ' . number_format((float)$num, 0, ',', '.');
}

function status_badge_html(string $status): string {
    $map = [
        'Aktif' => 'badge-soft-success', 'Disetujui' => 'badge-soft-success',
        'Lunas' => 'badge-soft-success', 'Selesai' => 'badge-soft-success',
        'Menunggu' => 'badge-soft-warning', 'Cuti' => 'badge-soft-warning',
        'Diproses' => 'badge-soft-info', 'Lulus' => 'badge-soft-info',
        'Belum Lunas' => 'badge-soft-danger', 'Ditolak' => 'badge-soft-danger',
        'Draft' => 'badge-soft-muted', 'Nonaktif' => 'badge-soft-muted'
    ];
    $cls = $map[$status] ?? 'badge-soft-muted';
    return '<span class="badge rounded-pill px-3 py-1 fw-semibold ' . $cls . '">' . e($status) . '</span>';
}
