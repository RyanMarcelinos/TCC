<?php
session_start();
require_once __DIR__ . '/conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user_id'])) {
    header('Location: /criar_propriedade.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$nome = trim($_POST['nome'] ?? '');
$endereco = trim($_POST['endereco'] ?? '');
$descricao = trim($_POST['descricao'] ?? '');

if ($nome === '') {
    header('Location: /criar_propriedade.php?error=missing');
    exit;
}

function safe_name_for_filename(string $s): string {
    $s = mb_strtolower($s, 'UTF-8');
    $s = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s;
    $s = preg_replace('/[^\w\-]+/', '_', $s);
    $s = preg_replace('/_+/', '_', $s);
    $s = trim($s, '_');
    return mb_substr($s, 0, 60);
}

$uploadDir = __DIR__ . '/../imagens_propriedades';
if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        error_log('Não foi possível criar diretório de upload: ' . $uploadDir);
        header('Location: /criar_propriedade.php?error=img');
        exit;
    }
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('INSERT INTO tbpropriedade (NOME_PROP, ENDERECO_PROP, DESCRICAO_PROP, COD_USUARIO) VALUES (:nome, :endereco, :descricao, :uid)');
    $stmt->execute([
        'nome' => $nome,
        'endereco' => $endereco !== '' ? $endereco : null,
        'descricao' => $descricao !== '' ? $descricao : null,
        'uid' => $userId,
    ]);

    $propId = (int) $pdo->lastInsertId();
    $imageFilename = null;

    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['imagem'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erro no upload');
        }

        $maxSize = 2 * 1024 * 1024;
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif'
        ];

        if (!isset($extMap[$mime]) || $file['size'] > $maxSize) {
            throw new RuntimeException('Tipo ou tamanho inválido');
        }

        $ext = $extMap[$mime];
        $safeName = safe_name_for_filename($nome);
        $filename = $userId . '_' . $propId . ($safeName !== '' ? '_' . $safeName : '') . '.' . $ext;
        $target = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new RuntimeException('Falha ao mover arquivo');
        }

        $imageFilename = $filename;

        $stmt = $pdo->prepare('UPDATE tbpropriedade SET IMAGEM_PROP = :img WHERE ID_PROPRIEDADE = :pid');
        $stmt->execute(['img' => $imageFilename, 'pid' => $propId]);
    }

    $pdo->commit();
    header('Location: ../../propriedadescad.php?added=1');
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Erro ao criar propriedade: ' . $e->getMessage());
    // se um arquivo foi movido antes do erro tentar remover
    if (!empty($imageFilename)) {
        @unlink($uploadDir . '/' . $imageFilename);
    }
    header('Location: /criar_propriedade.php?error=db');
    exit;
}
?>