<?php
session_start();
require_once __DIR__ . '/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user_id'])) {
    header('Location: ../../propriedadescad.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$propertyId = isset($_POST['property_id']) ? (int) $_POST['property_id'] : 0;
if ($propertyId <= 0) {
    header('Location: ../../propriedadescad.php');
    exit;
}

// buscar imagem associada
$stmt = $pdo->prepare('SELECT IMAGEM_PROP FROM tbpropriedade WHERE ID_PROPRIEDADE = :pid AND COD_USUARIO = :uid LIMIT 1');
$stmt->execute(['pid' => $propertyId, 'uid' => $userId]);
$row = $stmt->fetch();

$uploadDir = __DIR__ . '/../imagens_propriedades';
if ($row && !empty($row['IMAGEM_PROP'])) {
    $imgPath = $uploadDir . '/' . basename($row['IMAGEM_PROP']);
    if (is_file($imgPath) && is_writable($imgPath)) {
        @unlink($imgPath);
    }
}

// excluir propriedade (garante dono)
$stmt = $pdo->prepare('DELETE FROM tbpropriedade WHERE ID_PROPRIEDADE = :pid AND COD_USUARIO = :uid');
$stmt->execute(['pid' => $propertyId, 'uid' => $userId]);

header('Location: ../../propriedadescad.php');
exit;
?>