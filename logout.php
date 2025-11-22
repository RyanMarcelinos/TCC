<?php
session_start();

if (empty($_SESSION['user_id'])) {
    header("Location: /index.html");
    exit;
}

error_log("Usuário " . $_SESSION['user_id'] . " fez logout em " . date('Y-m-d H:i:s'));

$_SESSION = array();

if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

session_destroy();

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
header("Location: index.html?logout=success");
exit;
?>