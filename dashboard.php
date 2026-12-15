<?php
// Alamat tunggal "/dashboard.php": otomatis ke dashboard sesuai peran.
require_once __DIR__ . '/includes/auth.php';
$user = require_login();
redirect(dashboard_path($user['role']));
