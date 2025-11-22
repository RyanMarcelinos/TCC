<?php
session_start();
require_once __DIR__ . '/conexao.php';

function valid_email_rules(string $email): bool {
    if (trim($email) === '') return false;
    if (preg_match('/\s/', $email)) return false; // espaços proibidos
    if (substr_count($email, '@') !== 1) return false;
    [$local, $domain] = explode('@', $email, 2);
    if ($local === '' || $domain === '') return false;
    $dotPos = strpos($domain, '.');
    if ($dotPos === false) return false;
    if ($dotPos === 0 || $dotPos === strlen($domain) - 1) return false;
    return true;
}

$nome = $_POST['nome'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';

if (!$nome || !$email || !$password) {
    header('Location: ../../index.html?register=missing');
    exit;
}

if (!valid_email_rules($email)) {
    header('Location: ../../index.html?register=invalid_email');
    exit;
}

// checar email existente
$stmt = $pdo->prepare("SELECT ID_USUARIO FROM TBUSUARIO WHERE EMAIL_USU = :email");
$stmt->execute(['email' => $email]);
if ($stmt->fetch()) {
    header('Location: ../../index.html?register=exists');
    exit;
}

// inserir usuário com hash da senha (armazenado na coluna SENHA)
$senhaHash = password_hash($password, PASSWORD_DEFAULT);

$insert = $pdo->prepare("INSERT INTO TBUSUARIO (NOME_USU, EMAIL_USU, SENHA) VALUES (:nome, :email, :senha)");
$insert->execute([
    'nome' => $nome,
    'email' => $email,
    'senha' => $senhaHash
]);

// logar o usuário automaticamente
$userId = $pdo->lastInsertId();
$_SESSION['user_id'] = $userId;
$_SESSION['user_name'] = $nome;

// redireciona para propriedades após cadastro (absoluto, evita problemas de caminho)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$base = rtrim(dirname(dirname(dirname($_SERVER['REQUEST_URI']))), '/\\');
$successUrl = $scheme . '://' . $host . $base . '../propriedadescad.php';
header('Location: ' . $successUrl);
exit;
?>