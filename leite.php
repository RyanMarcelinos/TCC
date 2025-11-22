<?php
session_start();
if (empty($_SESSION['user_id'])) {
  header('Location: /index.html');
  exit;
}
require_once __DIR__ . '/private/php/conexao.php';

date_default_timezone_set('America/Sao_Paulo');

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar_leite'])) {
    $quantidade = (float) $_POST['quantidade'];
    $data_leite = $_POST['data_leite'];
    
    if (!empty($data_leite)) {
        $data_leite = $data_leite . ' ' . date('H:i:s');
    } else {
        $data_leite = date('Y-m-d H:i:s');
    }
    
    try {
        $stmtInsert = $pdo->prepare("
            INSERT INTO tbleite 
            (QUANTIDADE_LEITE, DATA_LEITE, COD_PROPRIEDADE) 
            VALUES (?, ?, ?)
        ");
        $stmtInsert->execute([$quantidade, $data_leite, $propId]);
        
        header("Location: leite.php?id=$propId&sucesso=1");
        exit;
    } catch (PDOException $e) {
        $erro = "Erro ao cadastrar produção: " . $e->getMessage();
    }
}

if (isset($_GET['excluir'])) {
    $leiteId = (int) $_GET['excluir'];
    
    try {
        $stmtDelete = $pdo->prepare("
            DELETE FROM tbleite 
            WHERE ID_LEITE = ? AND COD_PROPRIEDADE = ?
        ");
        $stmtDelete->execute([$leiteId, $propId]);
        
        header("Location: leite.php?id=$propId&excluido=1");
        exit;
    } catch (PDOException $e) {
        $erro = "Erro ao excluir produção: " . $e->getMessage();
    }
}

$stmtHoje = $pdo->prepare("
    SELECT COALESCE(SUM(QUANTIDADE_LEITE), 0) as total 
    FROM tbleite 
    WHERE COD_PROPRIEDADE = ? AND DATE(DATA_LEITE) = CURDATE()
");
$stmtHoje->execute([$propId]);
$producaoHoje = $stmtHoje->fetch()['total'];

// Produção da semana atual
$stmtSemana = $pdo->prepare("
    SELECT COALESCE(SUM(QUANTIDADE_LEITE), 0) as total 
    FROM tbleite 
    WHERE COD_PROPRIEDADE = ? AND YEARWEEK(DATA_LEITE, 1) = YEARWEEK(CURDATE(), 1)
");
$stmtSemana->execute([$propId]);
$producaoSemanal = $stmtSemana->fetch()['total'];

// Produção do mês atual
$stmtMes = $pdo->prepare("
    SELECT COALESCE(SUM(QUANTIDADE_LEITE), 0) as total 
    FROM tbleite 
    WHERE COD_PROPRIEDADE = ? AND MONTH(DATA_LEITE) = MONTH(CURDATE()) AND YEAR(DATA_LEITE) = YEAR(CURDATE())
");
$stmtMes->execute([$propId]);
$producaoMensal = $stmtMes->fetch()['total'];

// Produção do ano atual
$stmtAno = $pdo->prepare("
    SELECT COALESCE(SUM(QUANTIDADE_LEITE), 0) as total 
    FROM tbleite 
    WHERE COD_PROPRIEDADE = ? AND YEAR(DATA_LEITE) = YEAR(CURDATE())
");
$stmtAno->execute([$propId]);
$producaoAnual = $stmtAno->fetch()['total'];

// Médias
$stmtAnimaisCount = $pdo->prepare("
    SELECT COUNT(*) as total_animais 
    FROM tbanimais 
    WHERE COD_PROPRIEDADE = ?
");
$stmtAnimaisCount->execute([$propId]);
$totalAnimais = $stmtAnimaisCount->fetch()['total_animais'];

$stmtMediaDiaria = $pdo->prepare("
    SELECT COALESCE(AVG(quantidade_dia), 0) as media_diaria
    FROM (
        SELECT DATE(DATA_LEITE) as data_dia, SUM(QUANTIDADE_LEITE) as quantidade_dia
        FROM tbleite 
        WHERE COD_PROPRIEDADE = ? AND DATA_LEITE >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(DATA_LEITE)
    ) as dias
");
$stmtMediaDiaria->execute([$propId]);
$mediaDiaria = $stmtMediaDiaria->fetch()['media_diaria'];

$stmtMediaSemanal = $pdo->prepare("
    SELECT COALESCE(AVG(quantidade_semana), 0) as media_semanal
    FROM (
        SELECT YEARWEEK(DATA_LEITE, 1) as semana, SUM(QUANTIDADE_LEITE) as quantidade_semana
        FROM tbleite 
        WHERE COD_PROPRIEDADE = ? AND DATA_LEITE >= DATE_SUB(CURDATE(), INTERVAL 4 WEEK)
        GROUP BY YEARWEEK(DATA_LEITE, 1)
    ) as semanas
");
$stmtMediaSemanal->execute([$propId]);
$mediaSemanal = $stmtMediaSemanal->fetch()['media_semanal'];

$stmtMediaMensal = $pdo->prepare("
    SELECT COALESCE(AVG(quantidade_mes), 0) as media_mensal
    FROM (
        SELECT YEAR(DATA_LEITE) as ano, MONTH(DATA_LEITE) as mes, SUM(QUANTIDADE_LEITE) as quantidade_mes
        FROM tbleite 
        WHERE COD_PROPRIEDADE = ? AND DATA_LEITE >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY YEAR(DATA_LEITE), MONTH(DATA_LEITE)
    ) as meses
");
$stmtMediaMensal->execute([$propId]);
$mediaMensal = $stmtMediaMensal->fetch()['media_mensal'];

$mediaAnimal = $totalAnimais > 0 ? $producaoMensal / $totalAnimais : 0;

// Produções recentes
$stmtRecentes = $pdo->prepare("
    SELECT ID_LEITE, QUANTIDADE_LEITE, DATA_LEITE 
    FROM tbleite 
    WHERE COD_PROPRIEDADE = ? 
    ORDER BY DATA_LEITE DESC 
    LIMIT 5
");
$stmtRecentes->execute([$propId]);
$producoesRecentes = $stmtRecentes->fetchAll();

// Dados para gráficos
$tipoGrafico = isset($_GET['grafico']) ? $_GET['grafico'] : 'semanal';

if ($tipoGrafico == 'semanal') {
    $stmtGrafico = $pdo->prepare("
        SELECT 
            DATE(DATA_LEITE) as data,
            DAYNAME(DATA_LEITE) as dia_semana,
            DAYOFWEEK(DATA_LEITE) as num_dia,
            COALESCE(SUM(QUANTIDADE_LEITE), 0) as total
        FROM tbleite 
        WHERE COD_PROPRIEDADE = ? AND DATA_LEITE >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(DATA_LEITE), DAYOFWEEK(DATA_LEITE), DAYNAME(DATA_LEITE)
        ORDER BY data
    ");
    $stmtGrafico->execute([$propId]);
    $dadosGrafico = $stmtGrafico->fetchAll();
    
    $labels = [];
    $dados = [];
    $diasSemana = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
    
    for ($i = 6; $i >= 0; $i--) {
        $data = date('Y-m-d', strtotime("-$i days"));
        $labels[] = $diasSemana[date('w', strtotime($data))] . ' (' . date('d/m', strtotime($data)) . ')';
        $dados[$data] = 0;
    }
    
    foreach ($dadosGrafico as $dado) {
        $dados[$dado['data']] = (float) $dado['total'];
    }
    
    $graficoLabels = $labels;
    $graficoDados = array_values($dados);
    $graficoTitulo = 'Produção dos Últimos 7 Dias';
}

elseif ($tipoGrafico == 'mensal') {
    $stmtGrafico = $pdo->prepare("
        SELECT 
            DATE(DATA_LEITE) as data,
            COALESCE(SUM(QUANTIDADE_LEITE), 0) as total
        FROM tbleite 
        WHERE COD_PROPRIEDADE = ? AND DATA_LEITE >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(DATA_LEITE)
        ORDER BY data
    ");
    $stmtGrafico->execute([$propId]);
    $dadosGrafico = $stmtGrafico->fetchAll();
    
    $labels = [];
    $dados = [];
    
    for ($i = 29; $i >= 0; $i--) {
        $data = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('d/m', strtotime($data));
        $dados[$data] = 0;
    }
    
    foreach ($dadosGrafico as $dado) {
        $dados[$dado['data']] = (float) $dado['total'];
    }
    
    $graficoLabels = $labels;
    $graficoDados = array_values($dados);
    $graficoTitulo = 'Produção dos Últimos 30 Dias';
}

elseif ($tipoGrafico == 'anual') {
    $stmtGrafico = $pdo->prepare("
        SELECT 
            YEAR(DATA_LEITE) as ano,
            MONTH(DATA_LEITE) as mes,
            MONTHNAME(DATA_LEITE) as nome_mes,
            COALESCE(SUM(QUANTIDADE_LEITE), 0) as total
        FROM tbleite 
        WHERE COD_PROPRIEDADE = ? AND DATA_LEITE >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        GROUP BY YEAR(DATA_LEITE), MONTH(DATA_LEITE), MONTHNAME(DATA_LEITE)
        ORDER BY ano, mes
    ");
    $stmtGrafico->execute([$propId]);
    $dadosGrafico = $stmtGrafico->fetchAll();
    
    $labels = [];
    $dados = [];
    $meses = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
    
    for ($i = 11; $i >= 0; $i--) {
        $data = date('Y-m', strtotime("-$i months"));
        $mesNum = date('n', strtotime($data));
        $labels[] = $meses[$mesNum - 1] . '/' . date('y', strtotime($data));
        $dados[$data] = 0;
    }
    
    foreach ($dadosGrafico as $dado) {
        $chave = $dado['ano'] . '-' . str_pad($dado['mes'], 2, '0', STR_PAD_LEFT);
        $dados[$chave] = (float) $dado['total'];
    }
    
    $graficoLabels = $labels;
    $graficoDados = array_values($dados);
    $graficoTitulo = 'Produção dos Últimos 12 Meses';
}

function h($s)
{
  return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function formatarData($data) {
    if (empty($data)) return '';
    return date('d/m/Y', strtotime($data));
}

function formatarDataHora($data) {
    if (empty($data)) return '';
    return date('d/m/Y H:i', strtotime($data));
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
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <link rel="stylesheet" href="private/css/leite.css">
  <link rel="stylesheet" href="private/css/menu.css">
  <title>Leite</title>
  <style>
    .stat-card {
      transition: transform 0.3s ease;
      min-height: 120px;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }
    .stat-card:hover {
      transform: translateY(-5px);
    }
    .chart-container {
      height: 400px;
    }
    .list-group-item {
      border: none;
      border-bottom: 1px solid #e9ecef !important;
    }
    .list-group-item:last-child {
      border-bottom: none !important;
    }
    .card-header {
      font-weight: 600;
    }
    .btn-grafico {
      margin: 2px;
    }
    .btn-grafico.active {
      background-color: #4f46e5;
      border-color: #4f46e5;
      color: white;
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
        <li class="side-item active">
          <a href="leite.php?id=<?php echo urlencode($propId); ?>">
            <i class="fa-solid fa-bottle-droplet"></i>
            <span class="item-description">
              Leite
            </span>
          </a>
        </li>

        <li class="side-item">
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
    <h1 class="titulo" style="font-weight: 640;">Controle de Produção de Leite</h1>

    <?php if (isset($erro)): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo h($erro); ?>
        <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        Produção cadastrada com sucesso!
        <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['excluido']) && $_GET['excluido'] == 1): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        Produção excluída com sucesso!
        <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    <?php endif; ?>

    <!-- Seção de Cadastro de Produção -->
    <div class="card mb-4">
      <div class="card-header bg-primary text-white">
        <h3 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Registrar Produção</h3>
      </div>
      <div class="card-body">
        <form method="POST" action="">
          <input type="hidden" name="cadastrar_leite" value="1">
          <div id="containerform" class="row g-3 align-items-end">
            <div class="col-md-4">
              <label for="inputQUANTIDADE_LEITE" class="form-label">Quantidade (litros)</label>
              <input type="number" step="0.1" class="form-control" id="inputQUANTIDADE_LEITE" name="quantidade" placeholder="Ex: 12.5" required min="0">
            </div>
            <div class="col-md-4">
              <label for="data_producao" class="form-label">Data da Produção</label>
              <input type="date" class="form-control" id="data_producao" name="data_leite" required 
                     value="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="col-md-4">
              <button type="submit" class="btn btn-success w-100">
                <i class="fas fa-save me-2"></i>Adicionar
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Seção de Relatórios -->
    <div class="card">
      <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
        <h3 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Relatórios de Produção</h3>
        <div class="btn-group">
          <a href="?id=<?php echo $propId; ?>&grafico=semanal" 
             class="btn btn-sm btn-grafico <?php echo $tipoGrafico == 'semanal' ? 'active btn-primary' : 'btn-outline-primary'; ?>">
            Semanal
          </a>
          <a href="?id=<?php echo $propId; ?>&grafico=mensal" 
             class="btn btn-sm btn-grafico <?php echo $tipoGrafico == 'mensal' ? 'active btn-primary' : 'btn-outline-primary'; ?>">
            Mensal
          </a>
          <a href="?id=<?php echo $propId; ?>&grafico=anual" 
             class="btn btn-sm btn-grafico <?php echo $tipoGrafico == 'anual' ? 'active btn-primary' : 'btn-outline-primary'; ?>">
            Anual
          </a>
        </div>
      </div>
      <div class="card-body">
        <!-- Produção Total -->
        <div class="row mb-4">
          <div class="col-md-3">
            <div class="stat-card bg-light p-3 rounded text-center">
              <h4 class="text-primary"><?php echo number_format($producaoHoje, 1); ?> L</h4>
              <p class="mb-0">Produção Hoje</p>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card bg-light p-3 rounded text-center">
              <h4 class="text-success"><?php echo number_format($producaoSemanal, 1); ?> L</h4>
              <p class="mb-0">Produção Semanal</p>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card bg-light p-3 rounded text-center">
              <h4 class="text-warning"><?php echo number_format($producaoMensal, 1); ?> L</h4>
              <p class="mb-0">Produção Mensal</p>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card bg-light p-3 rounded text-center">
              <h4 class="text-danger"><?php echo number_format($producaoAnual, 1); ?> L</h4>
              <p class="mb-0">Produção Anual</p>
            </div>
          </div>
        </div>

        <!-- Médias -->
        <div class="row mb-4">
          <div class="col-md-3">
            <div class="stat-card bg-light p-3 rounded text-center">
              <h4 class="text-info"><?php echo number_format($mediaDiaria, 1); ?> L</h4>
              <p class="mb-0">Média Diária (30 dias)</p>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card bg-light p-3 rounded text-center">
              <h4 class="text-info"><?php echo number_format($mediaSemanal, 1); ?> L</h4>
              <p class="mb-0">Média Semanal (4 semanas)</p>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card bg-light p-3 rounded text-center">
              <h4 class="text-info"><?php echo number_format($mediaMensal, 1); ?> L</h4>
              <p class="mb-0">Média Mensal (12 meses)</p>
            </div>
          </div>
          <div class="col-md-3">
            <div class="stat-card bg-light p-3 rounded text-center">
              <h4 class="text-info"><?php echo number_format($mediaAnimal, 1); ?> L</h4>
              <p class="mb-0">Média por Animal</p>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-8">
            <div class="chart-container bg-light p-3 rounded">
              <canvas id="productionChart"></canvas>
            </div>
          </div>
          <div class="col-md-4">
            <div class="recent-production bg-light p-3 rounded h-100">
              <h5 class="border-bottom pb-2">Produções Recentes</h5>
              <div class="list-group list-group-flush">
                <?php if (empty($producoesRecentes)): ?>
                  <div class="list-group-item text-center text-muted">
                    Nenhuma produção registrada
                  </div>
                <?php else: ?>
                  <?php foreach ($producoesRecentes as $producao): ?>
                    <div class="list-group-item d-flex justify-content-between align-items-center">
                      <div>
                        <h6 class="mb-0"><?php echo formatarData($producao['DATA_LEITE']); ?></h6>
                        <small class="text-muted"><?php echo date('H:i', strtotime($producao['DATA_LEITE'])); ?></small>
                      </div>
                      <div>
                        <span class="badge bg-primary rounded-pill me-2"><?php echo number_format($producao['QUANTIDADE_LEITE'], 1); ?> L</span>
                        <a href="leite.php?id=<?php echo $propId; ?>&excluir=<?php echo $producao['ID_LEITE']; ?>" 
                           class="btn btn-sm btn-outline-danger" 
                           onclick="return confirm('Tem certeza que deseja excluir esta produção?')">
                          <i class="fas fa-trash"></i>
                        </a>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
  <script>
    function sairDoSistema() {
    if (confirm('Tem certeza que deseja sair do sistema?')) {
        window.location.href = 'logout.php';
    }
    return false;
    }
    document.addEventListener('DOMContentLoaded', function () {
      const ctx = document.getElementById('productionChart').getContext('2d');
      const productionChart = new Chart(ctx, {
        type: 'line',
        data: {
          labels: <?php echo json_encode($graficoLabels); ?>,
          datasets: [{
            label: 'Produção de Leite (L)',
            data: <?php echo json_encode($graficoDados); ?>,
            borderColor: '#4f46e5',
            backgroundColor: 'rgba(79, 70, 229, 0.1)',
            borderWidth: 2,
            tension: 0.4,
            fill: true
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              position: 'top',
            },
            title: {
              display: true,
              text: '<?php echo $graficoTitulo; ?>'
            }
          },
          scales: {
            y: {
              beginAtZero: true,
              title: {
                display: true,
                text: 'Litros'
              }
            },
            x: {
              ticks: {
                maxRotation: 45,
                minRotation: 45
              }
            }
          }
        }
      });
    });

  </script>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.3/umd/popper.min.js"
    integrity="sha384-ZMP7rVo3mIykV+2+9J3UJ46jBk0WLaUAdn689aCwoqbBJiSnjAK/l8WvCWPIPm49"
    crossorigin="anonymous"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/js/bootstrap.min.js"
    integrity="sha384-ChfqqxuZUCnJSK3+MXmPNIyE6ZbWh2IMqE241rYiqJxyMiZ6OW/JmZQ5stwEULTy"
    crossorigin="anonymous"></script>
  <script src="private/js/menu.js"></script>

</body>

</html>