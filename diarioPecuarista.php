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

try {
    $stmtCategorias = $pdo->prepare("
        SELECT ID_CATEGORIA, NOME_CATEGORIA, COR_CATEGORIA 
        FROM tbcategorias 
        WHERE COD_USUARIO = ? 
        ORDER BY NOME_CATEGORIA ASC
    ");
    $stmtCategorias->execute([$userId]);
    $categorias = $stmtCategorias->fetchAll();
} catch (PDOException $e) {
    error_log("Erro ao buscar categorias: " . $e->getMessage());
    $categorias = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['criar_categoria'])) {
    $nomeCategoria = trim($_POST['nome_categoria']);
    $corCategoria = $_POST['cor_categoria'] ?? '#4f46e5';

    if (!empty($nomeCategoria)) {
        try {
            $stmtInsertCategoria = $pdo->prepare("
                INSERT INTO tbcategorias 
                (NOME_CATEGORIA, COR_CATEGORIA, COD_USUARIO) 
                VALUES (?, ?, ?)
            ");
            $stmtInsertCategoria->execute([$nomeCategoria, $corCategoria, $userId]);
            
            $stmtCategorias->execute([$userId]);
            $categorias = $stmtCategorias->fetchAll();
            
        } catch (PDOException $e) {
            $erroCategoria = "Erro ao criar categoria: " . $e->getMessage();
        }
    }
}

if (isset($_GET['excluir_categoria'])) {
    $categoriaId = (int) $_GET['excluir_categoria'];
    
    try {
        $stmtVerifica = $pdo->prepare("
            SELECT COUNT(*) as total 
            FROM tbcategorias 
            WHERE ID_CATEGORIA = ? AND COD_USUARIO = ?
        ");
        $stmtVerifica->execute([$categoriaId, $userId]);
        $categoriaExiste = $stmtVerifica->fetch()['total'] > 0;
        
        if ($categoriaExiste) {
            $stmtUpdateNotas = $pdo->prepare("
                UPDATE tbnotas 
                SET COD_CATEGORIA = NULL 
                WHERE COD_CATEGORIA = ? AND COD_USUARIO = ?
            ");
            $stmtUpdateNotas->execute([$categoriaId, $userId]);
            
            $stmtDelete = $pdo->prepare("
                DELETE FROM tbcategorias 
                WHERE ID_CATEGORIA = ? AND COD_USUARIO = ?
            ");
            $stmtDelete->execute([$categoriaId, $userId]);
            
            header("Location: diarioPecuarista.php?id=$propId&categoria_excluida=1");
            exit;
        } else {
            $erro = "Categoria não encontrada ou não pertence a você.";
        }
    } catch (PDOException $e) {
        $erro = "Erro ao excluir categoria: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['criar_nota'])) {
  $titulo = trim($_POST['titulo']);
  $conteudo = trim($_POST['conteudo']);
  
  $categoriaId = null;
  if (isset($_POST['categoria_id']) && $_POST['categoria_id'] !== '') {
    $categoriaId = (int) $_POST['categoria_id'];
    
    $stmtVerificaCategoria = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM tbcategorias 
        WHERE ID_CATEGORIA = ? AND COD_USUARIO = ?
    ");
    $stmtVerificaCategoria->execute([$categoriaId, $userId]);
    $categoriaExiste = $stmtVerificaCategoria->fetch()['total'] > 0;
    
    if (!$categoriaExiste) {
        $erro = "A categoria selecionada não existe ou não pertence a você.";
        $categoriaId = null;
    }
  }

  $imagemNome = null;
  if (isset($_FILES['imagem_nota']) && $_FILES['imagem_nota']['error'] === UPLOAD_ERR_OK) {
    $extensao = strtolower(pathinfo($_FILES['imagem_nota']['name'], PATHINFO_EXTENSION));
    $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif'];

    if (in_array($extensao, $extensoesPermitidas)) {
      $imagemNome = uniqid() . '.' . $extensao;
      $caminhoDestino = __DIR__ . '/private/uploads/notas/' . $imagemNome;

      if (!is_dir(dirname($caminhoDestino))) {
        mkdir(dirname($caminhoDestino), 0777, true);
      }

      if (move_uploaded_file($_FILES['imagem_nota']['tmp_name'], $caminhoDestino)) {
      }
    }
  }

  try {
    $stmtInsert = $pdo->prepare("
            INSERT INTO tbnotas 
            (TITULO_NOTA, CONTEUDO_NOTA, IMAGEM_NOTA, DATA_NOTA, COD_USUARIO, COD_PROPRIEDADE, COD_CATEGORIA) 
            VALUES (?, ?, ?, NOW(), ?, ?, ?)
        ");
    
    $stmtInsert->execute([$titulo, $conteudo, $imagemNome, $userId, $propId, $categoriaId]);

    header("Location: diarioPecuarista.php?id=$propId&sucesso=1");
    exit;
  } catch (PDOException $e) {
    $erro = "Erro ao criar nota: " . $e->getMessage();
    error_log("Erro detalhado ao criar nota: " . $e->getMessage());
  }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_nota'])) {
  $notaId = (int) $_POST['nota_id'];
  $titulo = trim($_POST['titulo']);
  $conteudo = trim($_POST['conteudo']);
  
  $categoriaId = null;
  if (isset($_POST['categoria_id']) && $_POST['categoria_id'] !== '') {
    $categoriaId = (int) $_POST['categoria_id'];
  }

  $imagemNome = $_POST['imagem_atual'] ?? null;
  
  if (isset($_FILES['imagem_nota']) && $_FILES['imagem_nota']['error'] === UPLOAD_ERR_OK) {
    $extensao = strtolower(pathinfo($_FILES['imagem_nota']['name'], PATHINFO_EXTENSION));
    $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif'];

    if (in_array($extensao, $extensoesPermitidas)) {
      $imagemNome = uniqid() . '.' . $extensao;
      $caminhoDestino = __DIR__ . '/private/uploads/notas/' . $imagemNome;

      if (!is_dir(dirname($caminhoDestino))) {
        mkdir(dirname($caminhoDestino), 0777, true);
      }

      if (move_uploaded_file($_FILES['imagem_nota']['tmp_name'], $caminhoDestino)) {
        if ($_POST['imagem_atual']) {
          $caminhoAntigo = __DIR__ . '/private/uploads/notas/' . $_POST['imagem_atual'];
          if (file_exists($caminhoAntigo)) {
            unlink($caminhoAntigo);
          }
        }
      }
    }
  }

  try {
    $stmtUpdate = $pdo->prepare("
        UPDATE tbnotas 
        SET TITULO_NOTA = ?, CONTEUDO_NOTA = ?, IMAGEM_NOTA = ?, COD_CATEGORIA = ?
        WHERE ID_NOTA = ? AND COD_USUARIO = ?
    ");
    
    $stmtUpdate->execute([$titulo, $conteudo, $imagemNome, $categoriaId, $notaId, $userId]);

    header("Location: diarioPecuarista.php?id=$propId&editado=1");
    exit;
  } catch (PDOException $e) {
    $erro = "Erro ao editar nota: " . $e->getMessage();
  }
}

if (isset($_GET['excluir_nota'])) {
  $notaId = (int) $_GET['excluir_nota'];

  try {
    $stmtImagem = $pdo->prepare("SELECT IMAGEM_NOTA FROM tbnotas WHERE ID_NOTA = ? AND COD_USUARIO = ?");
    $stmtImagem->execute([$notaId, $userId]);
    $nota = $stmtImagem->fetch();

    if ($nota && $nota['IMAGEM_NOTA']) {
      $caminhoImagem = __DIR__ . '/private/uploads/notas/' . $nota['IMAGEM_NOTA'];
      if (file_exists($caminhoImagem)) {
        unlink($caminhoImagem);
      }
    }

    $stmtDelete = $pdo->prepare("DELETE FROM tbnotas WHERE ID_NOTA = ? AND COD_USUARIO = ?");
    $stmtDelete->execute([$notaId, $userId]);

    header("Location: diarioPecuarista.php?id=$propId&excluido=1");
    exit;
  } catch (PDOException $e) {
    $erro = "Erro ao excluir nota: " . $e->getMessage();
  }
}

$filtroCategoria = isset($_GET['categoria']) ? $_GET['categoria'] : 'todas';
$termoPesquisa = isset($_GET['pesquisa']) ? trim($_GET['pesquisa']) : '';

try {
  $sql = "
        SELECT n.ID_NOTA, n.TITULO_NOTA, n.CONTEUDO_NOTA, n.IMAGEM_NOTA, n.DATA_NOTA,
               c.ID_CATEGORIA, c.NOME_CATEGORIA, c.COR_CATEGORIA
        FROM tbnotas n
        LEFT JOIN tbcategorias c ON n.COD_CATEGORIA = c.ID_CATEGORIA
        WHERE n.COD_USUARIO = ? AND n.COD_PROPRIEDADE = ? 
  ";
  
  $params = [$userId, $propId];
  
  if ($filtroCategoria !== 'todas') {
    if ($filtroCategoria === 'sem') {
      $sql .= " AND n.COD_CATEGORIA IS NULL";
    } else {
      $sql .= " AND n.COD_CATEGORIA = ?";
      $params[] = (int) $filtroCategoria;
    }
  }
  
  if (!empty($termoPesquisa)) {
    $sql .= " AND (n.TITULO_NOTA LIKE ? OR n.CONTEUDO_NOTA LIKE ?)";
    $termoLike = "%" . $termoPesquisa . "%";
    $params[] = $termoLike;
    $params[] = $termoLike;
  }
  
  $sql .= " ORDER BY n.DATA_NOTA DESC";
  
  $stmtNotas = $pdo->prepare($sql);
  $stmtNotas->execute($params);
  $notas = $stmtNotas->fetchAll();

} catch (PDOException $e) {
  error_log("Erro ao buscar notas: " . $e->getMessage());
  $notas = [];
}

function h($s)
{
  return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function limitarTexto($texto, $limite = 150)
{
  if (strlen($texto) <= $limite) {
    return $texto;
  }
  return substr($texto, 0, $limite) . '...';
}

function formatarData($data)
{
  return date('d/m/Y H:i', strtotime($data));
}

$totalNotas = count($notas);
$notasPorPagina = 5;
$totalPaginas = ceil($totalNotas / $notasPorPagina);
$paginaAtual = isset($_GET['pagina']) ? max(1, min($totalPaginas, (int)$_GET['pagina'])) : 1;
$inicio = ($paginaAtual - 1) * $notasPorPagina;
$notasPagina = array_slice($notas, $inicio, $notasPorPagina);

function buildUrl($baseParams = []) {
    $params = $_GET;
    foreach ($baseParams as $key => $value) {
        $params[$key] = $value;
    }
    return 'diarioPecuarista.php?' . http_build_query($params);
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
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css"
    integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ=="
    crossorigin="anonymous" referrerpolicy="no-referrer" />
  <script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">

  <link rel="stylesheet" type="text/css" href="private/css/menu.css">
  <script defer src="private/js/menu.js"></script>

  <title>Cownect - Diário</title>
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

    .card-nota {
      transition: all 0.3s ease;
      height: 100%;
      min-height: 400px;
      border: 1px solid #e9ecef;
      border-radius: 12px;
      overflow: hidden;
    }

    .card-nota:hover {
      transform: translateY(-8px);
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15) !important;
      border-color: #4f46e5;
    }

    .card-img-top {
      height: 200px;
      object-fit: cover;
      width: 100%;
    }

    .card-img-placeholder {
      height: 200px;
      background: linear-gradient(135deg, #f8f9fa, #e9ecef);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #6c757d;
      font-size: 3rem;
    }

    .texto-preview {
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
      line-height: 1.4;
    }

    .modal-header {
      background: linear-gradient(135deg, #4f46e5, #7c3aed);
      color: white;
      border-bottom: none;
    }

    .modal-header .close {
      color: white;
      opacity: 0.8;
    }

    .modal-header .close:hover {
      opacity: 1;
      color: white;
    }

    .empty-state {
      text-align: center;
      padding: 60px 20px;
      color: #6c757d;
    }

    .empty-state i {
      font-size: 4rem;
      margin-bottom: 20px;
      color: #dee2e6;
    }

    .card-data {
      color: #6c757d;
      font-size: 0.85rem;
    }

    .notas-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
      gap: 1.5rem;
      padding: 1rem 0;
    }

    .btn-group .btn {
      border-radius: 6px;
      margin: 0 2px;
    }

    .card-body {
      display: flex;
      flex-direction: column;
      padding: 1.25rem;
    }

    .card-title {
      font-size: 1.1rem;
      font-weight: 600;
      margin-bottom: 0.75rem;
      color: #2d3748;
      line-height: 1.3;
    }

    .card-text {
      flex-grow: 1;
      margin-bottom: 1rem;
    }

    .page-title {
      text-align: center;
      font-weight: 700;
      margin-bottom: 1rem;
      color: #2d3748;
    }

    .search-container {
      max-width: 500px;
      margin: 0 auto 2rem auto;
    }

    .categoria-badge {
      font-size: 0.75rem;
      padding: 0.25rem 0.5rem;
      border-radius: 20px;
      margin-bottom: 0.5rem;
      display: inline-block;
    }

    .filtros-container {
      background: #f8f9fa;
      border-radius: 10px;
      padding: 1.5rem;
      margin-bottom: 2rem;
    }

    .categoria-item {
      cursor: pointer;
      transition: all 0.3s ease;
      border-radius: 8px;
      padding: 0.5rem;
      margin: 0.25rem 0;
      text-decoration: none;
      display: inline-block;
      color: inherit;
    }

    .categoria-item:hover {
      background: #e9ecef;
      text-decoration: none;
      color: inherit;
    }

    .categoria-item.active {
      background: #4f46e5;
      color: white;
    }

    .color-preview {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      display: inline-block;
      margin-right: 0.5rem;
      border: 2px solid #dee2e6;
    }

    .paginacao-container {
      margin-top: 2rem;
      padding-top: 1rem;
      border-top: 1px solid #e9ecef;
    }

    .page-item.active .page-link {
      background-color: #4f46e5;
      border-color: #4f46e5;
    }

    .page-link {
      color: #4f46e5;
    }

    .page-link:hover {
      color: #3730a3;
    }

    .contador-pagina {
      font-size: 0.9rem;
      color: #6c757d;
    }

    .upload-area {
      border: 2px dashed #dee2e6;
      border-radius: 0.375rem;
      transition: all 0.3s ease;
    }

    .upload-area.dragover {
      border-color: #4f46e5;
      background-color: #f8f9fa;
    }

    .nota-conteudo {
      line-height: 1.8;
      font-size: 1.1rem;
      color: #374151;
      white-space: pre-line;
    }

    .nota-header {
      border-bottom: 2px solid #e5e7eb;
      padding-bottom: 1rem;
      margin-bottom: 1.5rem;
    }

    .nota-imagem {
      max-height: 400px;
      width: auto;
      border-radius: 12px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .nota-metadata {
      background: #f8f9fa;
      border-radius: 8px;
      padding: 1rem;
      margin-top: 1.5rem;
    }

    @media (max-width: 768px) {
      .notas-grid {
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1rem;
      }
      
      .card-nota {
        min-height: 380px;
      }

      .page-title {
        font-size: 1.8rem;
      }

      .pagination {
        flex-wrap: wrap;
      }

      .page-item {
        margin-bottom: 0.5rem;
      }
    }

    @media (max-width: 576px) {
      .notas-grid {
        grid-template-columns: 1fr;
      }

      .page-title {
        font-size: 1.5rem;
      }

      .filtros-container {
        padding: 1rem;
      }

      .categoria-item {
        font-size: 0.9rem;
        padding: 0.4rem 0.8rem;
      }
    }
  </style>
</head>

<body>

  <!-- Modal Criar Nota -->
  <div class="modal fade" id="modalCriarNota" tabindex="-1" role="dialog" aria-labelledby="modalCriarNotaLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalCriarNotaLabel">
            <i class="fas fa-plus-circle me-2"></i>Criar Nova Nota
          </h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" id="formCriarNota">
          <input type="hidden" name="criar_nota" value="1">
          <div class="modal-body">
            <?php if (isset($erro) && isset($_POST['criar_nota'])): ?>
              <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo h($erro); ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
            <?php endif; ?>

            <div class="form-group">
              <label for="tituloNota"><i class="fas fa-heading me-2"></i>Título da Nota *</label>
              <input type="text" class="form-control" id="tituloNota" name="titulo"
                placeholder="Digite o título da nota" required maxlength="45">
              <div class="form-text">
                <span id="contadorTitulo">0/45</span> caracteres
              </div>
            </div>

            <div class="form-group">
              <label for="categoriaNota"><i class="fas fa-tag me-2"></i>Categoria</label>
              <select class="form-control" id="categoriaNota" name="categoria_id">
                <option value="">Sem categoria</option>
                <?php foreach ($categorias as $categoria): ?>
                  <option value="<?php echo h($categoria['ID_CATEGORIA']); ?>">
                    <?php echo h($categoria['NOME_CATEGORIA']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <small class="form-text text-muted">
                <a href="#" data-toggle="modal" data-target="#modalCriarCategoria">Gerenciar categorias</a>
              </small>
            </div>

            <div class="form-group">
              <label for="imagemNota"><i class="fas fa-image me-2"></i>Imagem de Apoio</label>
              <div class="upload-area border-2 border-dashed rounded-3 p-4 text-center bg-light" id="uploadArea">
                <div id="previewContainer" class="mb-3" style="display: none;">
                  <img id="previewImagem" class="img-fluid rounded shadow-sm" style="max-height: 200px;">
                </div>

                <div id="uploadContent">
                  <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                  <h5 class="text-muted">Arraste uma imagem ou clique para selecionar</h5>
                  <p class="text-muted small mb-3">PNG, JPG, GIF até 5MB</p>
                  <input type="file" class="d-none" id="imagemNota" name="imagem_nota" accept="image/*">
                  <button type="button" class="btn btn-outline-primary"
                    onclick="document.getElementById('imagemNota').click()">
                    <i class="fas fa-folder-open me-2"></i>Selecionar Imagem
                  </button>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center mt-2">
                <small class="form-text text-muted">Formatos: JPG, JPEG, PNG, GIF (opcional)</small>
                <button type="button" id="btnRemoverImagem" class="btn btn-sm btn-outline-danger"
                  style="display: none;">
                  <i class="fas fa-times me-1"></i>Remover
                </button>
              </div>
            </div>

            <div class="form-group">
              <label for="conteudoNota"><i class="fas fa-file-alt me-2"></i>Conteúdo da Nota *</label>
              <textarea class="form-control" id="conteudoNota" name="conteudo" rows="8"
                placeholder="Descreva aqui os detalhes da sua nota..." required
                style="min-height: 200px; resize: vertical;"></textarea>
              <div class="form-text">
                <span id="contadorConteudo">0</span> caracteres
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
              <i class="fas fa-times me-2"></i>Cancelar
            </button>
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-save me-2"></i>Salvar Nota
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Editar Nota -->
  <div class="modal fade" id="modalEditarNota" tabindex="-1" role="dialog" aria-labelledby="modalEditarNotaLabel"
    aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalEditarNotaLabel">
            <i class="fas fa-edit me-2"></i>Editar Nota
          </h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" id="formEditarNota">
          <input type="hidden" name="editar_nota" value="1">
          <input type="hidden" name="nota_id" id="editarNotaId">
          <input type="hidden" name="imagem_atual" id="imagemAtual">
          <div class="modal-body">
            <div class="form-group">
              <label for="editarTituloNota"><i class="fas fa-heading me-2"></i>Título da Nota *</label>
              <input type="text" class="form-control" id="editarTituloNota" name="titulo" required maxlength="45">
              <div class="form-text">
                <span id="contadorEditarTitulo">0/45</span> caracteres
              </div>
            </div>

            <div class="form-group">
              <label for="editarCategoriaNota"><i class="fas fa-tag me-2"></i>Categoria</label>
              <select class="form-control" id="editarCategoriaNota" name="categoria_id">
                <option value="">Sem categoria</option>
                <?php foreach ($categorias as $categoria): ?>
                  <option value="<?php echo h($categoria['ID_CATEGORIA']); ?>">
                    <?php echo h($categoria['NOME_CATEGORIA']); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="form-group">
              <label for="editarImagemNota"><i class="fas fa-image me-2"></i>Imagem de Apoio</label>
              <div class="upload-area border-2 border-dashed rounded-3 p-4 text-center bg-light" id="editarUploadArea">
                <div id="editarPreviewContainer" class="mb-3">
                  <img id="editarPreviewImagem" class="img-fluid rounded shadow-sm" style="max-height: 200px;">
                </div>

                <div id="editarUploadContent">
                  <i class="fas fa-cloud-upload-alt fa-3x text-muted mb-3"></i>
                  <h5 class="text-muted">Arraste uma imagem ou clique para selecionar</h5>
                  <p class="text-muted small mb-3">PNG, JPG, GIF até 5MB</p>
                  <input type="file" class="d-none" id="editarImagemNota" name="imagem_nota" accept="image/*">
                  <button type="button" class="btn btn-outline-primary"
                    onclick="document.getElementById('editarImagemNota').click()">
                    <i class="fas fa-folder-open me-2"></i>Selecionar Imagem
                  </button>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center mt-2">
                <small class="form-text text-muted">Deixe em branco para manter a imagem atual</small>
                <button type="button" id="btnRemoverEditarImagem" class="btn btn-sm btn-outline-danger">
                  <i class="fas fa-times me-1"></i>Remover
                </button>
              </div>
            </div>

            <div class="form-group">
              <label for="editarConteudoNota"><i class="fas fa-file-alt me-2"></i>Conteúdo da Nota *</label>
              <textarea class="form-control" id="editarConteudoNota" name="conteudo" rows="8" required
                style="min-height: 200px; resize: vertical;"></textarea>
              <div class="form-text">
                <span id="contadorEditarConteudo">0</span> caracteres
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
              <i class="fas fa-times me-2"></i>Cancelar
            </button>
            <button type="submit" class="btn btn-primary">
              <i class="fas fa-save me-2"></i>Salvar Alterações
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Gerenciar Categorias -->
  <div class="modal fade" id="modalCriarCategoria" tabindex="-1" role="dialog" aria-labelledby="modalCriarCategoriaLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalCriarCategoriaLabel">
                    <i class="fas fa-tags me-2"></i>Gerenciar Categorias
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            
            <div class="modal-body">
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="fas fa-plus-circle me-2"></i>Criar Nova Categoria</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="criar_categoria" value="1">
                            
                            <?php if (isset($erroCategoria)): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <?php echo h($erroCategoria); ?>
                                    <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                            <?php endif; ?>

                            <div class="form-group">
                                <label for="nomeCategoria">Nome da Categoria *</label>
                                <input type="text" class="form-control" id="nomeCategoria" name="nome_categoria" 
                                       placeholder="Digite o nome da categoria" required maxlength="50">
                            </div>

                            <div class="form-group">
                                <label for="corCategoria">Cor da Categoria</label>
                                <div class="d-flex align-items-center">
                                    <span class="color-preview" id="colorPreview" style="background-color: #4f46e5;"></span>
                                    <input type="color" class="form-control" id="corCategoria" name="cor_categoria" 
                                           value="#4f46e5" style="max-width: 100px;">
                                </div>
                            </div>
                            
                            <div class="text-right">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Criar Categoria
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-light">
                        <h6 class="mb-0"><i class="fas fa-list me-2"></i>Suas Categorias (<?php echo count($categorias); ?>)</h6>
                    </div>
                    <div class="card-body">
                        <?php if (empty($categorias)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-tags fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Nenhuma categoria criada ainda.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Nome</th>
                                            <th>Cor</th>
                                            <th width="100">Ações</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categorias as $categoria): ?>
                                            <tr>
                                                <td>
                                                    <i class="fas fa-tag me-2" style="color: <?php echo h($categoria['COR_CATEGORIA']); ?>"></i>
                                                    <?php echo h($categoria['NOME_CATEGORIA']); ?>
                                                </td>
                                                <td>
                                                    <span class="color-preview" style="background-color: <?php echo h($categoria['COR_CATEGORIA']); ?>"></span>
                                                    <small class="text-muted"><?php echo h($categoria['COR_CATEGORIA']); ?></small>
                                                </td>
                                                <td>
                                                    <a href="diarioPecuarista.php?id=<?php echo $propId; ?>&excluir_categoria=<?php echo $categoria['ID_CATEGORIA']; ?>" 
                                                       class="btn btn-sm btn-outline-danger btn-excluir-categoria"
                                                       title="Excluir categoria">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="alert alert-info mt-3">
                                <small>
                                    <i class="fas fa-info-circle me-2"></i>
                                    Ao excluir uma categoria, as notas que a utilizam ficarão sem categoria.
                                </small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
                    <i class="fas fa-times me-2"></i>Fechar
                </button>
            </div>
        </div>
    </div>
  </div>

  <!-- Modal Visualizar Nota -->
  <div class="modal fade" id="modalVisualizarNota" tabindex="-1" role="dialog"
    aria-labelledby="modalVisualizarNotaLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalVisualizarNotaLabel"></h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="nota-header">
            <div id="notaCategoria" class="mb-2"></div>
            <div class="d-flex justify-content-between align-items-center">
              <small class="text-muted" id="notaData"></small>
              <button type="button" class="btn btn-outline-primary btn-sm" id="btnEditarNota">
                <i class="fas fa-edit me-1"></i>Editar
              </button>
            </div>
          </div>
          
          <div id="notaImagemContainer" class="mb-4 text-center"></div>
          
          <div class="nota-conteudo" id="notaConteudo"></div>
          
          <div class="nota-metadata">
            <small class="text-muted">
              <i class="fas fa-calendar me-1"></i>
              Criada em: <span id="notaDataCriacao"></span>
            </small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-dismiss="modal">
            <i class="fas fa-times me-2"></i>Fechar
          </button>
        </div>
      </div>
    </div>
  </div>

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

        <li class="side-item active">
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

  <main class="main-content">
    <?php if (isset($_GET['sucesso']) && $_GET['sucesso'] == 1): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        Nota criada com sucesso!
        <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['editado']) && $_GET['editado'] == 1): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        Nota editada com sucesso!
        <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['excluido']) && $_GET['excluido'] == 1): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        Nota excluída com sucesso!
        <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['categoria_excluida']) && $_GET['categoria_excluida'] == 1): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert">
        Categoria excluída com sucesso! As notas que usavam esta categoria agora estão sem categoria.
        <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
    <?php endif; ?>

    <div class="text-center mb-4">
      <h1 class="titulo" style="text-align: center; font-weight: 640; font-size: 40px;">Diário do Pecuarista</h1>
      <p class="text-muted">Organize suas anotações e observações da propriedade</p>
    </div>

    <div class="filtros-container">
      <form method="GET" action="" id="formFiltros">
        <input type="hidden" name="id" value="<?php echo $propId; ?>">
        <div class="row">
          <div class="col-md-6">
            <div class="search-container">
              <div class="input-group">
                <input type="text" id="campoPesquisa" name="pesquisa" class="form-control" 
                       placeholder="Pesquisar nas notas..." value="<?php echo h($termoPesquisa); ?>">
                <div class="input-group-append">
                  <button class="btn btn-outline-primary" type="submit" id="btnPesquisar">
                    <i class="fas fa-search"></i>
                  </button>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="d-flex justify-content-between align-items-center">
              <div class="stat-card bg-light p-3 rounded text-center flex-fill mr-3">
                <h4 class="text-primary mb-0"><?php echo $totalNotas; ?></h4>
                <small class="text-muted">Notas <?php echo $filtroCategoria !== 'todas' || !empty($termoPesquisa) ? 'Filtradas' : 'Totais'; ?></small>
              </div>
              <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modalCriarNota">
                <i class="fas fa-plus me-2"></i>Nova Nota
              </button>
            </div>
          </div>
        </div>

        <div class="row mt-3">
          <div class="col-12">
            <label class="font-weight-bold mb-2">Filtrar por categoria:</label>
            <div class="d-flex flex-wrap gap-2" id="filtrosCategoria">
              <a href="<?php echo buildUrl(['categoria' => 'todas', 'pagina' => 1]); ?>" 
                 class="categoria-item <?php echo $filtroCategoria == 'todas' ? 'active' : ''; ?>" 
                 data-categoria="todas">
                <i class="fas fa-layer-group me-1"></i>Todas as notas
              </a>
              <a href="<?php echo buildUrl(['categoria' => 'sem', 'pagina' => 1]); ?>" 
                 class="categoria-item <?php echo $filtroCategoria == 'sem' ? 'active' : ''; ?>" 
                 data-categoria="sem">
                <i class="fas fa-tag me-1"></i>Sem categoria
              </a>
              <?php foreach ($categorias as $categoria): ?>
                <a href="<?php echo buildUrl(['categoria' => $categoria['ID_CATEGORIA'], 'pagina' => 1]); ?>" 
                   class="categoria-item <?php echo $filtroCategoria == $categoria['ID_CATEGORIA'] ? 'active' : ''; ?>" 
                   data-categoria="<?php echo h($categoria['ID_CATEGORIA']); ?>"
                   style="border-left: 4px solid <?php echo h($categoria['COR_CATEGORIA']); ?>">
                  <i class="fas fa-tag me-1"></i><?php echo h($categoria['NOME_CATEGORIA']); ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <?php if ($filtroCategoria !== 'todas' || !empty($termoPesquisa)): ?>
        <div class="row mt-3">
          <div class="col-12 text-center">
            <a href="diarioPecuarista.php?id=<?php echo $propId; ?>" class="btn btn-outline-secondary btn-sm">
              <i class="fas fa-times me-1"></i>Limpar Filtros
            </a>
          </div>
        </div>
        <?php endif; ?>
      </form>
    </div>

    <div class="card mb-4">
      <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
        <h3 class="mb-0"><i class="fas fa-book me-2"></i>Minhas Notas</h3>
        <div>
          <button type="button" class="btn btn-light btn-sm" data-toggle="modal" data-target="#modalCriarCategoria">
            <i class="fas fa-tags me-2"></i>Gerenciar Categorias
          </button>
        </div>
      </div>
      <div class="card-body">
        <?php if (empty($notas)): ?>
          <div class="empty-state">
            <i class="fas fa-book-open"></i>
            <h4>Nenhuma nota encontrada</h4>
            <p class="mb-4">
              <?php if ($filtroCategoria !== 'todas' || !empty($termoPesquisa)): ?>
                Tente ajustar os filtros ou termos de pesquisa.
              <?php else: ?>
                Comece criando sua primeira nota para organizar suas anotações.
              <?php endif; ?>
            </p>
            <?php if ($filtroCategoria !== 'todas' || !empty($termoPesquisa)): ?>
              <a href="diarioPecuarista.php?id=<?php echo $propId; ?>" class="btn btn-outline-primary mr-2">
                <i class="fas fa-times me-2"></i>Limpar Filtros
              </a>
            <?php endif; ?>
            <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modalCriarNota">
              <i class="fas fa-plus me-2"></i>Criar Primeira Nota
            </button>
          </div>
        <?php else: ?>
          <div class="notas-grid" id="gridNotas">
            <?php foreach ($notasPagina as $nota): ?>
              <div class="card card-nota shadow-sm">
                <?php if ($nota['IMAGEM_NOTA']): ?>
                  <img src="private/uploads/notas/<?php echo h($nota['IMAGEM_NOTA']); ?>" class="card-img-top"
                    alt="Imagem da nota">
                <?php else: ?>
                  <div class="card-img-placeholder">
                    <i class="fas fa-file-alt"></i>
                  </div>
                <?php endif; ?>

                <div class="card-body d-flex flex-column">
                  <?php if ($nota['NOME_CATEGORIA']): ?>
                    <span class="categoria-badge" style="background-color: <?php echo h($nota['COR_CATEGORIA']); ?>; color: white;">
                      <i class="fas fa-tag me-1"></i><?php echo h($nota['NOME_CATEGORIA']); ?>
                    </span>
                  <?php endif; ?>

                  <h5 class="card-title"><?php echo h($nota['TITULO_NOTA']); ?></h5>
                  <p class="card-text texto-preview flex-grow-1 text-muted">
                    <?php echo nl2br(h(limitarTexto($nota['CONTEUDO_NOTA'], 120))); ?>
                  </p>

                  <div class="mt-auto">
                    <small class="card-data d-block mb-2">
                      <i class="fas fa-calendar me-1"></i><?php echo formatarData($nota['DATA_NOTA']); ?>
                    </small>

                    <div class="btn-group w-100">
                      <button type="button" class="btn btn-outline-primary btn-sm flex-fill visualizar-nota"
                        data-id="<?php echo h($nota['ID_NOTA']); ?>"
                        data-titulo="<?php echo h($nota['TITULO_NOTA']); ?>"
                        data-conteudo="<?php echo h($nota['CONTEUDO_NOTA']); ?>"
                        data-imagem="<?php echo $nota['IMAGEM_NOTA'] ? 'private/uploads/notas/' . h($nota['IMAGEM_NOTA']) : ''; ?>"
                        data-categoria="<?php echo h($nota['NOME_CATEGORIA']); ?>"
                        data-cor-categoria="<?php echo h($nota['COR_CATEGORIA']); ?>"
                        data-categoria-id="<?php echo h($nota['ID_CATEGORIA']); ?>"
                        data-data="<?php echo formatarData($nota['DATA_NOTA']); ?>">
                        <i class="fas fa-eye me-1"></i> Ver
                      </button>
                      <a href="diarioPecuarista.php?id=<?php echo $propId; ?>&excluir_nota=<?php echo $nota['ID_NOTA']; ?>"
                        class="btn btn-outline-danger btn-sm flex-fill btn-excluir-nota"
                        onclick="return confirm('Tem certeza que deseja excluir esta nota?')">
                        <i class="fas fa-trash me-1"></i> Excluir
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <?php if ($totalNotas > 5): ?>
          <div class="paginacao-container">
            <nav aria-label="Navegação de páginas">
              <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $paginaAtual == 1 ? 'disabled' : ''; ?>">
                  <a class="page-link" href="<?php echo buildUrl(['pagina' => $paginaAtual - 1]); ?>" 
                     <?php echo $paginaAtual == 1 ? 'tabindex="-1" aria-disabled="true"' : ''; ?>>
                    <i class="fas fa-chevron-left me-1"></i>Anterior
                  </a>
                </li>

                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                  <li class="page-item <?php echo $i == $paginaAtual ? 'active' : ''; ?>">
                    <a class="page-link" href="<?php echo buildUrl(['pagina' => $i]); ?>">
                      <?php echo $i; ?>
                    </a>
                  </li>
                <?php endfor; ?>

                <li class="page-item <?php echo $paginaAtual == $totalPaginas ? 'disabled' : ''; ?>">
                  <a class="page-link" href="<?php echo buildUrl(['pagina' => $paginaAtual + 1]); ?>" 
                     <?php echo $paginaAtual == $totalPaginas ? 'tabindex="-1" aria-disabled="true"' : ''; ?>>
                    Próximo<i class="fas fa-chevron-right ms-1"></i>
                  </a>
                </li>
              </ul>
            </nav>
            <div class="text-center mt-2">
              <small class="text-muted contador-pagina">
                Mostrando <?php echo $inicio + 1; ?>-<?php echo min($inicio + $notasPorPagina, $totalNotas); ?> 
                de <?php echo $totalNotas; ?> notas
                <?php if ($filtroCategoria !== 'todas'): ?>
                  <br><span class="badge badge-info">Filtro: <?php 
                    if ($filtroCategoria === 'sem') {
                      echo 'Sem categoria';
                    } else {
                      foreach ($categorias as $cat) {
                        if ($cat['ID_CATEGORIA'] == $filtroCategoria) {
                          echo h($cat['NOME_CATEGORIA']);
                          break;
                        }
                      }
                    }
                  ?></span>
                <?php endif; ?>
              </small>
            </div>
          </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </main>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.3/umd/popper.min.js"
    integrity="sha384-ZMP7rVo3mIykV+2+9J3UJ46jBk0WLaUAdn689aCwoqbBJiSnjAK/l8WvCWPIPm49"
    crossorigin="anonymous"></script>
  <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.1.3/js/bootstrap.min.js"
    integrity="sha384-ChfqqxuZUCnJSK3+MXmPNIyE6ZbWh2IMqE241rYiqJxyMiZ6OW/JmZQ5stwEULTy"
    crossorigin="anonymous"></script>

  <script>

    function sairDoSistema() {
    if (confirm('Tem certeza que deseja sair do sistema?')) {
        window.location.href = 'logout.php';
    }
    return false;
    }
    $(document).ready(function () {
      let notaAtual = null;

      $('#tituloNota').on('input', function () {
        const count = $(this).val().length;
        $('#contadorTitulo').text(count + '/45');
      });

      $('#conteudoNota').on('input', function () {
        const count = $(this).val().length;
        $('#contadorConteudo').text(count);
      });

      $('#editarTituloNota').on('input', function () {
        const count = $(this).val().length;
        $('#contadorEditarTitulo').text(count + '/45');
      });

      $('#editarConteudoNota').on('input', function () {
        const count = $(this).val().length;
        $('#contadorEditarConteudo').text(count);
      });

      $('#imagemNota').on('change', function (e) {
        const file = e.target.files[0];
        if (file) {
          const reader = new FileReader();
          reader.onload = function (e) {
            $('#previewImagem').attr('src', e.target.result);
            $('#previewContainer').show();
            $('#uploadContent').hide();
            $('#btnRemoverImagem').show();
          }
          reader.readAsDataURL(file);
        }
      });

      $('#btnRemoverImagem').on('click', function () {
        $('#imagemNota').val('');
        $('#previewContainer').hide();
        $('#uploadContent').show();
        $(this).hide();
      });

      $('#editarImagemNota').on('change', function (e) {
        const file = e.target.files[0];
        if (file) {
          const reader = new FileReader();
          reader.onload = function (e) {
            $('#editarPreviewImagem').attr('src', e.target.result);
            $('#editarPreviewContainer').show();
            $('#editarUploadContent').hide();
          }
          reader.readAsDataURL(file);
        }
      });

      $('#btnRemoverEditarImagem').on('click', function () {
        $('#editarImagemNota').val('');
        $('#editarPreviewContainer').hide();
        $('#editarUploadContent').show();
        $('#imagemAtual').val('');
      });

      const uploadArea = document.getElementById('uploadArea');
      const fileInput = document.getElementById('imagemNota');

      ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, preventDefaults, false);
      });

      function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
      }

      ['dragenter', 'dragover'].forEach(eventName => {
        uploadArea.addEventListener(eventName, highlight, false);
      });

      ['dragleave', 'drop'].forEach(eventName => {
        uploadArea.addEventListener(eventName, unhighlight, false);
      });

      function highlight() {
        uploadArea.style.backgroundColor = '#e0e7ff';
        uploadArea.style.borderColor = '#4f46e5';
      }

      function unhighlight() {
        uploadArea.style.backgroundColor = '';
        uploadArea.style.borderColor = '';
      }

      uploadArea.addEventListener('drop', handleDrop, false);

      function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        fileInput.files = files;
        $('#imagemNota').trigger('change');
      }

      $('.visualizar-nota').on('click', function () {
        const id = $(this).data('id');
        const titulo = $(this).data('titulo');
        const conteudo = $(this).data('conteudo');
        const imagem = $(this).data('imagem');
        const data = $(this).data('data');
        const categoria = $(this).data('categoria');
        const corCategoria = $(this).data('cor-categoria');
        const categoriaId = $(this).data('categoria-id');

        notaAtual = {
          id: id,
          titulo: titulo,
          conteudo: conteudo,
          imagem: imagem,
          categoria: categoria,
          corCategoria: corCategoria,
          categoriaId: categoriaId
        };

        $('#modalVisualizarNotaLabel').text(titulo);
        $('#notaConteudo').html(conteudo.replace(/\n/g, '<br>'));
        $('#notaData').html('<i class="fas fa-calendar me-1"></i>' + data);
        $('#notaDataCriacao').text(data);

        if (categoria) {
          $('#notaCategoria').html(`
            <span class="badge" style="background-color: ${corCategoria}; color: white;">
              <i class="fas fa-tag me-1"></i>${categoria}
            </span>
          `);
        } else {
          $('#notaCategoria').empty();
        }

        $('#notaImagemContainer').empty();

        if (imagem) {
          $('#notaImagemContainer').html(
            '<img src="' + imagem + '" class="nota-imagem" alt="Imagem da nota">'
          );
        }

        $('#modalVisualizarNota').modal('show');
      });

      $('#btnEditarNota').on('click', function() {
        if (!notaAtual) return;

        $('#modalVisualizarNota').modal('hide');
        
        $('#editarNotaId').val(notaAtual.id);
        $('#editarTituloNota').val(notaAtual.titulo);
        $('#editarConteudoNota').val(notaAtual.conteudo);
        $('#editarCategoriaNota').val(notaAtual.categoriaId || '');
        
        $('#contadorEditarTitulo').text(notaAtual.titulo.length + '/45');
        $('#contadorEditarConteudo').text(notaAtual.conteudo.length);

        if (notaAtual.imagem) {
          $('#editarPreviewImagem').attr('src', notaAtual.imagem);
          $('#editarPreviewContainer').show();
          $('#editarUploadContent').hide();
          $('#imagemAtual').val(notaAtual.imagem.split('/').pop());
        } else {
          $('#editarPreviewContainer').hide();
          $('#editarUploadContent').show();
          $('#imagemAtual').val('');
        }

        setTimeout(() => {
          $('#modalEditarNota').modal('show');
        }, 300);
      });

      $('.btn-excluir-categoria').on('click', function(e) {
          if (!confirm('Tem certeza que deseja excluir esta categoria?\n\nAs notas que usam esta categoria ficarão sem categoria.')) {
              e.preventDefault();
          }
      });

      $('#corCategoria').on('input', function() {
          $('#colorPreview').css('background-color', $(this).val());
      });

      $('#modalCriarNota').on('hidden.bs.modal', function () {
        $('#formCriarNota')[0].reset();
        $('#previewContainer').hide();
        $('#uploadContent').show();
        $('#btnRemoverImagem').hide();
        $('#contadorTitulo').text('0/45');
        $('#contadorConteudo').text('0');
      });

      $('#modalEditarNota').on('hidden.bs.modal', function () {
        notaAtual = null;
      });

      setTimeout(function () {
        $('.alert').alert('close');
      }, 5000);

      $('#modalCriarCategoria').on('hidden.bs.modal', function() {
        if ($('input[name="criar_categoria"]').val() === '1') {
          location.reload();
        }
      });

      let searchTimeout;
      $('#campoPesquisa').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
          $('#formFiltros').submit();
        }, 500);
      });
    });
  </script>

</body>

</html>