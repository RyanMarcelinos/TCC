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

function h($s)
{
  return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

  <link rel="stylesheet" href="private/css/menu.css">
  <title>Manual do Usuário</title>
  <style>
    .manual-container {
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
    
    .topic-card {
      transition: transform 0.3s ease;
      border: none;
      border-radius: 12px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      margin-bottom: 20px;
      overflow: hidden;
    }
    
    .topic-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
    }
    
    .topic-header {
      background: linear-gradient(135deg, #4f46e5, #7c3aed);
      color: white;
      padding: 15px 20px;
      cursor: pointer;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    
    .topic-header h5 {
      margin: 0;
      font-weight: 600;
    }
    
    .topic-content {
      padding: 20px;
      display: none;
      background-color: #f8f9fa;
    }
    
    .topic-content.active {
      display: block;
    }
    
    .termo-item {
      margin-bottom: 15px;
      padding-bottom: 15px;
      border-bottom: 1px solid #e9ecef;
    }
    
    .termo-item:last-child {
      border-bottom: none;
      margin-bottom: 0;
      padding-bottom: 0;
    }
    
    .termo-title {
      font-weight: 600;
      color: #4f46e5;
      margin-bottom: 5px;
      display: flex;
      align-items: center;
    }
    
    .termo-title i {
      margin-right: 10px;
    }
    
    .termo-description {
      color: #4a5568;
      line-height: 1.6;
    }
    
    .search-container {
      max-width: 600px;
      margin: 0 auto 30px auto;
    }
    
    .no-results {
      text-align: center;
      padding: 40px 20px;
      color: #6c757d;
    }
    
    .no-results i {
      font-size: 4rem;
      margin-bottom: 20px;
      color: #dee2e6;
    }
    
    .highlight {
      background-color: #fff3cd;
      padding: 2px 4px;
      border-radius: 3px;
    }
    
    .section-description {
      color: #6c757d;
      margin-bottom: 25px;
      font-style: italic;
      text-align: center;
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

        <li class="side-item active">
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
    <div class="manual-container">
      <h1 class="page-title">
        <i class="fas fa-book me-2"></i>Manual do Usuário - Pecuária Leiteira
      </h1>
      
      <div class="search-container">
        <div class="input-group">
          <input type="text" id="searchInput" class="form-control" placeholder="Pesquisar termos no manual...">
          <div class="input-group-append">
            <button class="btn btn-outline-primary" type="button" id="searchButton">
              <i class="fas fa-search"></i>
            </button>
          </div>
        </div>
      </div>
      
      <div class="section-description">
        Este manual contém explicações sobre termos e conceitos importantes da pecuária leiteira para auxiliar no uso do sistema.
      </div>
      
      <div id="manualContent">
        <!-- Gestão de Animais -->
        <div class="card topic-card">
          <div class="topic-header" data-toggle="topic" data-target="gestaoAnimais">
            <h5><i class="fas fa-cow me-2"></i>Gestão de Animais</h5>
            <i class="fas fa-chevron-down"></i>
          </div>
          <div class="topic-content" id="gestaoAnimais">
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-tag"></i>Brinco
              </div>
              <div class="termo-description">
                Identificação única de cada animal na propriedade. Pode ser um número, código ou nome que permite o reconhecimento individual do animal.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-calendar-alt"></i>Período Reprodutivo
              </div>
              <div class="termo-description">
                Fase em que o animal se encontra no ciclo reprodutivo. As opções incluem:
                <ul class="mt-2">
                  <li><strong>Parida e vazia:</strong> Animal que deu cria recentemente mas ainda não foi coberto</li>
                  <li><strong>Coberta:</strong> Animal que foi inseminado ou coberto recentemente</li>
                  <li><strong>Prenhe em lactação:</strong> Animal gestante que está produzindo leite</li>
                  <li><strong>Prenhe e seca:</strong> Animal gestante que não está sendo ordenhado</li>
                  <li><strong>Novilha:</strong> Fêmea bovina jovem que ainda não pariu</li>
                  <li><strong>Bezerra:</strong> Fêmea bovina com menos de 1 ano de idade</li>
                </ul>
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-dna"></i>Genitor
              </div>
              <div class="termo-description">
                Pai do animal. O registro do genitor é importante para controle genético e melhoramento do rebanho.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-paw"></i>Raça
              </div>
              <div class="termo-description">
                Raça bovina do animal. As raças leiteiras mais comuns incluem Holandesa, Jersey, Girolando, entre outras.
              </div>
            </div>
          </div>
        </div>
        
        <!-- Produção de Leite -->
        <div class="card topic-card">
          <div class="topic-header" data-toggle="topic" data-target="producaoLeite">
            <h5><i class="fas fa-bottle-droplet me-2"></i>Produção de Leite</h5>
            <i class="fas fa-chevron-down"></i>
          </div>
          <div class="topic-content" id="producaoLeite">
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-weight"></i>Quantidade de Leite
              </div>
              <div class="termo-description">
                Volume de leite produzido por animal ou pelo rebanho em um determinado período, geralmente medido em litros.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-chart-line"></i>Médias de Produção
              </div>
              <div class="termo-description">
                <ul>
                  <li><strong>Média Diária:</strong> Produção média por dia nos últimos 30 dias</li>
                  <li><strong>Média Semanal:</strong> Produção média por semana nas últimas 4 semanas</li>
                  <li><strong>Média Mensal:</strong> Produção média por mês nos últimos 12 meses</li>
                  <li><strong>Média por Animal:</strong> Produção média por animal no rebanho</li>
                </ul>
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-calendar-day"></i>Controle de Produção
              </div>
              <div class="termo-description">
                O registro diário da produção permite identificar variações, problemas de saúde, eficiência alimentar e tomar decisões sobre descarte ou tratamento de animais.
              </div>
            </div>
          </div>
        </div>
        
        <!-- Ciclo Reprodutivo -->
        <div class="card topic-card">
          <div class="topic-header" data-toggle="topic" data-target="cicloReprodutivo">
            <h5><i class="fas fa-arrows-spin me-2"></i>Ciclo Reprodutivo</h5>
            <i class="fas fa-chevron-down"></i>
          </div>
          <div class="topic-content" id="cicloReprodutivo">
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-heart"></i>Cio
              </div>
              <div class="termo-description">
                Período de receptividade sexual da fêmea bovina, com duração média de 12-18 horas, que se repete a cada 18-24 dias.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-syringe"></i>Inseminação Artificial
              </div>
              <div class="termo-description">
                Técnica de reprodução que consiste na deposição de sêmen no trato genital da fêmea por meio de instrumentos, sem a presença do macho.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-baby"></i>Gestão
              </div>
              <div class="termo-description">
                Período de desenvolvimento do feto no útero da vaca, com duração média de 280 dias (aproximadamente 9 meses).
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-calendar-check"></i>Período de Serviço
              </div>
              <div class="termo-description">
                Intervalo entre o parto e a próxima concepção. Um período de serviço ideal é de 80-100 dias.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-calendar-times"></i>Intervalo Entre Partos
              </div>
              <div class="termo-description">
                Período entre dois partos consecutivos. O ideal é de 12-13 meses para maximizar a produção de leite.
              </div>
            </div>
          </div>
        </div>
        
        <!-- Saúde Animal -->
        <div class="card topic-card">
          <div class="topic-header" data-toggle="topic" data-target="saudeAnimal">
            <h5><i class="fas fa-heartbeat me-2"></i>Saúde Animal</h5>
            <i class="fas fa-chevron-down"></i>
          </div>
          <div class="topic-content" id="saudeAnimal">
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-stethoscope"></i>Mastite
              </div>
              <div class="termo-description">
                Inflamação da glândula mamária, geralmente causada por bactérias. É uma das doenças mais comuns e que mais causa prejuízos na pecuária leiteira.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-notes-medical"></i>CCS - Contagem de Células Somáticas
              </div>
              <div class="termo-description">
                Indicador da saúde do úbere. Valores elevados indicam possibilidade de mastite ou outros problemas de saúde.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-pills"></i>Período de Carência
              </div>
              <div class="termo-description">
                Tempo que deve ser respeitado entre a aplicação de medicamentos e a utilização do leite para consumo humano.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-syringe"></i>Vacinação
              </div>
              <div class="termo-description">
                Programa de imunização do rebanho contra doenças como febre aftosa, brucelose, raiva, entre outras.
              </div>
            </div>
          </div>
        </div>
        
        <!-- Nutrição e Alimentação -->
        <div class="card topic-card">
          <div class="topic-header" data-toggle="topic" data-target="nutricao">
            <h5><i class="fas fa-apple-alt me-2"></i>Nutrição e Alimentação</h5>
            <i class="fas fa-chevron-down"></i>
          </div>
          <div class="topic-content" id="nutricao">
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-seedling"></i>Volumosos
              </div>
              <div class="termo-description">
                Alimentos com alto teor de fibra, como pastagens, silagens, fenos e capins, que formam a base da alimentação do rebanho.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-weight"></i>Concentrados
              </div>
              <div class="termo-description">
                Alimentos com alta densidade energética e proteica, como milho, soja, farelos e rações comerciais, utilizados para complementar a dieta.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-calculator"></i>Conversão Alimentar
              </div>
              <div class="termo-description">
                Relação entre a quantidade de alimento consumido e a produção de leite. Quanto menor a conversão, mais eficiente é o animal.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-tint"></i>Sal Mineral
              </div>
              <div class="termo-description">
                Suplemento mineral essencial para o desenvolvimento e saúde dos animais, fornecendo minerais como cálcio, fósforo, sódio, entre outros.
              </div>
            </div>
          </div>
        </div>
        
        <!-- Manejo do Rebanho -->
        <div class="card topic-card">
          <div class="topic-header" data-toggle="topic" data-target="manejo">
            <h5><i class="fas fa-tasks me-2"></i>Manejo do Rebanho</h5>
            <i class="fas fa-chevron-down"></i>
          </div>
          <div class="topic-content" id="manejo">
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-sort-numeric-down"></i>Lotacao
              </div>
              <div class="termo-description">
                Número de animais por unidade de área (hectare). A lotação ideal varia conforme a qualidade da pastagem e o sistema de produção.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-arrows-alt-h"></i>Rotacao de Pastagens
              </div>
              <div class="termo-description">
                Sistema de manejo onde os animais são movidos entre diferentes piquetes para permitir a recuperação da pastagem.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-cut"></i>Descarte
              </div>
              <div class="termo-description">
                Remoção de animais do rebanho por baixa produção, problemas de saúde, idade avançada ou outros motivos.
              </div>
            </div>
            
            <div class="termo-item">
              <div class="termo-title">
                <i class="fas fa-sync-alt"></i>Taxa de Renovacao
              </div>
              <div class="termo-description">
                Percentual de animais que são substituídos no rebanho anualmente. Uma taxa adequada é de 25-30%.
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <div id="noResults" class="no-results" style="display: none;">
        <i class="fas fa-search"></i>
        <h4>Nenhum resultado encontrado</h4>
        <p>Tente usar outros termos de pesquisa ou verifique a ortografia.</p>
      </div>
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
    $(document).ready(function() {
      $('[data-toggle="topic"]').on('click', function() {
        const target = $(this).data('target');
        const content = $('#' + target);
        const icon = $(this).find('i.fa-chevron-down, i.fa-chevron-up');
        
        $('.topic-content').not(content).removeClass('active').slideUp();
        $('[data-toggle="topic"]').not(this).find('i').removeClass('fa-chevron-up').addClass('fa-chevron-down');
        
        content.slideToggle(300, function() {
          $(this).toggleClass('active');
          icon.toggleClass('fa-chevron-down fa-chevron-up');
        });
      });
      
      // Pesquisa no manual
      $('#searchButton').on('click', performSearch);
      $('#searchInput').on('keyup', function(e) {
        if (e.key === 'Enter') {
          performSearch();
        }
      });
      
      function performSearch() {
        const searchTerm = $('#searchInput').val().toLowerCase().trim();
        
        if (searchTerm === '') {
          $('.topic-card').show();
          $('.termo-item').show();
          $('.topic-content').removeClass('active').slideUp();
          $('[data-toggle="topic"]').find('i').removeClass('fa-chevron-up').addClass('fa-chevron-down');
          $('#noResults').hide();
          return;
        }
        
        let foundResults = false;
        $('.topic-card').hide();
        $('.termo-item').each(function() {
          const termoTitle = $(this).find('.termo-title').text().toLowerCase();
          const termoDescription = $(this).find('.termo-description').text().toLowerCase();
          
          if (termoTitle.includes(searchTerm) || termoDescription.includes(searchTerm)) {
            $(this).closest('.topic-card').show();
            $(this).show();

            if (termoTitle.includes(searchTerm)) {
              const regex = new RegExp(searchTerm, 'gi');
              const highlightedTitle = $(this).find('.termo-title').html().replace(regex, match => `<span class="highlight">${match}</span>`);
              $(this).find('.termo-title').html(highlightedTitle);
            }
            
            if (termoDescription.includes(searchTerm)) {
              const regex = new RegExp(searchTerm, 'gi');
              const highlightedDescription = $(this).find('.termo-description').html().replace(regex, match => `<span class="highlight">${match}</span>`);
              $(this).find('.termo-description').html(highlightedDescription);
            }
            
            $(this).closest('.topic-content').addClass('active').slideDown();
            $(this).closest('.topic-card').find('[data-toggle="topic"] i').removeClass('fa-chevron-down').addClass('fa-chevron-up');
            
            foundResults = true;
          } else {
            $(this).hide();
          }
        });
        
        if (foundResults) {
          $('#noResults').hide();
        } else {
          $('#noResults').show();
        }
      }
      
      $('.topic-card:first-child .topic-header').click();
    });
  </script>

</body>

</html>