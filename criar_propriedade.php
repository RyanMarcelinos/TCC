<?php
session_start();
if (empty($_SESSION['user_id'])) {
  header('Location: /index.html');
  exit;
}

require_once __DIR__ . '/private/php/conexao.php';

function h($s)
{
  return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

$error = $_GET['error'] ?? '';
$success = isset($_GET['added']);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Adicionar Propriedade — Cownect</title>
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"
    crossorigin="anonymous">
  <link rel="stylesheet" type="text/css" href="private/css/css-cad-prop.css">
</head>

<body>
  <div id="site">
    <div id="header">
      <div id="logo">
        <figure><a href="index.html"><img src="public/imagens/cownect.jpg" class="tamanhologo"></a></figure>
      </div>
      <div id="redeSocial"></div>
    </div>

    <div class="subheader">
      <p class="titulo" style="font-weight:640;">Adicionar Propriedade</p>
    </div>

    <div class="container py-4" style="max-width:760px">
      <?php if ($success): ?>
        <div class="alert alert-success">Propriedade adicionada com sucesso.</div>
      <?php elseif ($error === 'missing'): ?>
        <div class="alert alert-danger">Por favor preencha o nome da propriedade.</div>
      <?php elseif ($error === 'db'): ?>
        <div class="alert alert-danger">Erro ao salvar a propriedade. Tente novamente.</div>
      <?php endif; ?>

      <form action="private/php/criar_propriedade.php" method="post" enctype="multipart/form-data" novalidate>
        <div class="form-group">
          <label for="nome">Nome da propriedade <span class="text-danger">*</span></label>
          <input id="nome" name="nome" maxlength="40" class="form-control" required>
        </div>

        <div class="form-group">
          <label for="endereco">Endereço</label>
          <input id="endereco" name="endereco" maxlength="255" class="form-control">
        </div>

        <div class="form-group">
          <label for="descricao">Descrição</label>
          <textarea id="descricao" name="descricao" maxlength="255" class="form-control" rows="3"></textarea>
        </div>


        <div class="form-group d-flex gap-2">
          <button type="submit" class="btn btn-success" style="border-radius:100px">Salvar</button>
          <a href="propriedadescad.php" class="btn btn-secondary" style="border-radius:100px">Cancelar</a>
        </div>
      </form>
    </div>

  </div>

  <script src="https://code.jquery.com/jquery-3.3.1.slim.min.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.3/umd/popper.min.js"
    crossorigin="anonymous"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/js/bootstrap.min.js" crossorigin="anonymous"></script>
</body>

</html>