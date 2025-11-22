<?php
session_start();
if (empty($_SESSION['user_id'])) {
  header('Location: /index.html');
  exit;
}
require_once __DIR__ . '/private/php/conexao.php';

$userId = (int) $_SESSION['user_id'];
$propId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($propId <= 0) {
  header('Location: ../../propriedadescad.php');
  exit;
}

$stmt = $pdo->prepare('SELECT ID_PROPRIEDADE, NOME_PROP, DESCRICAO_PROP, ENDERECO_PROP, IMAGEM_PROP, COD_USUARIO FROM tbpropriedade WHERE ID_PROPRIEDADE = :pid AND COD_USUARIO = :uid LIMIT 1');
$stmt->execute(['pid' => $propId, 'uid' => $userId]);
$prop = $stmt->fetch();
if (!$prop) {
  header('Location: ../../propriedadescad.php');
  exit;
}

function h($s)
{
  return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

$imageUrl = null;
if (!empty($prop['IMAGEM_PROP'])) {
  $imageUrl = 'private/php/serve_imagem_propriedade.php?id=' . $propId;
}
?>
<!doctype html>
<html lang="pt-br">

<head>
  <meta charset="utf-8">
  <title>Propriedade — <?php echo h($prop['NOME_PROP']); ?></title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"
    crossorigin="anonymous">
</head>

<body>
  <div id="site" class="container py-4">
    <a href="propriedadescad.php" class="btn btn-link">&larr; Voltar</a>
    <h1><?php echo h($prop['NOME_PROP']); ?></h1>

    <?php if ($imageUrl): ?>
      <img src="<?php echo h($imageUrl); ?>" alt="<?php echo h($prop['NOME_PROP']); ?>" class="img-fluid mb-3"
        style="max-width:400px;">
    <?php endif; ?>

    <p>ID: <?php echo h($prop['ID_PROPRIEDADE']); ?></p>
    <p><?php echo h($prop['DESCRICAO_PROP'] ?? ''); ?></p>
    <p><small><?php echo h($prop['ENDERECO_PROP'] ?? ''); ?></small></p>
  </div>
</body>

</html>