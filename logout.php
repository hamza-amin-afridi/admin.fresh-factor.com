<?php
require_once __DIR__ . '/../includes/db_connect.php';
ensure_session_started();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
$redirect = defined('SITE_URL') && SITE_URL !== '' ? SITE_URL : '../index.php';
header('Location: ' . $redirect);
exit();
