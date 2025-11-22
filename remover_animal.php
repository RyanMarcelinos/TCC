<?php
session_start();
require_once __DIR__ . '/private/php/conexao.php';

if (empty($_SESSION['user_id'])) {
    header('Location: /index.html');
    exit;
}

$animalId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$propriedadeId = isset($_GET['propriedade']) ? (int)$_GET['propriedade'] : 0;

if ($animalId > 0 && $propriedadeId > 0) {
    try {
        $stmt = $pdo->prepare("
            DELETE a FROM tbanimais a 
            INNER JOIN tbpropriedade p ON a.COD_PROPRIEDADE = p.ID_PROPRIEDADE 
            WHERE a.ID_ANIMAL = ? AND p.COD_USUARIO = ? AND p.ID_PROPRIEDADE = ?
        ");
        $stmt->execute([$animalId, $_SESSION['user_id'], $propriedadeId]);
        
        header("Location: GerenciamentoAnimais.php?id=$propriedadeId&removido=1");
        exit;
    } catch (PDOException $e) {
        header("Location: GerenciamentoAnimais.php?id=$propriedadeId&erro=1");
        exit;
    }
} else {
    header('Location: propriedadescad.php');
    exit;
}
?>