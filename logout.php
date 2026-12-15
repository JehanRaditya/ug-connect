<?php
require_once __DIR__ . '/includes/auth.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    logout_user();
    session_start();
    flash_set('success', 'Anda sudah keluar.');
}
redirect('login.php');
