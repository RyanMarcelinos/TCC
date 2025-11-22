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

$stmtAnimais = $pdo->prepare('
    SELECT COUNT(*) as total_animais 
    FROM tbanimais 
    WHERE COD_PROPRIEDADE = :pid
');
$stmtAnimais->execute(['pid' => $propId]);
$animais = $stmtAnimais->fetch();
$totalAnimais = $animais['total_animais'] ?? 0;

$stmtLeite = $pdo->prepare('
    SELECT SUM(QUANTIDADE_LEITE) as total_leite 
    FROM tbleite 
    WHERE COD_PROPRIEDADE = :pid 
    AND DATA_LEITE >= DATE_SUB(NOW(), INTERVAL 7 DAY)
');
$stmtLeite->execute(['pid' => $propId]);
$leite = $stmtLeite->fetch();
$totalLeite = $leite['total_leite'] ?? 0;

$stmtPrenhes = $pdo->prepare('
    SELECT COUNT(DISTINCT td.COD_ANIMAL) as total_prenhes
    FROM tbdatas td
    INNER JOIN tbanimais ta ON td.COD_ANIMAL = ta.ID_ANIMAL
    WHERE ta.COD_PROPRIEDADE = :pid 
    AND td.PALPACAO IS NOT NULL 
    AND td.PALPACAO > NOW()
');
$stmtPrenhes->execute(['pid' => $propId]);
$prenhes = $stmtPrenhes->fetch();
$totalPrenhes = $prenhes['total_prenhes'] ?? 0;

$stmtAtividades = $pdo->prepare('
  (SELECT 
        "LEITE" as tipo,
        CONCAT(QUANTIDADE_LEITE, "L registrados") as descricao,
        DATA_LEITE as data_registro
    FROM tbleite 
  WHERE COD_PROPRIEDADE = :pid 
    ORDER BY DATA_LEITE DESC LIMIT 3)
    
    UNION ALL
    
    (SELECT 
        "ANIMAL" as tipo,
        CONCAT("Animal ", IDENTIFICADOR_ANI, " adicionado") as descricao,
        NOW() as data_registro
    FROM tbanimais 
  WHERE COD_PROPRIEDADE = :pid2 
    ORDER BY ID_ANIMAL DESC LIMIT 2)
');
$stmtAtividades->execute(['pid' => $propId, 'pid2' => $propId]);
$atividades = $stmtAtividades->fetchAll();

function h($s)
{
  return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function formatarData($data) {
    if (!$data) return '';
    $date = new DateTime($data);
    return $date->format('d/m/Y');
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <link rel="stylesheet" href="private/css/menu.css">
  <link rel="stylesheet" href="private/css/propriedade.css">
  <title>Cownect - Gerenciamento de Propriedade</title>
  <style>
    :root {
      --primary-color: #007bff;
      --secondary-color: #4f46e5;
      --accent-color: #6c757d;
      --light-color: #f8f9fa;
      --dark-color: #343a40;
    }
    
    body {
      background-color: #f5f7fa;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      margin: 0;
      padding: 0;
    }
    
    .dashboard-header {
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      color: white;
      border-radius: 15px;
      padding: 25px;
      margin-bottom: 25px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    }
    
    .property-card {
      background: white;
      border-radius: 15px;
      padding: 25px;
      margin-bottom: 25px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
      transition: transform 0.3s, box-shadow 0.3s;
      border-left: 5px solid var(--secondary-color);
    }
    
    .property-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    
    .stats-card {
      background: white;
      border-radius: 15px;
      padding: 20px;
      text-align: center;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
      transition: transform 0.3s;
      height: 100%;
      border-top: 4px solid var(--primary-color);
    }
    
    .stats-card:hover {
      transform: translateY(-5px);
    }
    
    .stats-icon {
      font-size: 2.5rem;
      color: var(--primary-color);
      margin-bottom: 15px;
    }
    
    .stats-number {
      font-size: 2rem;
      font-weight: 700;
      color: var(--primary-color);
    }
    
    .stats-label {
      color: var(--dark-color);
      font-size: 0.9rem;
      text-transform: uppercase;
      letter-spacing: 1px;
    }
    
    .btn-primary-custom {
      background-color: var(--primary-color);
      border-color: var(--primary-color);
      color: white;
      padding: 10px 20px;
      border-radius: 30px;
      font-weight: 600;
      transition: all 0.3s;
    }
    
    .btn-primary-custom:hover {
      background-color: #0056b3;
      border-color: #0056b3;
      transform: translateY(-2px);
    }
    
    .btn-outline-custom {
      border: 2px solid var(--secondary-color);
      color: var(--secondary-color);
      background: transparent;
      padding: 10px 20px;
      border-radius: 30px;
      font-weight: 600;
      transition: all 0.3s;
    }
    
    .btn-outline-custom:hover {
      background-color: var(--secondary-color);
      color: white;
      transform: translateY(-2px);
    }
    
    .section-title {
      color: var(--primary-color);
      font-weight: 700;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid var(--secondary-color);
      display: inline-block;
    }
    
    .info-item {
      margin-bottom: 15px;
      display: flex;
      align-items: flex-start;
    }
    
    .info-icon {
      color: var(--primary-color);
      margin-right: 10px;
      font-size: 1.2rem;
      margin-top: 3px;
    }
    
    .info-content {
      flex: 1;
    }
    
    .info-label {
      font-weight: 600;
      color: var(--dark-color);
      margin-bottom: 3px;
    }
    
    .info-value {
      color: #666;
    }
    
    .quick-actions {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-top: 20px;
    }
    
    .action-btn {
      flex: 1;
      min-width: 120px;
      text-align: center;
      padding: 12px;
      background: var(--light-color);
      border-radius: 10px;
      transition: all 0.3s;
      text-decoration: none;
      color: var(--dark-color);
      font-weight: 500;
      border: 1px solid #dee2e6;
    }
    
    .action-btn:hover {
      background: var(--secondary-color);
      color: white;
      transform: translateY(-3px);
      text-decoration: none;
    }
    
    .action-icon {
      display: block;
      font-size: 1.5rem;
      margin-bottom: 8px;
      color: var(--primary-color);
    }
    
    .action-btn:hover .action-icon {
      color: white;
    }
    
    .activity-item {
      transition: all 0.3s;
      border-left: 3px solid var(--primary-color);
    }
    
    .activity-item:hover {
      background-color: #f8f9fa;
      transform: translateX(5px);
    }
    
    /* Ajustes para o menu lateral existente */
    #site {
      margin-left: 0; /* Remove margem que estava quebrando o layout */
    }
    
    .hero {
      margin-left: 0;
      padding: 20px;
    }
    
    @media (max-width: 768px) {
      .dashboard-header {
        padding: 15px;
      }
      
      .property-card {
        padding: 15px;
      }
      
      .quick-actions {
        flex-direction: column;
      }
    }
  </style>
</head>

<body>
  <!-- Menu Lateral Original -->

  
  <div id="site">
    <main class="hero">
      <div class="container-fluid p-4">
        <!-- Cabeçalho do Dashboard -->
        <div class="dashboard-header">
          <div class="row align-items-center">
            <div class="col-md-8">
              <h1 class="mb-2"><?php echo h($prop['NOME_PROP']); ?></h1>
              <p class="mb-0"><?php echo h($prop['DESCRICAO_PROP'] ?? 'Sem descrição'); ?></p>
            </div>
            <div class="col-md-4 text-md-end">
              <a href="propriedadescad.php" class="btn btn-light me-2">
                <i class="fas fa-arrow-left me-1"></i> Voltar
              </a>
              <button type="button" class="btn btn-light" onclick="editarPropriedade()">
                <i class="fas fa-edit me-1"></i> Editar
              </button>
            </div>
          </div>
        </div>
        
        <!-- Cards de Estatísticas -->
        <div class="row mb-4">
          <div class="col-md-4 mb-3">
            <div class="stats-card">
              <div class="stats-icon">
                <i class="fas fa-cow"></i>
              </div>
              <div class="stats-number"><?php echo $totalAnimais; ?></div>
              <div class="stats-label">Total de Animais</div>
            </div>
          </div>
          <div class="col-md-4 mb-3">
            <div class="stats-card">
              <div class="stats-icon">
                <i class="fas fa-bottle-water"></i>
              </div>
              <div class="stats-number"><?php echo number_format($totalLeite, 1); ?>L</div>
              <div class="stats-label">Produção de Leite (7 dias)</div>
            </div>
          </div>
          <div class="col-md-4 mb-3">
            <div class="stats-card">
              <div class="stats-icon">
                <i class="fas fa-heart"></i>
              </div>
              <div class="stats-number"><?php echo $totalPrenhes; ?></div>
              <div class="stats-label">Animais Prenhes</div>
            </div>
          </div>
        </div>
        
        <div class="row">
          <!-- Informações da Propriedade -->
          <div class="col-lg-8 mb-4">
            <div class="property-card">
              <h3 class="section-title">Informações da Propriedade</h3>
              
              <div class="row">
                <div class="col-md-6">
                  <div class="info-item">
                    <div class="info-icon">
                      <i class="fas fa-signature"></i>
                    </div>
                    <div class="info-content">
                      <div class="info-label">Nome da Propriedade</div>
                      <div class="info-value"><?php echo h($prop['NOME_PROP']); ?></div>
                    </div>
                  </div>
                  
                  <div class="info-item">
                    <div class="info-icon">
                      <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="info-content">
                      <div class="info-label">Endereço</div>
                      <div class="info-value"><?php echo h($prop['ENDERECO_PROP'] ?? 'Não informado'); ?></div>
                    </div>
                  </div>
                  
                  <div class="info-item">
                    <div class="info-icon">
                      <i class="fas fa-ruler-combined"></i>
                    </div>
                    <div class="info-content">
                      <div class="info-label">Total de Animais</div>
                      <div class="info-value"><?php echo $totalAnimais; ?> animais cadastrados</div>
                    </div>
                  </div>
                </div>
                
                <div class="col-md-6">
                  <div class="info-item">
                    <div class="info-icon">
                      <i class="fas fa-align-left"></i>
                    </div>
                    <div class="info-content">
                      <div class="info-label">Descrição</div>
                      <div class="info-value"><?php echo h($prop['DESCRICAO_PROP'] ?? 'Sem descrição'); ?></div>
                    </div>
                  </div>
                  
                  <div class="info-item">
                    <div class="info-icon">
                      <i class="fas fa-user"></i>
                    </div>
                    <div class="info-content">
                      <div class="info-label">Proprietário</div>
                      <div class="info-value"><?php echo h($prop['NOME_USU'] ?? ''); ?></div>
                    </div>
                  </div>
                  
                  <div class="info-item">
                    <div class="info-icon">
                      <i class="fas fa-envelope"></i>
                    </div>
                    <div class="info-content">
                      <div class="info-label">Contato</div>
                      <div class="info-value"><?php echo h($prop['EMAIL_USU'] ?? ''); ?></div>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Ações Rápidas -->
              <h4 class="mt-4 mb-3" style="color: var(--primary-color);">Ações Rápidas</h4>
              <div class="quick-actions">
                <a href="GerenciamentoAnimais.php?id=<?php echo urlencode($propId); ?>" class="action-btn">
                  <i class="fas fa-cow action-icon"></i>
                  Gerenciar Animais
                </a>
                <a href="leite.php?id=<?php echo urlencode($propId); ?>" class="action-btn">
                  <i class="fas fa-bottle-water action-icon"></i>
                  Produção de Leite
                </a>
                <a href="cicloReprodutivo.php?id=<?php echo urlencode($propId); ?>" class="action-btn">
                  <i class="fas fa-plus action-icon"></i>
                  Calendario Reprodutivo
                </a>
                <a href="diarioPecuarista.php?id=<?php echo urlencode($propId); ?>" class="action-btn">
                  <i class="fas fa-edit action-icon"></i>
                  Notas
                </a>
              </div>
            </div>
          </div>
          
          <!-- Atividades Recentes -->
          <div class="col-lg-4 mb-4">
            <div class="property-card">
              <h3 class="section-title">Atividades Recentes</h3>
              <div class="activity-list">
                <?php if (empty($atividades)): ?>
                  <div class="text-center text-muted py-3">
                    <i class="fas fa-inbox fa-2x mb-2"></i>
                    <p>Nenhuma atividade recente</p>
                  </div>
                <?php else: ?>
                  <?php foreach ($atividades as $atividade): ?>
                    <div class="activity-item mb-3 p-3 border rounded">
                      <div class="d-flex justify-content-between align-items-start">
                        <div>
                          <span class="fw-bold d-block">
                            <?php 
                              if ($atividade['tipo'] == 'LEITE') {
                                  echo '<i class="fas fa-bottle-water me-1"></i> Registro de Leite';
                              } else {
                                  echo '<i class="fas fa-cow me-1"></i> Novo Animal';
                              }
                            ?>
                          </span>
                          <p class="mb-0 mt-1"><?php echo h($atividade['descricao']); ?></p>
                        </div>
                        <small class="text-muted"><?php echo formatarData($atividade['data_registro']); ?></small>
                      </div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
              
              <div class="text-center mt-3">
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- Modal para Editar Propriedade -->
  <div class="modal fade" id="editarPropriedadeModal" tabindex="-1">
      <div class="modal-dialog">
          <div class="modal-content">
              <div class="modal-header">
                  <h5 class="modal-title">Editar Propriedade</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
              </div>
              <div class="modal-body">
                  <form id="formEditarPropriedade" action="private/php/atualizar_propriedade.php" method="POST">
                      <input type="hidden" name="id_propriedade" value="<?php echo $propId; ?>">
                      <div class="mb-3">
                          <label class="form-label">Nome da Propriedade</label>
                          <input type="text" class="form-control" name="nome_prop" value="<?php echo h($prop['NOME_PROP']); ?>" required>
                      </div>
                      <div class="mb-3">
                          <label class="form-label">Descrição</label>
                          <textarea class="form-control" name="descricao_prop" rows="3"><?php echo h($prop['DESCRICAO_PROP'] ?? ''); ?></textarea>
                      </div>
                      <div class="mb-3">
                          <label class="form-label">Endereço</label>
                          <textarea class="form-control" name="endereco_prop" rows="2"><?php echo h($prop['ENDERECO_PROP'] ?? ''); ?></textarea>
                      </div>
                  </form>
              </div>
              <div class="modal-footer">
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                  <button type="submit" form="formEditarPropriedade" class="btn btn-primary-custom">Salvar Alterações</button>
              </div>
          </div>
      </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script src="private/js/menu.js"></script>
  <script>
    function editarPropriedade() {
      const modal = new bootstrap.Modal(document.getElementById('editarPropriedadeModal'));
      modal.show();
    }
  </script>
</body>

</html>