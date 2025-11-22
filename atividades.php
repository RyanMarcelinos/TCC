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

// Buscar dados da propriedade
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

// Parâmetros de filtro
$tipoFiltro = isset($_GET['tipo']) ? $_GET['tipo'] : 'todos';
$dataInicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : '';
$dataFim = isset($_GET['data_fim']) ? $_GET['data_fim'] : '';
$animalFiltro = isset($_GET['animal']) ? (int)$_GET['animal'] : 0;

// Construir consulta de atividades
$whereConditions = ['a.COD_PROPRIEDADE = :propId'];
$params = ['propId' => $propId];

// Aplicar filtros
if ($tipoFiltro !== 'todos') {
    $whereConditions[] = 'a.tipo = :tipo';
    $params['tipo'] = $tipoFiltro;
}

if (!empty($dataInicio)) {
    $whereConditions[] = 'a.data_registro >= :dataInicio';
    $params['dataInicio'] = $dataInicio . ' 00:00:00';
}

if (!empty($dataFim)) {
    $whereConditions[] = 'a.data_registro <= :dataFim';
    $params['dataFim'] = $dataFim . ' 23:59:59';
}

if ($animalFiltro > 0) {
    $whereConditions[] = 'a.animal_id = :animalId';
    $params['animalId'] = $animalFiltro;
}

$whereClause = implode(' AND ', $whereConditions);

$sql = "
    (SELECT 
        'LEITE' as tipo,
        CONCAT('Produção de ', QUANTIDADE_LEITE, 'L registrada') as descricao,
        DATA_LEITE as data_registro,
        NULL as animal_id,
        NULL as animal_nome,
        ID_LEITE as registro_id
    FROM tbleite 
    WHERE $whereClause)
    
    UNION ALL
    
    (SELECT 
        'ANIMAL' as tipo,
        CONCAT('Animal ', IDENTIFICADOR_ANI, ' cadastrado') as descricao,
        NOW() as data_registro,
        ID_ANIMAL as animal_id,
        IDENTIFICADOR_ANI as animal_nome,
        ID_ANIMAL as registro_id
    FROM tbanimais 
    WHERE $whereClause)
    
    UNION ALL
    
    (SELECT 
        'REPRODUCAO' as tipo,
        CASE 
            WHEN d.PARICAO IS NOT NULL THEN CONCAT('Parto registrado - Animal ', a.IDENTIFICADOR_ANI)
            WHEN d.COBERTURA IS NOT NULL THEN CONCAT('Cobertura/Inseminação registrada - Animal ', a.IDENTIFICADOR_ANI)
            WHEN d.PALPACAO IS NOT NULL THEN CONCAT('Palpação ', d.DIAGNOSTICO_PALPACAO, ' registrada - Animal ', a.IDENTIFICADOR_ANI)
            WHEN d.CIO_OBSERVADO IS NOT NULL THEN CONCAT('Cio observado - Animal ', a.IDENTIFICADOR_ANI)
            WHEN d.SECAGEM IS NOT NULL THEN CONCAT('Secagem registrada - Animal ', a.IDENTIFICADOR_ANI)
            WHEN d.ABORTO IS NOT NULL THEN CONCAT('Aborto registrado - Animal ', a.IDENTIFICADOR_ANI)
            ELSE CONCAT('Evento reprodutivo - Animal ', a.IDENTIFICADOR_ANI)
        END as descricao,
        COALESCE(d.PARICAO, d.COBERTURA, d.PALPACAO, d.CIO_OBSERVADO, d.SECAGEM, d.ABORTO, NOW()) as data_registro,
        a.ID_ANIMAL as animal_id,
        a.IDENTIFICADOR_ANI as animal_nome,
        d.ID_DATAS as registro_id
    FROM tbdatas d
    INNER JOIN tbanimais a ON d.COD_ANIMAL = a.ID_ANIMAL
    WHERE a.COD_PROPRIEDADE = :propId2 AND (
        d.PARICAO IS NOT NULL OR 
        d.COBERTURA IS NOT NULL OR 
        d.PALPACAO IS NOT NULL OR 
        d.CIO_OBSERVADO IS NOT NULL OR 
        d.SECAGEM IS NOT NULL OR 
        d.ABORTO IS NOT NULL
    ))
    
    UNION ALL
    
    (SELECT 
        'NOTA' as tipo,
        CONCAT('Nota \"', COALESCE(TITULO_NOTA, 'Sem título'), '\" criada') as descricao,
        DATA_NOTA as data_registro,
        NULL as animal_id,
        NULL as animal_nome,
        ID_NOTA as registro_id
    FROM tbnotas 
    WHERE COD_PROPRIEDADE = :propId3)
    
    ORDER BY data_registro DESC
";

// Adicionar parâmetros extras para as diferentes partes da consulta
$params['propId2'] = $propId;
$params['propId3'] = $propId;

$stmtAtividades = $pdo->prepare($sql);
$stmtAtividades->execute($params);
$atividades = $stmtAtividades->fetchAll();

// Buscar animais para filtro
$stmtAnimais = $pdo->prepare('
    SELECT ID_ANIMAL, IDENTIFICADOR_ANI 
    FROM tbanimais 
    WHERE COD_PROPRIEDADE = ? 
    ORDER BY IDENTIFICADOR_ANI
');
$stmtAnimais->execute([$propId]);
$animais = $stmtAnimais->fetchAll();

// Estatísticas
$totalAtividades = count($atividades);
$atividadesHoje = 0;
$atividadesSemana = 0;

$hoje = date('Y-m-d');
$semanaPassada = date('Y-m-d', strtotime('-7 days'));

foreach ($atividades as $atividade) {
    $dataAtividade = date('Y-m-d', strtotime($atividade['data_registro']));
    if ($dataAtividade === $hoje) {
        $atividadesHoje++;
    }
    if ($dataAtividade >= $semanaPassada) {
        $atividadesSemana++;
    }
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

function obterIconeTipo($tipo) {
    $icones = [
        'LEITE' => 'fa-bottle-droplet',
        'ANIMAL' => 'fa-cow',
        'REPRODUCAO' => 'fa-heart',
        'NOTA' => 'fa-note-sticky'
    ];
    return $icones[$tipo] ?? 'fa-circle';
}

function obterCorTipo($tipo) {
    $cores = [
        'LEITE' => '#3b82f6',
        'ANIMAL' => '#10b981',
        'REPRODUCAO' => '#ef4444',
        'NOTA' => '#f59e0b'
    ];
    return $cores[$tipo] ?? '#6b7280';
}

function obterBadgeTipo($tipo) {
    $textos = [
        'LEITE' => 'Produção',
        'ANIMAL' => 'Animal',
        'REPRODUCAO' => 'Reprodução',
        'NOTA' => 'Nota'
    ];
    return $textos[$tipo] ?? 'Outro';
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

  <link rel="stylesheet" href="private/css/menu.css">
  <title>Histórico de Atividades</title>
  <style>
    .atividades-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 20px;
    }
    
    .page-title {
      text-align: center;
      font-weight: 700;
      margin-bottom: 2rem;
      color: #2d3748;
      border-bottom: 2px solid #4f46e5;
      padding-bottom: 15px;
    }
    
    .stats-card {
      background: white;
      border-radius: 12px;
      padding: 20px;
      text-align: center;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      transition: transform 0.3s ease;
      border-top: 4px solid #4f46e5;
      margin-bottom: 20px;
    }
    
    .stats-card:hover {
      transform: translateY(-5px);
    }
    
    .stats-number {
      font-size: 2rem;
      font-weight: 700;
      color: #4f46e5;
      margin-bottom: 5px;
    }
    
    .stats-label {
      color: #6b7280;
      font-size: 0.9rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    
    .filtros-card {
      background: white;
      border-radius: 12px;
      padding: 25px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.05);
      margin-bottom: 25px;
    }
    
    .atividade-item {
      background: white;
      border-radius: 12px;
      padding: 20px;
      margin-bottom: 15px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.05);
      border-left: 4px solid;
      transition: all 0.3s ease;
      position: relative;
    }
    
    .atividade-item:hover {
      transform: translateX(5px);
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .badge-tipo {
      position: absolute;
      top: 15px;
      right: 15px;
      font-size: 0.7rem;
      padding: 4px 8px;
    }
    
    .atividade-icone {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 15px;
      color: white;
      font-size: 1.2rem;
    }
    
    .atividade-data {
      color: #6b7280;
      font-size: 0.85rem;
      margin-top: 5px;
    }
    
    .atividade-animal {
      background: #f3f4f6;
      padding: 2px 8px;
      border-radius: 12px;
      font-size: 0.8rem;
      color: #4b5563;
      margin-left: 10px;
    }
    
    .sem-atividades {
      text-align: center;
      padding: 60px 20px;
      color: #9ca3af;
    }
    
    .sem-atividades i {
      font-size: 4rem;
      margin-bottom: 20px;
      color: #d1d5db;
    }
    
    .paginacao {
      justify-content: center;
      margin-top: 30px;
    }
    
    .btn-filtro {
      margin: 2px;
    }
    
    .btn-filtro.active {
      background-color: #4f46e5;
      border-color: #4f46e5;
      color: white;
    }
    
    @media (max-width: 768px) {
      .atividade-item {
        padding: 15px;
      }
      
      .atividade-icone {
        width: 35px;
        height: 35px;
        font-size: 1rem;
        margin-right: 10px;
      }
      
      .stats-card {
        padding: 15px;
      }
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
        
        <li class="side-item active">
          <a href="historico_atividades.php?id=<?php echo urlencode($propId); ?>">
            <i class="fas fa-history"></i>
            <span class="item-description">
              Histórico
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
    <div class="atividades-container">
      <h1 class="page-title">
        <i class="fas fa-history me-2"></i>Histórico de Atividades
      </h1>
      
      <!-- Estatísticas -->
      <div class="row mb-4">
        <div class="col-md-4">
          <div class="stats-card">
            <div class="stats-number"><?php echo $totalAtividades; ?></div>
            <div class="stats-label">Total de Atividades</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="stats-card">
            <div class="stats-number"><?php echo $atividadesHoje; ?></div>
            <div class="stats-label">Atividades Hoje</div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="stats-card">
            <div class="stats-number"><?php echo $atividadesSemana; ?></div>
            <div class="stats-label">Últimos 7 Dias</div>
          </div>
        </div>
      </div>
      
      <!-- Filtros -->
      <div class="filtros-card">
        <h5 class="mb-3"><i class="fas fa-filter me-2"></i>Filtrar Atividades</h5>
        <form method="GET" action="">
          <input type="hidden" name="id" value="<?php echo $propId; ?>">
          
          <div class="row g-3">
            <div class="col-md-3">
              <label class="form-label">Tipo de Atividade</label>
              <select class="form-control" name="tipo">
                <option value="todos" <?php echo $tipoFiltro === 'todos' ? 'selected' : ''; ?>>Todos os Tipos</option>
                <option value="LEITE" <?php echo $tipoFiltro === 'LEITE' ? 'selected' : ''; ?>>Produção de Leite</option>
                <option value="ANIMAL" <?php echo $tipoFiltro === 'ANIMAL' ? 'selected' : ''; ?>>Animais</option>
                <option value="REPRODUCAO" <?php echo $tipoFiltro === 'REPRODUCAO' ? 'selected' : ''; ?>>Reprodução</option>
                <option value="NOTA" <?php echo $tipoFiltro === 'NOTA' ? 'selected' : ''; ?>>Notas</option>
              </select>
            </div>
            
            <div class="col-md-3">
              <label class="form-label">Animal</label>
              <select class="form-control" name="animal">
                <option value="0">Todos os Animais</option>
                <?php foreach ($animais as $animal): ?>
                  <option value="<?php echo $animal['ID_ANIMAL']; ?>" 
                    <?php echo $animalFiltro === $animal['ID_ANIMAL'] ? 'selected' : ''; ?>>
                    <?php echo h($animal['IDENTIFICADOR_ANI']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            
            <div class="col-md-3">
              <label class="form-label">Data Início</label>
              <input type="date" class="form-control" name="data_inicio" value="<?php echo h($dataInicio); ?>">
            </div>
            
            <div class="col-md-3">
              <label class="form-label">Data Fim</label>
              <input type="date" class="form-control" name="data_fim" value="<?php echo h($dataFim); ?>">
            </div>
          </div>
          
          <div class="row mt-3">
            <div class="col-12 d-flex justify-content-between">
              <div>
                <button type="submit" class="btn btn-primary">
                  <i class="fas fa-search me-2"></i>Aplicar Filtros
                </button>
                <a href="historico_atividades.php?id=<?php echo $propId; ?>" class="btn btn-outline-secondary">
                  <i class="fas fa-times me-2"></i>Limpar
                </a>
              </div>
              <div>
                <span class="text-muted">
                  <?php echo count($atividades); ?> atividade(s) encontrada(s)
                </span>
              </div>
            </div>
          </div>
        </form>
      </div>
      
      <!-- Lista de Atividades -->
      <div class="card">
        <div class="card-header bg-light d-flex justify-content-between align-items-center">
          <h5 class="mb-0"><i class="fas fa-list me-2"></i>Atividades Registradas</h5>
          <div class="btn-group btn-group-sm">
            <a href="?id=<?php echo $propId; ?>&tipo=todos" 
               class="btn btn-filtro <?php echo $tipoFiltro === 'todos' ? 'active btn-primary' : 'btn-outline-primary'; ?>">
              Todos
            </a>
            <a href="?id=<?php echo $propId; ?>&tipo=LEITE" 
               class="btn btn-filtro <?php echo $tipoFiltro === 'LEITE' ? 'active btn-primary' : 'btn-outline-primary'; ?>">
              Leite
            </a>
            <a href="?id=<?php echo $propId; ?>&tipo=ANIMAL" 
               class="btn btn-filtro <?php echo $tipoFiltro === 'ANIMAL' ? 'active btn-primary' : 'btn-outline-primary'; ?>">
              Animais
            </a>
            <a href="?id=<?php echo $propId; ?>&tipo=REPRODUCAO" 
               class="btn btn-filtro <?php echo $tipoFiltro === 'REPRODUCAO' ? 'active btn-primary' : 'btn-outline-primary'; ?>">
              Reprodução
            </a>
            <a href="?id=<?php echo $propId; ?>&tipo=NOTA" 
               class="btn btn-filtro <?php echo $tipoFiltro === 'NOTA' ? 'active btn-primary' : 'btn-outline-primary'; ?>">
              Notas
            </a>
          </div>
        </div>
        
        <div class="card-body p-0">
          <?php if (empty($atividades)): ?>
            <div class="sem-atividades">
              <i class="fas fa-inbox"></i>
              <h4>Nenhuma atividade encontrada</h4>
              <p>Não foram encontradas atividades com os filtros aplicados.</p>
              <a href="historico_atividades.php?id=<?php echo $propId; ?>" class="btn btn-primary mt-2">
                <i class="fas fa-refresh me-2"></i>Ver Todas as Atividades
              </a>
            </div>
          <?php else: ?>
            <div class="list-group list-group-flush">
              <?php 
              $dataAnterior = null;
              foreach ($atividades as $atividade): 
                $dataAtual = date('Y-m-d', strtotime($atividade['data_registro']));
                
                // Mostrar cabeçalho de data quando mudar
                if ($dataAtual !== $dataAnterior):
                  $dataAnterior = $dataAtual;
              ?>
                <div class="list-group-item bg-light py-2">
                  <strong class="text-primary">
                    <i class="fas fa-calendar-day me-2"></i>
                    <?php echo formatarData($atividade['data_registro']); ?>
                  </strong>
                </div>
              <?php endif; ?>
              
              <div class="list-group-item atividade-item" 
                   style="border-left-color: <?php echo obterCorTipo($atividade['tipo']); ?>;">
                <div class="d-flex align-items-start">
                  <div class="atividade-icone" style="background-color: <?php echo obterCorTipo($atividade['tipo']); ?>;">
                    <i class="fas <?php echo obterIconeTipo($atividade['tipo']); ?>"></i>
                  </div>
                  
                  <div class="flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start">
                      <div>
                        <h6 class="mb-1"><?php echo h($atividade['descricao']); ?></h6>
                        <?php if (!empty($atividade['animal_nome'])): ?>
                          <span class="atividade-animal">
                            <i class="fas fa-cow me-1"></i><?php echo h($atividade['animal_nome']); ?>
                          </span>
                        <?php endif; ?>
                      </div>
                      <span class="badge badge-tipo" style="background-color: <?php echo obterCorTipo($atividade['tipo']); ?>;">
                        <?php echo obterBadgeTipo($atividade['tipo']); ?>
                      </span>
                    </div>
                    
                    <div class="atividade-data">
                      <i class="fas fa-clock me-1"></i>
                      <?php echo formatarDataHora($atividade['data_registro']); ?>
                    </div>
                  </div>
                </div>
              </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
      
      <!-- Paginação (se necessário no futuro) -->
      <!-- <nav aria-label="Navegação de páginas" class="mt-4">
        <ul class="pagination paginacao">
          <li class="page-item disabled">
            <a class="page-link" href="#" tabindex="-1" aria-disabled="true">Anterior</a>
          </li>
          <li class="page-item active"><a class="page-link" href="#">1</a></li>
          <li class="page-item"><a class="page-link" href="#">2</a></li>
          <li class="page-item"><a class="page-link" href="#">3</a></li>
          <li class="page-item">
            <a class="page-link" href="#">Próxima</a>
          </li>
        </ul>
      </nav> -->
    </div>
  </main>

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
    
    // Adicionar validação de datas no formulário
    document.addEventListener('DOMContentLoaded', function() {
      const form = document.querySelector('form');
      const dataInicio = document.querySelector('input[name="data_inicio"]');
      const dataFim = document.querySelector('input[name="data_fim"]');
      
      form.addEventListener('submit', function(e) {
        if (dataInicio.value && dataFim.value && dataInicio.value > dataFim.value) {
          e.preventDefault();
          alert('A data de início não pode ser maior que a data de fim!');
          dataInicio.focus();
        }
      });
    });
  </script>
</body>

</html>