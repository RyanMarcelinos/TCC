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

// Buscar configurações da roda reprodutiva
$stmtConfig = $pdo->prepare('
    SELECT * FROM tbroda_config 
    WHERE COD_PROPRIEDADE = :propId 
    LIMIT 1
');
$stmtConfig->execute(['propId' => $propId]);
$config = $stmtConfig->fetch();

// Se não existir configuração, criar uma padrão
if (!$config) {
    $stmtInsertConfig = $pdo->prepare('
        INSERT INTO tbroda_config 
        (COD_PROPRIEDADE, DIAS_VOLUNTARIOS, DIAS_COBERTURA, DIAS_GESTACAO, DIAS_SECAGEM) 
        VALUES (?, 30, 60, 282, 60)
    ');
    $stmtInsertConfig->execute([$propId]);
    
    $stmtConfig->execute(['propId' => $propId]);
    $config = $stmtConfig->fetch();
}

// Buscar animais da propriedade
$stmtAnimais = $pdo->prepare('
    SELECT a.*, d.* 
    FROM tbanimais a 
    LEFT JOIN tbdatas d ON a.ID_ANIMAL = d.COD_ANIMAL 
    WHERE a.COD_PROPRIEDADE = :propId 
    ORDER BY a.IDENTIFICADOR_ANI
');
$stmtAnimais->execute(['propId' => $propId]);
$animais = $stmtAnimais->fetchAll();

// Processar atualização de configurações
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_config'])) {
    $diasVoluntarios = (int) $_POST['dias_voluntarios'];
    $diasCobertura = (int) $_POST['dias_cobertura'];
    $diasGestacao = (int) $_POST['dias_gestacao'];
    $diasSecagem = (int) $_POST['dias_secagem'];
    
    try {
        $stmtUpdateConfig = $pdo->prepare('
            UPDATE tbroda_config 
            SET DIAS_VOLUNTARIOS = ?, DIAS_COBERTURA = ?, DIAS_GESTACAO = ?, DIAS_SECAGEM = ? 
            WHERE COD_PROPRIEDADE = ?
        ');
        $stmtUpdateConfig->execute([$diasVoluntarios, $diasCobertura, $diasGestacao, $diasSecagem, $propId]);
        
        header("Location: cicloReprodutivo.php?id=$propId&sucesso=1");
        exit;
    } catch (PDOException $e) {
        $erro = "Erro ao atualizar configurações: " . $e->getMessage();
    }
}

// Processar registro de evento reprodutivo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_evento'])) {
    $animalId = (int) $_POST['animal_id'];
    $tipoEvento = $_POST['tipo_evento'];
    $dataEvento = $_POST['data_evento'];
    $diagnostico = $_POST['diagnostico'] ?? null;
    
    // Verificar se já existe registro para este animal
    $stmtVerifica = $pdo->prepare('
        SELECT * FROM tbdatas 
        WHERE COD_ANIMAL = ? 
        LIMIT 1
    ');
    $stmtVerifica->execute([$animalId]);
    $dadosExistentes = $stmtVerifica->fetch();
    
    try {
        if ($dadosExistentes) {
            // Atualizar registro existente
            $sqlUpdate = "UPDATE tbdatas SET ";
            $params = [];
            
            switch ($tipoEvento) {
                case 'cio_observado':
                    $sqlUpdate .= "CIO_OBSERVADO = ?";
                    $params[] = $dataEvento;
                    break;
                case 'cobertura':
                    $sqlUpdate .= "COBERTURA = ?";
                    $params[] = $dataEvento;
                    break;
                case 'palpacao':
                    $sqlUpdate .= "PALPACAO = ?, DIAGNOSTICO_PALPACAO = ?";
                    $params[] = $dataEvento;
                    $params[] = $diagnostico;
                    break;
                case 'paricao':
                    $sqlUpdate .= "PARICAO = ?";
                    $params[] = $dataEvento;
                    break;
                case 'secagem':
                    $sqlUpdate .= "SECAGEM = ?";
                    $params[] = $dataEvento;
                    break;
                case 'aborto':
                    $sqlUpdate .= "ABORTO = ?";
                    $params[] = $dataEvento;
                    break;
            }
            
            $sqlUpdate .= " WHERE COD_ANIMAL = ?";
            $params[] = $animalId;
            
            $stmtUpdate = $pdo->prepare($sqlUpdate);
            $stmtUpdate->execute($params);
        } else {
            // Criar novo registro
            $sqlInsert = "INSERT INTO tbdatas (COD_ANIMAL, ";
            $sqlValues = "VALUES (?, ";
            $params = [$animalId];
            
            switch ($tipoEvento) {
                case 'cio_observado':
                    $sqlInsert .= "CIO_OBSERVADO) ";
                    $sqlValues .= "?)";
                    $params[] = $dataEvento;
                    break;
                case 'cobertura':
                    $sqlInsert .= "COBERTURA) ";
                    $sqlValues .= "?)";
                    $params[] = $dataEvento;
                    break;
                case 'palpacao':
                    $sqlInsert .= "PALPACAO, DIAGNOSTICO_PALPACAO) ";
                    $sqlValues .= "?, ?)";
                    $params[] = $dataEvento;
                    $params[] = $diagnostico;
                    break;
                case 'paricao':
                    $sqlInsert .= "PARICAO) ";
                    $sqlValues .= "?)";
                    $params[] = $dataEvento;
                    break;
                case 'secagem':
                    $sqlInsert .= "SECAGEM) ";
                    $sqlValues .= "?)";
                    $params[] = $dataEvento;
                    break;
                case 'aborto':
                    $sqlInsert .= "ABORTO) ";
                    $sqlValues .= "?)";
                    $params[] = $dataEvento;
                    break;
            }
            
            $stmtInsert = $pdo->prepare($sqlInsert . $sqlValues);
            $stmtInsert->execute($params);
        }
        
        header("Location: cicloReprodutivo.php?id=$propId&evento=1");
        exit;
    } catch (PDOException $e) {
        $erro = "Erro ao registrar evento: " . $e->getMessage();
    }
}

// Configuração do calendário
$mes = isset($_GET['mes']) ? (int)$_GET['mes'] : date('n');
$ano = isset($_GET['ano']) ? (int)$_GET['ano'] : date('Y');

if ($mes < 1) {
    $mes = 12;
    $ano--;
} elseif ($mes > 12) {
    $mes = 1;
    $ano++;
}

$dataReferencia = new DateTime("$ano-$mes-01");
$mesAtual = $dataReferencia->format('n');
$anoAtual = $dataReferencia->format('Y');
$mesNome = $dataReferencia->format('F');
$diasNoMes = $dataReferencia->format('t');
$primeiroDiaSemana = $dataReferencia->format('w'); // 0=Domingo, 1=Segunda, etc.

$mesAnterior = $mes - 1;
$anoAnterior = $ano;
if ($mesAnterior < 1) {
    $mesAnterior = 12;
    $anoAnterior--;
}

$mesProximo = $mes + 1;
$anoProximo = $ano;
if ($mesProximo > 12) {
    $mesProximo = 1;
    $anoProximo++;
}

function h($s)
{
  return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function obterCorEvento($tipoEvento) {
    $cores = [
        'PARICAO' => '#ef4444',        // Vermelho - Parto
        'COBERTURA' => '#f59e0b',      // Laranja - Cobertura
        'PALPACAO_POSITIVA' => '#10b981', // Verde - Prenhe
        'PALPACAO_NEGATIVA' => '#6b7280', // Cinza - Negativa
        'SECAGEM' => '#3b82f6',        // Azul - Secagem
        'ABORTO' => '#dc2626',         // Vermelho escuro - Aborto
        'CIO_OBSERVADO' => '#8b5cf6'   // Roxo - Cio
    ];
    
    return $cores[$tipoEvento] ?? '#6b7280';
}

function obterIconeEvento($tipoEvento) {
    $icones = [
        'PARICAO' => 'fa-baby',
        'COBERTURA' => 'fa-heart',
        'PALPACAO_POSITIVA' => 'fa-check-circle',
        'PALPACAO_NEGATIVA' => 'fa-times-circle',
        'SECAGEM' => 'fa-moon',
        'ABORTO' => 'fa-exclamation-triangle',
        'CIO_OBSERVADO' => 'fa-venus'
    ];
    
    return $icones[$tipoEvento] ?? 'fa-circle';
}

function calcularProximosEventos($animais, $config, $dataReferencia = null) {
    $eventosProximos = [];
    if (!$dataReferencia) {
        $dataReferencia = new DateTime();
    }
    
    foreach ($animais as $animal) {
        // Calcular parto previsto
        if (!empty($animal['PALPACAO']) && $animal['DIAGNOSTICO_PALPACAO'] == 'POSITIVA') {
            $dataPalpacao = new DateTime($animal['PALPACAO']);
            $dataPartoPrevisto = clone $dataPalpacao;
            $dataPartoPrevisto->modify("+{$config['DIAS_GESTACAO']} days");
            
            if ($dataPartoPrevisto > $dataReferencia) {
                $diasRestantes = $dataReferencia->diff($dataPartoPrevisto)->days;
                $eventosProximos[] = [
                    'animal' => $animal['IDENTIFICADOR_ANI'],
                    'animal_id' => $animal['ID_ANIMAL'],
                    'evento' => 'Parto previsto',
                    'data' => $dataPartoPrevisto->format('Y-m-d'),
                    'data_formatada' => $dataPartoPrevisto->format('d/m/Y'),
                    'dias' => $diasRestantes,
                    'tipo' => 'parto',
                    'prioridade' => $diasRestantes <= 30 ? 'alta' : ($diasRestantes <= 60 ? 'media' : 'baixa')
                ];
            }
        }
        
        // Calcular secagem prevista
        if (!empty($animal['PALPACAO']) && $animal['DIAGNOSTICO_PALPACAO'] == 'POSITIVA') {
            $dataPalpacao = new DateTime($animal['PALPACAO']);
            $dataSecagemPrevista = clone $dataPalpacao;
            $dataSecagemPrevista->modify("+".($config['DIAS_GESTACAO'] - $config['DIAS_SECAGEM'])." days");
            
            if ($dataSecagemPrevista > $dataReferencia) {
                $diasRestantes = $dataReferencia->diff($dataSecagemPrevista)->days;
                $eventosProximos[] = [
                    'animal' => $animal['IDENTIFICADOR_ANI'],
                    'animal_id' => $animal['ID_ANIMAL'],
                    'evento' => 'Secagem prevista',
                    'data' => $dataSecagemPrevista->format('Y-m-d'),
                    'data_formatada' => $dataSecagemPrevista->format('d/m/Y'),
                    'dias' => $diasRestantes,
                    'tipo' => 'secagem',
                    'prioridade' => $diasRestantes <= 15 ? 'alta' : 'media'
                ];
            }
        }
        
        // Calcular fim do período voluntário
        if (!empty($animal['PARICAO'])) {
            $dataParicao = new DateTime($animal['PARICAO']);
            $dataFimVoluntario = clone $dataParicao;
            $dataFimVoluntario->modify("+{$config['DIAS_VOLUNTARIOS']} days");
            
            if ($dataFimVoluntario > $dataReferencia) {
                $diasRestantes = $dataReferencia->diff($dataFimVoluntario)->days;
                $eventosProximos[] = [
                    'animal' => $animal['IDENTIFICADOR_ANI'],
                    'animal_id' => $animal['ID_ANIMAL'],
                    'evento' => 'Fim do período voluntário',
                    'data' => $dataFimVoluntario->format('Y-m-d'),
                    'data_formatada' => $dataFimVoluntario->format('d/m/Y'),
                    'dias' => $diasRestantes,
                    'tipo' => 'voluntario',
                    'prioridade' => $diasRestantes <= 7 ? 'alta' : 'media'
                ];
            }
        }
    }
    
    // Ordenar por prioridade e dias restantes
    usort($eventosProximos, function($a, $b) {
        $prioridades = ['alta' => 1, 'media' => 2, 'baixa' => 3];
        if ($prioridades[$a['prioridade']] !== $prioridades[$b['prioridade']]) {
            return $prioridades[$a['prioridade']] - $prioridades[$b['prioridade']];
        }
        return $a['dias'] - $b['dias'];
    });
    
    return $eventosProximos;
}

// Calcular próximos eventos
$proximosEventos = calcularProximosEventos($animais, $config, $dataReferencia);

// Coletar todos os eventos para o calendário
$eventosCalendario = [];
foreach ($animais as $animal) {
    // Evento de Parto
    if (!empty($animal['PARICAO'])) {
        $eventosCalendario[] = [
            'data' => $animal['PARICAO'],
            'animal' => $animal['IDENTIFICADOR_ANI'],
            'animal_id' => $animal['ID_ANIMAL'],
            'tipo' => 'PARICAO',
            'descricao' => 'Parto',
            'cor' => obterCorEvento('PARICAO'),
            'icone' => obterIconeEvento('PARICAO')
        ];
    }
    
    // Evento de Cobertura
    if (!empty($animal['COBERTURA'])) {
        $eventosCalendario[] = [
            'data' => $animal['COBERTURA'],
            'animal' => $animal['IDENTIFICADOR_ANI'],
            'animal_id' => $animal['ID_ANIMAL'],
            'tipo' => 'COBERTURA',
            'descricao' => 'Cobertura/Inseminação',
            'cor' => obterCorEvento('COBERTURA'),
            'icone' => obterIconeEvento('COBERTURA')
        ];
    }
    
    // Evento de Palpação
    if (!empty($animal['PALPACAO'])) {
        $diagnostico = $animal['DIAGNOSTICO_PALPACAO'] == 'POSITIVA' ? 'POSITIVA' : 'NEGATIVA';
        $eventosCalendario[] = [
            'data' => $animal['PALPACAO'],
            'animal' => $animal['IDENTIFICADOR_ANI'],
            'animal_id' => $animal['ID_ANIMAL'],
            'tipo' => 'PALPACAO_' . $diagnostico,
            'descricao' => 'Palpação - ' . $diagnostico,
            'cor' => obterCorEvento('PALPACAO_' . $diagnostico),
            'icone' => obterIconeEvento('PALPACAO_' . $diagnostico)
        ];
    }
    
    // Evento de Secagem
    if (!empty($animal['SECAGEM'])) {
        $eventosCalendario[] = [
            'data' => $animal['SECAGEM'],
            'animal' => $animal['IDENTIFICADOR_ANI'],
            'animal_id' => $animal['ID_ANIMAL'],
            'tipo' => 'SECAGEM',
            'descricao' => 'Secagem',
            'cor' => obterCorEvento('SECAGEM'),
            'icone' => obterIconeEvento('SECAGEM')
        ];
    }
    
    // Evento de Aborto
    if (!empty($animal['ABORTO'])) {
        $eventosCalendario[] = [
            'data' => $animal['ABORTO'],
            'animal' => $animal['IDENTIFICADOR_ANI'],
            'animal_id' => $animal['ID_ANIMAL'],
            'tipo' => 'ABORTO',
            'descricao' => 'Aborto',
            'cor' => obterCorEvento('ABORTO'),
            'icone' => obterIconeEvento('ABORTO')
        ];
    }
    
    // Evento de Cio Observado
    if (!empty($animal['CIO_OBSERVADO'])) {
        $eventosCalendario[] = [
            'data' => $animal['CIO_OBSERVADO'],
            'animal' => $animal['IDENTIFICADOR_ANI'],
            'animal_id' => $animal['ID_ANIMAL'],
            'tipo' => 'CIO_OBSERVADO',
            'descricao' => 'Cio Observado',
            'cor' => obterCorEvento('CIO_OBSERVADO'),
            'icone' => obterIconeEvento('CIO_OBSERVADO')
        ];
    }
}

$eventosPorData = [];
foreach ($eventosCalendario as $evento) {
    $data = $evento['data'];
    if (!isset($eventosPorData[$data])) {
        $eventosPorData[$data] = [];
    }
    $eventosPorData[$data][] = $evento;
}

function formatarData($data) {
    if (empty($data)) return '';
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

  <link rel="stylesheet" href="private/css/menu.css">
  <title>Calendário Reprodutivo</title>
  <style>
    .calendario-container {
      max-width: 1400px;
      margin: 0 auto;
      padding: 20px;
    }
    
    .page-title {
      text-align: center;
      font-weight: 700;
      margin-bottom: 1rem;
      color: #2d3748;
      border-bottom: 2px solid #4f46e5;
      padding-bottom: 15px;
    }
    
    .calendario-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border-radius: 10px 10px 0 0;
      padding: 20px;
    }
    
    .calendario-grid {
      display: grid;
      grid-template-columns: repeat(7, 1fr);
      gap: 1px;
      background: #e5e7eb;
      border: 1px solid #e5e7eb;
    }
    
    .dia-header {
      background: #f8fafc;
      padding: 10px;
      text-align: center;
      font-weight: 600;
      color: #374151;
      border-bottom: 2px solid #e5e7eb;
    }
    
    .dia-cell {
      background: white;
      min-height: 120px;
      padding: 8px;
      position: relative;
      transition: all 0.2s ease;
    }
    
    .dia-cell:hover {
      background: #f9fafb;
      transform: translateY(-1px);
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    
    .dia-number {
      font-weight: 600;
      color: #374151;
      margin-bottom: 5px;
    }
    
    .dia-out-month {
      background: #f9fafb;
      color: #9ca3af;
    }
    
    .dia-out-month .dia-number {
      color: #d1d5db;
    }
    
    .evento-marker {
      display: flex;
      align-items: center;
      gap: 4px;
      padding: 2px 6px;
      margin-bottom: 2px;
      border-radius: 4px;
      font-size: 0.7rem;
      color: white;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    
    .evento-marker:hover {
      transform: scale(1.05);
      box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    
    .evento-marker .animal-nome {
      font-weight: 500;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
      max-width: 80px;
    }
    
    .legenda-eventos {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      justify-content: center;
      margin: 20px 0;
      padding: 15px;
      background: #f8f9fa;
      border-radius: 8px;
    }
    
    .item-legenda {
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      border-radius: 20px;
      color: white;
      font-size: 0.8rem;
      font-weight: 500;
    }
    
    .controle-calendario {
      background: #f8f9fa;
      border-radius: 10px;
      padding: 15px;
      margin-bottom: 20px;
    }
    
    .btn-mes {
      min-width: 100px;
    }
    
    .evento-proximo {
      border-left: 4px solid;
      margin-bottom: 10px;
      transition: all 0.3s ease;
    }
    
    .evento-proximo:hover {
      transform: translateX(5px);
    }
    
    .evento-proximo.alta {
      border-left-color: #ef4444;
      background: #fef2f2;
    }
    
    .evento-proximo.media {
      border-left-color: #f59e0b;
      background: #fffbeb;
    }
    
    .evento-proximo.baixa {
      border-left-color: #10b981;
      background: #f0fdf4;
    }
    
    .badge-prioridade {
      font-size: 0.7rem;
      padding: 3px 8px;
    }
    
    .card-proximos-eventos {
      max-height: 500px;
      overflow-y: auto;
    }
    
    .evento-urgente {
      animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
      0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
      70% { box-shadow: 0 0 0 10px rgba(239, 68, 68, 0); }
      100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
    }
    
    .config-card {
      padding: 8px 0;
      border-bottom: 1px solid #e5e7eb;
    }
    
    .config-card:last-child {
      border-bottom: none;
    }
    
    .config-label {
      font-weight: 500;
      color: #4b5563;
    }
    
    .config-value {
      color: #1f2937;
      font-weight: 600;
    }
    
    .hoje {
      background: #dbeafe !important;
      border: 2px solid #3b82f6;
    }
    
    .hoje .dia-number {
      color: #1e40af;
      font-weight: 700;
    }
    
    @media (max-width: 768px) {
      .dia-cell {
        min-height: 80px;
        padding: 4px;
      }
      
      .evento-marker {
        font-size: 0.6rem;
        padding: 1px 4px;
      }
      
      .evento-marker .animal-nome {
        max-width: 60px;
      }
      
      .btn-mes {
        min-width: 80px;
        font-size: 0.9rem;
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

        <li class="side-item active">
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
    <div class="calendario-container">
      <h1 class="page-title">
        <i class="fas fa-calendar me-2"></i>Calendário Reprodutivo
      </h1>
      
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
          Configurações atualizadas com sucesso!
          <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
      <?php endif; ?>

      <?php if (isset($_GET['evento']) && $_GET['evento'] == 1): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          Evento registrado com sucesso!
          <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
      <?php endif; ?>

      <!-- Controle do Calendário -->
      <div class="card mb-4">
        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
          <h3 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Navegação</h3>
          <div>
            <button type="button" class="btn btn-light btn-sm" data-toggle="modal" data-target="#modalConfiguracoes">
              <i class="fas fa-cog me-2"></i>Configurações
            </button>
            <button type="button" class="btn btn-light btn-sm" data-toggle="modal" data-target="#modalRegistrarEvento">
              <i class="fas fa-plus me-2"></i>Novo Evento
            </button>
          </div>
        </div>
        <div class="card-body">
          <div class="controle-calendario">
            <div class="row align-items-center">
              <div class="col-md-4 text-center">
                <a href="?id=<?php echo $propId; ?>&mes=<?php echo $mesAnterior; ?>&ano=<?php echo $anoAnterior; ?>" 
                   class="btn btn-outline-primary btn-mes">
                  <i class="fas fa-chevron-left me-2"></i><?php echo DateTime::createFromFormat('!m', $mesAnterior)->format('F'); ?>
                </a>
              </div>
              <div class="col-md-4 text-center">
                <h4 class="mb-0 text-primary"><?php echo $mesNome . ' ' . $anoAtual; ?></h4>
                <small class="text-muted"><?php echo count($eventosCalendario); ?> eventos registrados</small>
              </div>
              <div class="col-md-4 text-center">
                <a href="?id=<?php echo $propId; ?>&mes=<?php echo $mesProximo; ?>&ano=<?php echo $anoProximo; ?>" 
                   class="btn btn-outline-primary btn-mes">
                  <?php echo DateTime::createFromFormat('!m', $mesProximo)->format('F'); ?><i class="fas fa-chevron-right ms-2"></i>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row mb-4">
        <div class="col-md-9">
          <!-- Calendário -->
          <div class="card">
            <div class="calendario-header">
              <div class="row text-center">
                <div class="col"><strong>Dom</strong></div>
                <div class="col"><strong>Seg</strong></div>
                <div class="col"><strong>Ter</strong></div>
                <div class="col"><strong>Qua</strong></div>
                <div class="col"><strong>Qui</strong></div>
                <div class="col"><strong>Sex</strong></div>
                <div class="col"><strong>Sáb</strong></div>
              </div>
            </div>
            
            <div class="calendario-grid">
              <!-- Cabeçalho dos dias -->
              <div class="dia-header">Dom</div>
              <div class="dia-header">Seg</div>
              <div class="dia-header">Ter</div>
              <div class="dia-header">Qua</div>
              <div class="dia-header">Qui</div>
              <div class="dia-header">Sex</div>
              <div class="dia-header">Sáb</div>
              
              <!-- Dias vazios no início -->
              <?php for ($i = 0; $i < $primeiroDiaSemana; $i++): ?>
                <div class="dia-cell dia-out-month"></div>
              <?php endfor; ?>
              
              <!-- Dias do mês -->
              <?php for ($dia = 1; $dia <= $diasNoMes; $dia++): ?>
                <?php
                $dataAtual = sprintf('%04d-%02d-%02d', $anoAtual, $mesAtual, $dia);
                $isHoje = ($dataAtual === date('Y-m-d'));
                $eventosDoDia = $eventosPorData[$dataAtual] ?? [];
                ?>
                <div class="dia-cell <?php echo $isHoje ? 'hoje' : ''; ?>">
                  <div class="dia-number"><?php echo $dia; ?></div>
                  <?php foreach ($eventosDoDia as $evento): ?>
                    <div class="evento-marker" 
                         style="background-color: <?php echo $evento['cor']; ?>;"
                         data-toggle="tooltip" 
                         title="<?php echo $evento['animal'] . ' - ' . $evento['descricao']; ?>">
                      <i class="fas <?php echo $evento['icone']; ?> fa-xs"></i>
                      <span class="animal-nome"><?php echo $evento['animal']; ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              <?php endfor; ?>
              
              <!-- Dias vazios no final -->
              <?php
              $totalCells = $primeiroDiaSemana + $diasNoMes;
              $emptyCells = (7 - ($totalCells % 7)) % 7;
              for ($i = 0; $i < $emptyCells; $i++):
              ?>
                <div class="dia-cell dia-out-month"></div>
              <?php endfor; ?>
            </div>
          </div>
          
          <!-- Legenda -->
          <div class="legenda-eventos">
            <div class="item-legenda" style="background-color: #ef4444;">
              <i class="fas fa-baby"></i>
              <span>Parto</span>
            </div>
            <div class="item-legenda" style="background-color: #f59e0b;">
              <i class="fas fa-heart"></i>
              <span>Cobertura</span>
            </div>
            <div class="item-legenda" style="background-color: #10b981;">
              <i class="fas fa-check-circle"></i>
              <span>Palpação Positiva</span>
            </div>
            <div class="item-legenda" style="background-color: #6b7280;">
              <i class="fas fa-times-circle"></i>
              <span>Palpação Negativa</span>
            </div>
            <div class="item-legenda" style="background-color: #3b82f6;">
              <i class="fas fa-moon"></i>
              <span>Secagem</span>
            </div>
            <div class="item-legenda" style="background-color: #dc2626;">
              <i class="fas fa-exclamation-triangle"></i>
              <span>Aborto</span>
            </div>
            <div class="item-legenda" style="background-color: #8b5cf6;">
              <i class="fas fa-venus"></i>
              <span>Cio Observado</span>
            </div>
          </div>
        </div>
        
        <div class="col-md-3">
          <!-- Card de Próximos Eventos -->
          <div class="card mb-4">
            <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
              <h3 class="mb-0"><i class="fas fa-clock me-2"></i>Próximos Eventos</h3>
              <span class="badge badge-primary">
                <?php echo count($proximosEventos); ?> eventos
              </span>
            </div>
            <div class="card-body card-proximos-eventos p-0">
              <?php if (empty($proximosEventos)): ?>
                <div class="text-center text-muted py-4">
                  <i class="fas fa-calendar-times fa-2x mb-2"></i>
                  <p>Nenhum evento próximo</p>
                </div>
              <?php else: ?>
                <?php foreach ($proximosEventos as $evento): ?>
                  <div class="evento-proximo p-3 <?php echo $evento['prioridade']; ?> <?php echo $evento['dias'] <= 3 ? 'evento-urgente' : ''; ?>">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                      <div class="flex-grow-1">
                        <strong class="d-block"><?php echo h($evento['animal']); ?></strong>
                        <span class="evento-tipo"><?php echo $evento['evento']; ?></span>
                      </div>
                      <span class="badge badge-prioridade badge-<?php echo $evento['prioridade'] == 'alta' ? 'danger' : ($evento['prioridade'] == 'media' ? 'warning' : 'success'); ?>">
                        <?php echo $evento['dias']; ?> dias
                      </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                      <small class="text-muted">
                        <i class="fas fa-calendar me-1"></i>
                        <?php echo $evento['data_formatada']; ?>
                      </small>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
          
          <!-- Card de Configurações -->
          <div class="card">
            <div class="card-header bg-info text-white">
              <h3 class="mb-0"><i class="fas fa-cog me-2"></i>Configurações</h3>
            </div>
            <div class="card-body">
              <div class="config-card">
                <div class="config-label">Período Voluntário</div>
                <div class="config-value"><?php echo h($config['DIAS_VOLUNTARIOS']); ?> dias</div>
              </div>
              <div class="config-card">
                <div class="config-label">Período de Cobertura</div>
                <div class="config-value"><?php echo h($config['DIAS_COBERTURA']); ?> dias</div>
              </div>
              <div class="config-card">
                <div class="config-label">Duração da Gestação</div>
                <div class="config-value"><?php echo h($config['DIAS_GESTACAO']); ?> dias</div>
              </div>
              <div class="config-card">
                <div class="config-label">Período de Secagem</div>
                <div class="config-value"><?php echo h($config['DIAS_SECAGEM']); ?> dias</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>

  <!-- Modal de Registrar Evento -->
  <div class="modal fade" id="modalRegistrarEvento" tabindex="-1" role="dialog" aria-labelledby="modalRegistrarEventoLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalRegistrarEventoLabel">Registrar Evento Reprodutivo</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="POST">
          <div class="modal-body">
            <input type="hidden" name="registrar_evento" value="1">
            
            <div class="form-group">
              <label for="animal_id_select">Animal</label>
              <select class="form-control" id="animal_id_select" name="animal_id" required>
                <option value="">Selecione um animal</option>
                <?php foreach ($animais as $animal): ?>
                  <option value="<?php echo $animal['ID_ANIMAL']; ?>">
                    <?php echo h($animal['IDENTIFICADOR_ANI']); ?> - <?php echo h($animal['RACA_ANI'] ?? 'Raça não informada'); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            
            <div class="form-group">
              <label for="tipo_evento">Tipo de Evento</label>
              <select class="form-control" id="tipo_evento" name="tipo_evento" required>
                <option value="">Selecione um evento</option>
                <option value="cio_observado">Cio Observado</option>
                <option value="cobertura">Cobertura/Inseminação</option>
                <option value="palpacao">Palpação</option>
                <option value="paricao">Parto</option>
                <option value="secagem">Secagem</option>
                <option value="aborto">Aborto</option>
              </select>
            </div>
            
            <div class="form-group">
              <label for="data_evento">Data do Evento</label>
              <input type="date" class="form-control" id="data_evento" name="data_evento" 
                     value="<?php echo date('Y-m-d'); ?>" required>
            </div>
            
            <div class="form-group" id="diagnostico_container" style="display: none;">
              <label for="diagnostico">Diagnóstico da Palpação</label>
              <select class="form-control" id="diagnostico" name="diagnostico">
                <option value="POSITIVA">Positiva</option>
                <option value="NEGATIVA">Negativa</option>
              </select>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Registrar Evento</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal de Configurações -->
  <div class="modal fade" id="modalConfiguracoes" tabindex="-1" role="dialog" aria-labelledby="modalConfiguracoesLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalConfiguracoesLabel">Configurações Reprodutivas</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="POST">
          <input type="hidden" name="atualizar_config" value="1">
          <div class="modal-body">
            <p class="text-muted mb-4">Defina os períodos para o cálculo do ciclo reprodutivo dos animais.</p>
            
            <div class="form-group">
              <label for="dias_voluntarios">Período Voluntário (dias)</label>
              <input type="number" class="form-control" id="dias_voluntarios" name="dias_voluntarios" 
                     value="<?php echo h($config['DIAS_VOLUNTARIOS']); ?>" min="1" max="365" required>
              <small class="form-text text-muted">Período após o parto em que o animal não é coberto.</small>
            </div>
            
            <div class="form-group">
              <label for="dias_cobertura">Período de Cobertura (dias)</label>
              <input type="number" class="form-control" id="dias_cobertura" name="dias_cobertura" 
                     value="<?php echo h($config['DIAS_COBERTURA']); ?>" min="1" max="365" required>
              <small class="form-text text-muted">Período após a cobertura em que o animal aguarda diagnóstico.</small>
            </div>
            
            <div class="form-group">
              <label for="dias_gestacao">Duração da Gestação (dias)</label>
              <input type="number" class="form-control" id="dias_gestacao" name="dias_gestacao" 
                     value="<?php echo h($config['DIAS_GESTACAO']); ?>" min="1" max="365" required>
              <small class="form-text text-muted">Duração total da gestação.</small>
            </div>
            
            <div class="form-group">
              <label for="dias_secagem">Período de Secagem (dias)</label>
              <input type="number" class="form-control" id="dias_secagem" name="dias_secagem" 
                     value="<?php echo h($config['DIAS_SECAGEM']); ?>" min="1" max="365" required>
              <small class="form-text text-muted">Período antes do parto em que o animal é seco.</small>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">Salvar Configurações</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.3/umd/popper.min.js"
    integrity="sha384-ZMP7rVo3mIykV+2+9J3UJ46jBk0WLaUAdn689aCwoqbBJiSnjAK/l8WvCWPIPm49"
    crossorigin="anonymous"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/js/bootstrap.min.js"
    integrity="sha384-ChfqqxuZUCnJSK3+MXmPNIyE6ZbWh2IMqE241rYiqJxyMiZ6OW/JmZQ5stwEULTy"
    crossorigin="anonymous"></script>
  <script src="private/js/menu.js"></script>
  
  <script>
    $(function () {
      $('[data-toggle="tooltip"]').tooltip();
    });
    
    document.getElementById('tipo_evento').addEventListener('change', function() {
      const diagnosticoContainer = document.getElementById('diagnostico_container');
      if (this.value === 'palpacao') {
        diagnosticoContainer.style.display = 'block';
      } else {
        diagnosticoContainer.style.display = 'none';
      }
    });
    
    function sairDoSistema() {
      if (confirm('Tem certeza que deseja sair do sistema?')) {
        window.location.href = '/private/php/logout.php';
      }
    }
  </script>
</body>

</html>