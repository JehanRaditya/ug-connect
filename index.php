<?php
// Pintu masuk: arahkan ke dashboard sesuai peran, atau ke login.
require_once __DIR__ . '/includes/auth.php';
$user = current_user();
redirect($user ? dashboard_path($user['role']) : 'login.php');
