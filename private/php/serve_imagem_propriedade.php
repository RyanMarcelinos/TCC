<?php
session_start();
require_once __DIR__ . '/conexao.php';

$propId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($propId <= 0) {
    http_response_code(404);
    exit;
}

$stmt = $pdo->prepare('SELECT IMAGEM_PROP, COD_USUARIO FROM tbpropriedade WHERE ID_PROPRIEDADE = :pid LIMIT 1');
$stmt->execute(['pid' => $propId]);
$prop = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$prop || empty($prop['IMAGEM_PROP'])) {
    http_response_code(404);
    exit;
}

if (empty($_SESSION['user_id']) || (int)$prop['COD_USUARIO'] !== (int)$_SESSION['user_id']) {
    http_response_code(403);
    exit;
}

$uploadDir = __DIR__ . '/../imagens_propriedades';
$img = basename($prop['IMAGEM_PROP']);
$path = $uploadDir . '/' . $img;

if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($path) ?: 'application/octet-stream';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Cache-Control: public, max-age=86400');
readfile($path);
exit;
?>