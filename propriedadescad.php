<?php
session_start();
if (empty($_SESSION['user_id'])) {
  header('Location: /index.html');
  exit;
}

require_once __DIR__ . '/private/php/conexao.php';

$userId = (int) $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT ID_USUARIO, NOME_USU, EMAIL_USU FROM TBUSUARIO WHERE ID_USUARIO = :id LIMIT 1');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();
if (!$user) {
  session_unset();
  session_destroy();
  header('Location: /index.html');
  exit;
}

try {
  $propsStmt = $pdo->prepare('SELECT ID_PROPRIEDADE, NOME_PROP FROM TBPROPRIEDADE WHERE COD_USUARIO = :id ORDER BY NOME_PROP');
  $propsStmt->execute(['id' => $userId]);
  $properties = $propsStmt->fetchAll();
} catch (PDOException $e) {
  error_log('Erro ao buscar propriedades: ' . $e->getMessage());
  $properties = [];
}

function h($s)
{
  return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <!-- Meta tags Obrigatórias -->
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"
    integrity="sha384-MCw98/SFnGE8fJT3GXwEOngsV7Zt27NXFoaoApmYm81iuXoPkFOJwJ8ERdknLPMO" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@1.0.4/css/bulma.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css"
    crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" type="text/css" href="private/css/css-cad-prop.css">

  <title> Cownect </title>
</head>

<body>

  <div id="site">

    <div id="header">
      <div id="logo">
        <figure>
          <a href="index.html"> <img src="public/imagens/cownect.jpg" class="tamanhologo"></a>
        </figure>
      </div> <!-- fim da div logo-->

      <div id="redeSocial">

      </div> <!-- fim da div redes sociais-->
    </div> <!-- fim da div header-->
    <div class="subheader">
      <p class="titulo" style="font-weight: 640;">Gerenciamento de Propriedades</p>
      <div style="text-align: center;">
        <a href="criar_propriedade.php" class="btn btn-success btn-lg"
          style="height: 50px; width: 300px;  border-radius: 100px; margin-top: 9px;">
          Adicionar Propriedade
        </a>
      </div>
    </div>
  </div> <!--Fim da div subheader-->

  <div class="tabela">
    <div id="containerTable"> <!-- DIV CONTAINER-->
      <table class="table">
        <tbody>
          <?php if (!empty($properties)): ?>
            <?php foreach ($properties as $p):
              $displayName = $p['NOME_PROP'] ?? '(sem nome)';
              $propId = $p['ID_PROPRIEDADE'] ?? '';
              ?>
              <tr class="rounded-row">
                <td id="text"><?php echo h($displayName); ?></td>
                <td>
                  <a href="gerenciamentoPropriedades.php?id=<?php echo urlencode($propId); ?>" class="btn btn-primary"
                    style="border-radius: 100px">Acessar Propriedade</a>
                </td>
                <td>
                  <form action="private/php/apagar_propriedade.php" method="post"
                    onsubmit="return confirm('Confirma exclusão da propriedade?');" style="display:inline;">
                    <input type="hidden" name="property_id" value="<?php echo h($propId); ?>">
                    <button type="submit" class="btn btn-danger" style="border-radius: 100px">Excluir Propriedade</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr class="rounded-row">
              <td id="text">Nenhuma propriedade cadastrada</td>
              <td></td>
              <td></td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>

    </div><!-- div container-->
  </div>

  </div> <!-- fim da div site-->
  <!-- JavaScript (Opcional) -->
  <!-- jQuery primeiro, depois Popper.js, depois Bootstrap JS -->
  <script src="https://code.jquery.com/jquery-3.3.1.slim.min.js"
    integrity="sha384-q8i/X+965DzO0rT7abK41JStQIAqVgRVzpbzo5smXKp4YfRvH+8abtTE1Pi6jizo"
    crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.3/umd/popper.min.js"
    integrity="sha384-ZMP7rVo3mIykV+2+9J3UJ46jBk0WLaUAdn689aCwoqbBJiSnjAK/l8WvCWPIPm49"
    crossorigin="anonymous"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/js/bootstrap.min.js"
    integrity="sha384-ChfqqxuZUCnJSK3+MXmPNIyE6ZbWh2IMqE241rYiqJxyMiZ6OW/JmZQ5stwEULTy"
    crossorigin="anonymous"></script>
  <script src="private/js/script-prop-cad.js"></script>
</body>

</html>