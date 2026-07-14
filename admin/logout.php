<?php
require_once __DIR__ . '/lib.php';
$key = setting('admin_key', '');
$_SESSION = [];
session_destroy();
// Back to the login page through the private link
header('Location: index.php' . ($key !== '' ? '?key=' . urlencode($key) : ''));
exit;
