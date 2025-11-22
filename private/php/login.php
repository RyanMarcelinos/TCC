<?php
session_start();
require_once __DIR__ . '/conexao.php';

function redirect_to_index_with(string $qs) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $base = rtrim(dirname(dirname(dirname($_SERVER['REQUEST_URI']))), '/\\');
    $url = $scheme . '://' . $host . $base . '/index.html' . $qs;
    error_log("Redirecting to: " . $url);
    header('Location: ' . $url);
    exit;
}

$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (!$email || !$password) {
    redirect_to_index_with('?login=missing');
}

$stmt = $pdo->prepare("SELECT ID_USUARIO, NOME_USU, SENHA FROM TBUSUARIO WHERE EMAIL_USU = :email");
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

if (!$user) {
    redirect_to_index_with('?login=notfound');
}

if (!password_verify($password, $user['SENHA'])) {
    redirect_to_index_with('?login=badpass');
}

$_SESSION['user_id'] = $user['ID_USUARIO'];
$_SESSION['user_name'] = $user['NOME_USU'];

// redireciona para a págin
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$base = rtrim(dirname(dirname(dirname($_SERVER['REQUEST_URI']))), '/\\');
$successUrl = $scheme . '://' . $host . $base . '/propriedadescad.php';
header('Location: ' . $successUrl);
exit;
?>