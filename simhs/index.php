<?php
require_once 'includes/auth.php';
$u = current_user();
if (!$u) {
    header('Location: login.php');
} elseif ($u['role'] === 'admin') {
    header('Location: admin/dashboard.php');
} else {
    header('Location: mahasiswa/dashboard.php');
}
exit;
