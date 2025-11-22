<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: ../../index.html');
    exit;
}

require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = (int) $_SESSION['user_id'];
    $propId = (int) $_POST['id_propriedade'];
    $nome = $_POST['nome_prop'] ?? '';
    $descricao = $_POST['descricao_prop'] ?? '';
    $endereco = $_POST['endereco_prop'] ?? '';
    
    if (empty($nome)) {
        $_SESSION['erro'] = 'O nome da propriedade é obrigatório.';
        header('Location: ../../gerenciamentoPropriedades.php?id=' . $propId);
        exit;
    }
    
    // Validar se a propriedade pertence ao usuário
    $stmt = $pdo->prepare('SELECT ID_PROPRIEDADE FROM tbpropriedade WHERE ID_PROPRIEDADE = ? AND COD_USUARIO = ?');
    $stmt->execute([$propId, $userId]);
    $propriedade = $stmt->fetch();
    
    if (!$propriedade) {
        $_SESSION['erro'] = 'Propriedade não encontrada ou você não tem permissão para editá-la.';
        header('Location: ../../gerenciamentoPropriedades.php?id=' . $propId);
        exit;
    }
    
    try {
        // Atualizar propriedade
        $stmt = $pdo->prepare('
            UPDATE tbpropriedade 
            SET NOME_PROP = ?, DESCRICAO_PROP = ?, ENDERECO_PROP = ? 
            WHERE ID_PROPRIEDADE = ? AND COD_USUARIO = ?
        ');
        
        if ($stmt->execute([$nome, $descricao, $endereco, $propId, $userId])) {
            $_SESSION['sucesso'] = 'Propriedade atualizada com sucesso!';
        } else {
            $_SESSION['erro'] = 'Erro ao atualizar propriedade. Tente novamente.';
        }
    } catch (PDOException $e) {
        $_SESSION['erro'] = 'Erro no banco de dados: ' . $e->getMessage();
    }
    
    header('Location: ../../gerenciamentoPropriedades.php?id=' . $propId);
    exit;
} else {
    header('Location: ../../propriedadescad.php');
    exit;
}