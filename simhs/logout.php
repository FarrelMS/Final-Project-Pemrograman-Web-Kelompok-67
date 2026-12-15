<?php
require_once 'includes/auth.php';
$_SESSION = [];
session_destroy();
session_start();
set_flash('info', 'Anda telah berhasil keluar dari portal SIMHS.');
header('Location: login.php');
exit;
