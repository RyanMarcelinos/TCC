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

$stmt = $pdo->prepare('
    SELECT 
        p.ID_PROPRIEDADE, 
        p.NOME_PROP, 
        p.DESCRICAO_PROP, 
        p.ENDERECO_PROP, 
        p.IMAGEM_PROP, 
        p.COD_USUARIO,
        u.ID_USUARIO,
        u.NOME_USU,
        u.EMAIL_USU,
        u.ENDERECO_USU,
        u.IMAGEM_PERFIL
    FROM tbpropriedade p
    INNER JOIN TBUSUARIO u ON p.COD_USUARIO = u.ID_USUARIO
    WHERE p.ID_PROPRIEDADE = :pid AND p.COD_USUARIO = :uid 
    LIMIT 1
');
$stmt->execute(['pid' => $propId, 'uid' => $userId]);
$dados = $stmt->fetch();

if (!$dados) {
  header('Location: ../../propriedadescad.php');
  exit;
}

$prop = $dados;
$usuario = $dados;

$pesquisa = isset($_GET['pesquisa']) ? trim($_GET['pesquisa']) : '';

$pagina = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
$limite = 30;
$offset = ($pagina - 1) * $limite;

$sqlTotal = "SELECT COUNT(*) as total FROM tbanimais a WHERE a.COD_PROPRIEDADE = :propId";

if (!empty($pesquisa)) {
  $sqlTotal .= " AND (a.IDENTIFICADOR_ANI LIKE :pesquisa1 OR a.RACA_ANI LIKE :pesquisa2)";
}

$stmtTotal = $pdo->prepare($sqlTotal);
if (!empty($pesquisa)) {
  $stmtTotal->execute([
    'propId' => $propId, 
    'pesquisa1' => "%$pesquisa%",
    'pesquisa2' => "%$pesquisa%"
  ]);
} else {
  $stmtTotal->execute(['propId' => $propId]);
}
$totalAnimais = $stmtTotal->fetch()['total'];
$totalPaginas = ceil($totalAnimais / $limite);

$sqlAnimais = "SELECT a.* FROM tbanimais a WHERE a.COD_PROPRIEDADE = :propId";
if (!empty($pesquisa)) {
  $sqlAnimais .= " AND (a.IDENTIFICADOR_ANI LIKE :pesquisa1 OR a.RACA_ANI LIKE :pesquisa2)";
}
$sqlAnimais .= " ORDER BY a.ID_ANIMAL DESC LIMIT :limite OFFSET :offset";

$stmtAnimais = $pdo->prepare($sqlAnimais);
$stmtAnimais->bindValue(':propId', $propId, PDO::PARAM_INT);
if (!empty($pesquisa)) {
  $stmtAnimais->bindValue(':pesquisa1', "%$pesquisa%", PDO::PARAM_STR);
  $stmtAnimais->bindValue(':pesquisa2', "%$pesquisa%", PDO::PARAM_STR);
}
$stmtAnimais->bindValue(':limite', $limite, PDO::PARAM_INT);
$stmtAnimais->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmtAnimais->execute();
$animais = $stmtAnimais->fetchAll();

$stmtRecentes = $pdo->prepare("
    SELECT a.* 
    FROM tbanimais a 
    WHERE a.COD_PROPRIEDADE = :propId 
    ORDER BY a.ID_ANIMAL DESC 
    LIMIT 3
");
$stmtRecentes->execute(['propId' => $propId]);
$animaisRecentes = $stmtRecentes->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar_animal'])) {
  $identificador = trim($_POST['identificador']);
  $periodo = $_POST['periodo'];
  $genitor = trim($_POST['genitor']);
  $raca = trim($_POST['raca']);
  $nascimento = $_POST['nascimento'];
  $observacao = trim($_POST['observacao']);

  if (!empty($nascimento)) {
    $nascimento = DateTime::createFromFormat('d/m/Y', $nascimento);
    if ($nascimento) {
      $nascimento = $nascimento->format('Y-m-d');
    } else {
      $nascimento = null;
    }
  } else {
    $nascimento = null;
  }

  try {
    $stmtInsert = $pdo->prepare("
            INSERT INTO tbanimais 
            (COD_PROPRIEDADE, IDENTIFICADOR_ANI, NASCIMENTO_ANI, RACA_ANI, GENITOR_ANI, PERIODO_ANI, OBSERVACAO_ANI) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
    $stmtInsert->execute([$propId, $identificador, $nascimento, $raca, $genitor, $periodo, $observacao]);

    header("Location: GerenciamentoAnimais.php?id=$propId&sucesso=1");
    exit;
  } catch (PDOException $e) {
    $erro = "Erro ao cadastrar animal: " . $e->getMessage();
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_animal'])) {
  $animalId = (int) $_POST['animal_id'];
  $identificador = trim($_POST['identificador']);
  $periodo = $_POST['periodo'];
  $genitor = trim($_POST['genitor']);
  $raca = trim($_POST['raca']);
  $nascimento = $_POST['nascimento'];
  $observacao = trim($_POST['observacao']);

  if (!empty($nascimento)) {
    $nascimento = DateTime::createFromFormat('d/m/Y', $nascimento);
    if ($nascimento) {
      $nascimento = $nascimento->format('Y-m-d');
    } else {
      $nascimento = null;
    }
  } else {
    $nascimento = null;
  }

  try {
    $stmtUpdate = $pdo->prepare("
            UPDATE tbanimais 
            SET IDENTIFICADOR_ANI = ?, NASCIMENTO_ANI = ?, RACA_ANI = ?, 
                GENITOR_ANI = ?, PERIODO_ANI = ?, OBSERVACAO_ANI = ?
            WHERE ID_ANIMAL = ? AND COD_PROPRIEDADE = ?
        ");
    $stmtUpdate->execute([$identificador, $nascimento, $raca, $genitor, $periodo, $observacao, $animalId, $propId]);

    header("Location: GerenciamentoAnimais.php?id=$propId&editado=1");
    exit;
  } catch (PDOException $e) {
    $erro = "Erro ao editar animal: " . $e->getMessage();
  }
}

function h($s)
{
  return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function formatarData($data)
{
  if (empty($data) || $data == '0000-00-00')
    return '';
  return date('d/m/Y', strtotime($data));
}

function formatarDataParaInput($data)
{
  if (empty($data) || $data == '0000-00-00')
    return '';
  return date('d/m/Y', strtotime($data));
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
    crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/css/bootstrap.min.css"
    integrity="sha384-MCw98/SFnGE8fJT3GXwEOngsV7Zt27NXFoaoApmYm81iuXoPkFOJwJ8ERdknLPMO" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@1.0.4/css/bulma.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css"
    integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ=="
    crossorigin="anonymous" referrerpolicy="no-referrer" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
  <script src="https://unpkg.com/gijgo@1.9.14/js/gijgo.min.js" type="text/javascript"></script>
  <link href="https://unpkg.com/gijgo@1.9.14/css/gijgo.min.css" rel="stylesheet" type="text/css" />

  <link rel="stylesheet" href="private/css/animais.css">
  <link rel="stylesheet" href="private/css/menu.css">
  <title>Animais</title>
  <style>
    .modal-header {
      background: linear-gradient(135deg, #4f46e5, #7c3aed);
      color: white;
      border-bottom: none;
      border-radius: 8px 8px 0 0;
    }

    .modal-header .close {
      color: white;
      opacity: 0.8;
      text-shadow: none;
    }

    .modal-header .close:hover {
      opacity: 1;
      color: white;
    }

    .modal-content {
      border: none;
      border-radius: 10px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
    }

    .modal-body {
      padding: 25px;
    }

    .modal-footer {
      border-top: 1px solid #e9ecef;
      padding: 20px;
      background: #f8f9fa;
      border-radius: 0 0 8px 8px;
    }

    .form-control {
      border-radius: 6px;
      border: 1px solid #d1d5db;
      padding: 10px 12px;
      transition: all 0.3s ease;
    }

    .form-control:focus {
      border-color: #4f46e5;
      box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
    }

    .btn {
      border-radius: 6px;
      padding: 10px 20px;
      font-weight: 500;
      transition: all 0.3s ease;
    }

    .btn-outline-primary {
      border-color: #4f46e5;
      color: #4f46e5;
    }

    .btn-outline-primary:hover {
      background-color: #4f46e5;
      border-color: #4f46e5;
      color: white;
    }

    .btn-outline-success {
      border-color: #10b981;
      color: #10b981;
    }

    .btn-outline-success:hover {
      background-color: #10b981;
      border-color: #10b981;
      color: white;
    }

    .btn-outline-danger {
      border-color: #ef4444;
      color: #ef4444;
    }

    .btn-outline-danger:hover {
      background-color: #ef4444;
      border-color: #ef4444;
      color: white;
    }

    .btn-outline-secondary {
      border-color: #6b7280;
      color: #6b7280;
    }

    .btn-outline-secondary:hover {
      background-color: #6b7280;
      border-color: #6b7280;
      color: white;
    }

    .animal-info {
      background: #f8fafc;
      border-radius: 8px;
      padding: 20px;
      margin-bottom: 20px;
    }

    .animal-info p {
      margin-bottom: 10px;
      font-size: 16px;
    }

    .animal-info b {
      color: #4f46e5;
      font-weight: 600;
    }

    .table th {
      background-color: #4f46e5;
      color: white;
      border: none;
      font-weight: 500;
    }

    .table td {
      border-color: #e5e7eb;
      vertical-align: middle;
    }

    .alert {
      border-radius: 8px;
      border: none;
      font-weight: 500;
    }
  </style>
</head>

<body>
<nav id="sidebar">
    <div id="sidebar_content">
      <div id="user">
        <?php if ($usuario['IMAGEM_PERFIL']): ?>
          <img src="private/uploads/usuarios/<?php echo h($usuario['IMAGEM_PERFIL']); ?>" id="user_avatar" alt="Avatar" onclick="window.location.href='usuario.php'" style="cursor: pointer;">
        <?php else: ?>
          <img src="public/imagens/madu.jpg" id="user_avatar" alt="Avatar" onclick="window.location.href='usuario.php'" style="cursor: pointer;">
        <?php endif; ?>

        <p id="user_infos">
          <span class="item-description">
            <?php echo h($usuario['NOME_USU'] ?? ''); ?>
          </span>

          <span class="item-description">
            <?php echo h($usuario['EMAIL_USU'] ?? ''); ?>
          </span>
        </p>
      </div>

      <ul id="side_items">
        <li class="side-item">
          <a href="leite.php?id=<?php echo urlencode($propId); ?>">
            <i class="fa-solid fa-bottle-droplet"></i>
            <span class="item-description">
              Leite
            </span>
          </a>
        </li>

        <li class="side-item active">
          <a href="GerenciamentoAnimais.php?id=<?php echo urlencode($propId); ?>">
            <i class="fa-solid fa-cow"></i>
            <span class="item-description">
              Animais
            </span>
          </a>
        </li>

        <li class="side-item">
          <a href="diarioPecuarista.php?id=<?php echo urlencode($propId); ?>">
            <i class="fa-solid fa-pen-to-square"></i>
            <span class="item-description">
              Diário
            </span>
          </a>
        </li>

        <li class="side-item">
          <a href="Manualusuario.php?id=<?php echo urlencode($propId); ?>">
            <i class="fa-solid fa-book"></i>
            <span class="item-description">
              Manual
            </span>
          </a>
        </li>

        <li class="side-item">
          <a href="cicloReprodutivo.php?id=<?php echo urlencode($propId); ?>">
            <i class="fa-solid fa-calendar"></i>
            <span class="item-description">
              Calendario Reprodutivo
            </span>
          </a>
        </li>
        <li class="side-item">
          <a href="gerenciamentoPropriedades.php?id=<?php echo urlencode($propId); ?>">
            <i class="fas fa-home"></i>
            <span class="item-description">
              Pagina Propriedade
            </span>
          </a>
        </li>

      </ul>

      <button id="open_btn">
        <i id="open_btn_icon" class="fa-solid fa-chevron-right"></i>
      </button>
    </div>

<div id="logout">
  <button id="logout_btn" onclick="sairDoSistema()">
    <i class="fa-solid fa-right-from-bracket"></i>
    <span class="item-description">
      Logout
    </span>
  </button>
</div>
</nav>

  <main>
    <h1 class="titulo" style="text-align: center; font-weight: 640; font-size: 40px;">Gerenciamento de Animais</h1>
    <div style="text-align: center;">
      <button type="button" class="btn btn-success btn-lg btnAdc" data-toggle="modal" data-target="#modalAdicionar">
        <i class="fas fa-plus-circle"></i> Adicionar Animais
      </button>
    </div>

    <form class="form-inline my-2 my-lg-1 pesquisar" method="GET" action="">
      <input type="hidden" name="id" value="<?php echo $propId; ?>">
      <input class="form-control" type="search" name="pesquisa" value="<?php echo h($pesquisa); ?>"
        placeholder="Pesquisar vacas..." aria-label="Pesquisar" style="width: 790px;">
      <button class="btn btn-outline-success my-2 my-sm-0" type="submit" style="margin-inline-start: 10px;">
        <i class="fas fa-search"></i> Pesquisar
      </button>
      <?php if (!empty($pesquisa)): ?>
        <a href="GerenciamentoAnimais.php?id=<?php echo $propId; ?>" class="btn btn-outline-secondary ml-2">
          <i class="fas fa-times"></i> Limpar
        </a>
      <?php endif; ?>
    </form>


    <div class="lista">
      <?php if (empty($animais)): ?>
        <div class="text-center mt-4">
          <p class="text-muted">Nenhum animal cadastrado.</p>
        </div>
      <?php else: ?>
        <?php
        $chunks = array_chunk($animais, 3);
        foreach ($chunks as $linhaAnimais):
          ?>
          <div class="listar">
            <?php foreach ($linhaAnimais as $animal): ?>
              <button type="button" class="btn btn-outline-secondary btnBrinco" data-toggle="modal"
                data-target="#modalVisualizar<?php echo $animal['ID_ANIMAL']; ?>">
                <i class="fas fa-cow"></i> <b><?php echo h($animal['IDENTIFICADOR_ANI']); ?></b>
              </button>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <?php if ($totalPaginas > 1): ?>
      <nav aria-label="Navegação de páginas" class="mt-4">
        <ul class="pagination justify-content-center">
          <?php if ($pagina > 1): ?>
            <li class="page-item">
              <a class="page-link"
                href="?id=<?php echo $propId; ?>&pagina=<?php echo $pagina - 1; ?>&pesquisa=<?php echo urlencode($pesquisa); ?>">
                <i class="fas fa-chevron-left"></i> Anterior
              </a>
            </li>
          <?php endif; ?>

          <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
            <li class="page-item <?php echo $i == $pagina ? 'active' : ''; ?>">
              <a class="page-link"
                href="?id=<?php echo $propId; ?>&pagina=<?php echo $i; ?>&pesquisa=<?php echo urlencode($pesquisa); ?>"><?php echo $i; ?></a>
            </li>
          <?php endfor; ?>

          <?php if ($pagina < $totalPaginas): ?>
            <li class="page-item">
              <a class="page-link"
                href="?id=<?php echo $propId; ?>&pagina=<?php echo $pagina + 1; ?>&pesquisa=<?php echo urlencode($pesquisa); ?>">
                Próxima <i class="fas fa-chevron-right"></i>
              </a>
            </li>
          <?php endif; ?>
        </ul>
      </nav>
    <?php endif; ?>
  </main>

  <div class="modal fade" id="modalAdicionar" tabindex="-1" role="dialog" aria-labelledby="modalAdicionarLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" style="font-weight: bold;">
            <i class="fas fa-plus-circle"></i> Adicionar Animais
          </h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="POST" action="">
          <input type="hidden" name="cadastrar_animal" value="1">
          <div class="modal-body">
            <?php if (isset($erro) && isset($_POST['cadastrar_animal'])): ?>
              <div class="alert alert-danger"><?php echo h($erro); ?></div>
            <?php endif; ?>
            
            <div class="container-fluid">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="inputIdentificador"><i class="fas fa-tag"></i> Brinco *</label>
                    <input type="text" class="form-control" id="inputIdentificador" name="identificador"
                      placeholder="Identificador do animal" required>
                  </div>
                  
                  <div class="form-group">
                    <label for="inputGenitor"><i class="fas fa-dna"></i> Genitor</label>
                    <input type="text" class="form-control" id="inputGenitor" name="genitor"
                      placeholder="Genitor do animal">
                  </div>
                  
                  <div class="form-group">
                    <label for="observacaoAdicionar"><i class="fas fa-sticky-note"></i> Observação</label>
                    <textarea class="form-control" id="observacaoAdicionar" name="observacao" rows="3"
                      placeholder="Observações sobre o animal..."></textarea>
                  </div>
                </div>
                
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="inputPeriodo"><i class="fas fa-calendar-alt"></i> Período *</label>
                    <select id="inputPeriodo" class="form-control" name="periodo" required>
                      <option value="">Escolher...</option>
                      <option value="Parida e vazia">Parida e vazia</option>
                      <option value="Coberta">Coberta</option>
                      <option value="Prenhe em lactação">Prenhe em lactação</option>
                      <option value="Prenhe e seca">Prenhe e seca</option>
                      <option value="Novilha">Novilha</option>
                      <option value="Bezerra">Bezerra</option>
                    </select>
                  </div>
                  
                  <div class="form-group">
                    <label for="inputRaca"><i class="fas fa-paw"></i> Raça</label>
                    <input type="text" class="form-control" id="inputRaca" name="raca" placeholder="Raça do animal">
                  </div>
                  
                  <div class="form-group">
                    <label for="datepickerAdicionar"><i class="fas fa-birthday-cake"></i> Data de Nascimento</label>
                    <input id="datepickerAdicionar" name="nascimento" width="100%" class="form-control"
                      placeholder="dd/mm/aaaa">
                  </div>
                </div>
              </div>
              
              <div class="row mt-4">
                <div class="col-12">
                  <h6><i class="fas fa-history"></i> Animais Recentemente Cadastrados</h6>
                  <table class="table table-striped table-sm">
                    <thead>
                      <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Brinco</th>
                        <th scope="col">Raça</th>
                        <th scope="col">Período</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($animaisRecentes)): ?>
                        <tr>
                          <td colspan="4" class="text-center text-muted">Nenhum animal cadastrado</td>
                        </tr>
                      <?php else: ?>
                        <?php foreach ($animaisRecentes as $animal): ?>
                          <tr>
                            <th scope="row"><?php echo $animal['ID_ANIMAL']; ?></th>
                            <td><?php echo h($animal['IDENTIFICADOR_ANI']); ?></td>
                            <td><?php echo h($animal['RACA_ANI']); ?></td>
                            <td><?php echo h($animal['PERIODO_ANI']); ?></td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
              <i class="fas fa-times"></i> FECHAR
            </button>
            <button type="submit" class="btn btn-outline-success">
              <i class="fas fa-save"></i> CADASTRAR
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <div class="modal fade" id="modalEditar" tabindex="-1" role="dialog" aria-labelledby="modalEditarLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" style="font-weight: bold;">
            <i class="fas fa-edit"></i> Editar Animal - <span id="tituloAnimal"></span>
          </h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="POST" action="">
          <input type="hidden" name="editar_animal" value="1">
          <input type="hidden" id="animal_id" name="animal_id" value="">
          <div class="modal-body">
            <?php if (isset($erro) && isset($_POST['editar_animal'])): ?>
              <div class="alert alert-danger"><?php echo h($erro); ?></div>
            <?php endif; ?>

            <div class="container-fluid">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="inputIdentificadorEdit"><i class="fas fa-tag"></i> Brinco *</label>
                    <input type="text" class="form-control" id="inputIdentificadorEdit" name="identificador"
                      placeholder="Identificador do animal" required>
                  </div>

                  <div class="form-group">
                    <label for="inputGenitorEdit"><i class="fas fa-dna"></i> Genitor</label>
                    <input type="text" class="form-control" id="inputGenitorEdit" name="genitor"
                      placeholder="Genitor do animal">
                  </div>

                  <div class="form-group">
                    <label for="observacaoEditar"><i class="fas fa-sticky-note"></i> Observação</label>
                    <textarea class="form-control" id="observacaoEditar" name="observacao" rows="3"
                      placeholder="Observações sobre o animal..."></textarea>
                  </div>
                </div>

                <div class="col-md-6">
                  <div class="form-group">
                    <label for="inputPeriodoEdit"><i class="fas fa-calendar-alt"></i> Período *</label>
                    <select id="inputPeriodoEdit" class="form-control" name="periodo" required>
                      <option value="">Escolher...</option>
                      <option value="Parida e vazia">Parida e vazia</option>
                      <option value="Coberta">Coberta</option>
                      <option value="Prenhe em lactação">Prenhe em lactação</option>
                      <option value="Prenhe e seca">Prenhe e seca</option>
                      <option value="Novilha">Novilha</option>
                      <option value="Bezerra">Bezerra</option>
                    </select>
                  </div>

                  <div class="form-group">
                    <label for="inputRacaEdit"><i class="fas fa-paw"></i> Raça</label>
                    <input type="text" class="form-control" id="inputRacaEdit" name="raca" placeholder="Raça do animal">
                  </div>

                  <div class="form-group">
                    <label for="datepickerEditar"><i class="fas fa-birthday-cake"></i> Data de Nascimento</label>
                    <input id="datepickerEditar" name="nascimento" width="100%" class="form-control"
                      placeholder="dd/mm/aaaa">
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
              <i class="fas fa-times"></i> CANCELAR
            </button>
            <button type="submit" class="btn btn-outline-primary">
              <i class="fas fa-save"></i> SALVAR ALTERAÇÕES
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <?php foreach ($animais as $animal): ?>
    <div class="modal fade" id="modalVisualizar<?php echo $animal['ID_ANIMAL']; ?>" tabindex="-1" role="dialog"
      aria-labelledby="modalVisualizarLabel<?php echo $animal['ID_ANIMAL']; ?>" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" style="font-weight: bold;">
              <i class="fas fa-cow"></i> <?php echo h($animal['IDENTIFICADOR_ANI']); ?>
            </h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <div class="animal-info">
              <p><b><i class="fas fa-birthday-cake"></i> Nascimento:
                </b><?php echo formatarData($animal['NASCIMENTO_ANI']); ?></p>
              <p><b><i class="fas fa-calendar-alt"></i> Estágio: </b><?php echo h($animal['PERIODO_ANI']); ?></p>
              <p><b><i class="fas fa-paw"></i> Raça: </b><?php echo h($animal['RACA_ANI']); ?></p>
              <p><b><i class="fas fa-dna"></i> Genitor: </b><?php echo h($animal['GENITOR_ANI']); ?></p>
              <p><b><i class="fas fa-sticky-note"></i> Observação: </b><?php echo h($animal['OBSERVACAO_ANI']); ?></p>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-danger btn-remover" data-animal-id="<?php echo $animal['ID_ANIMAL']; ?>">
              <i class="fas fa-trash"></i> REMOVER
            </button>
            <button type="button" class="btn btn-outline-primary btn-editar" data-animal-id="<?php echo $animal['ID_ANIMAL']; ?>">
              <i class="fas fa-edit"></i> EDITAR
            </button>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>

  <script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.3/umd/popper.min.js"
    integrity="sha384-ZMP7rVo3mIykV+2+9J3UJ46jBk0WLaUAdn689aCwoqbBJiSnjAK/l8WvCWPIPm49"
    crossorigin="anonymous"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/js/bootstrap.min.js"
    integrity="sha384-ChfqqxuZUCnJSK3+MXmPNIyE6ZbWh2IMqE241rYiqJxyMiZ6OW/JmZQ5stwEULTy"
    crossorigin="anonymous"></script>
  <script src="private/js/menu.js"></script>

  <script>
    function sairDoSistema() {
    if (confirm('Tem certeza que deseja sair do sistema?')) {
        window.location.href = 'logout.php';
    }
    return false;
    }
  $(document).ready(function() {
      const animaisData = {
          <?php foreach ($animais as $animal): ?>
          <?php echo $animal['ID_ANIMAL']; ?>: {
              identificador: "<?php echo h($animal['IDENTIFICADOR_ANI']); ?>",
              periodo: "<?php echo h($animal['PERIODO_ANI']); ?>",
              genitor: "<?php echo h($animal['GENITOR_ANI']); ?>",
              raca: "<?php echo h($animal['RACA_ANI']); ?>",
              nascimento: "<?php echo formatarDataParaInput($animal['NASCIMENTO_ANI']); ?>",
              observacao: "<?php echo h($animal['OBSERVACAO_ANI']); ?>"
          },
          <?php endforeach; ?>
      };

      $(document).on('click', '.btn-remover', function(e) {
          e.preventDefault();
          const animalId = $(this).data('animal-id');
          if (confirm('Tem certeza que deseja remover este animal?')) {
              window.location.href = 'remover_animal.php?id=' + animalId + '&propriedade=<?php echo $propId; ?>';
          }
      });

      $(document).on('click', '.btn-editar', function(e) {
          e.preventDefault();
          const animalId = $(this).data('animal-id');
          const modalVisualizar = $('#modalVisualizar' + animalId);
          
          modalVisualizar.modal('hide');
          
          modalVisualizar.on('hidden.bs.modal', function() {
              const animal = animaisData[animalId];
              if (animal) {
                  $('#animal_id').val(animalId);
                  $('#inputIdentificadorEdit').val(animal.identificador);
                  $('#inputPeriodoEdit').val(animal.periodo);
                  $('#inputGenitorEdit').val(animal.genitor);
                  $('#inputRacaEdit').val(animal.raca);
                  $('#datepickerEditar').val(animal.nascimento);
                  $('#observacaoEditar').val(animal.observacao);
                  $('#tituloAnimal').text(animal.identificador);
                  
                  $('#modalEditar').modal('show');
              }
          });
      });

      $('#datepickerAdicionar').datepicker({
          uiLibrary: 'bootstrap5',
          format: 'dd/mm/yyyy'
      });

      $('#datepickerEditar').datepicker({
          uiLibrary: 'bootstrap5',
          format: 'dd/mm/yyyy'
      });

      <?php if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1): ?>
          setTimeout(function() {
              alert('Animal cadastrado com sucesso!');
          }, 100);
      <?php endif; ?>

      <?php if (isset($_GET['editado']) && $_GET['editado'] == 1): ?>
          setTimeout(function() {
              alert('Animal editado com sucesso!');
          }, 100);
      <?php endif; ?>

      <?php if (isset($_GET['removido']) && $_GET['removido'] == 1): ?>
          setTimeout(function() {
              alert('Animal removido com sucesso!');
          }, 100);
      <?php endif; ?>

      <?php if (isset($_GET['erro']) && $_GET['erro'] == 1): ?>
          setTimeout(function() {
              alert('Erro ao remover animal!');
          }, 100);
      <?php endif; ?>
  });
  </script>

</body>

</html>