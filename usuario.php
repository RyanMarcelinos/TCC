<?php
session_start();
if (empty($_SESSION['user_id'])) {
  header('Location: /index.html');
  exit;
}
require_once __DIR__ . '/private/php/conexao.php';

$userId = (int) $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare('
        SELECT ID_USUARIO, NOME_USU, EMAIL_USU, ENDERECO_USU, IMAGEM_PERFIL
        FROM tbusuario 
        WHERE ID_USUARIO = ?
    ');
    $stmt->execute([$userId]);
    $usuario = $stmt->fetch();
    
    if (!$usuario) {
        header('Location: logout.php');
        exit;
    }
} catch (PDOException $e) {
    $erro = "Erro ao carregar dados do usuário: " . $e->getMessage();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_usuario'])) {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $endereco = trim($_POST['endereco']);
    $senha_atual = $_POST['senha_atual'];
    $nova_senha = $_POST['nova_senha'];
    $confirmar_senha = $_POST['confirmar_senha'];

    try {
        $stmtSenha = $pdo->prepare('SELECT SENHA FROM tbusuario WHERE ID_USUARIO = ?');
        $stmtSenha->execute([$userId]);
        $usuarioSenha = $stmtSenha->fetch();
        
        if (!$usuarioSenha || !password_verify($senha_atual, $usuarioSenha['SENHA'])) {
            $erro = "Senha atual incorreta!";
        } else {
            $params = [$nome, $email, $endereco];
            $sql = "UPDATE tbusuario SET NOME_USU = ?, EMAIL_USU = ?, ENDERECO_USU = ?";
            
            if (!empty($nova_senha)) {
                if ($nova_senha !== $confirmar_senha) {
                    $erro = "As novas senhas não coincidem!";
                } else {
                    $sql .= ", SENHA = ?";
                    $params[] = password_hash($nova_senha, PASSWORD_DEFAULT);
                }
            }
            
            $sql .= " WHERE ID_USUARIO = ?";
            $params[] = $userId;
            
            $stmtUpdate = $pdo->prepare($sql);
            $stmtUpdate->execute($params);
            
            if (isset($_FILES['imagem_perfil']) && $_FILES['imagem_perfil']['error'] === UPLOAD_ERR_OK) {
                $extensao = strtolower(pathinfo($_FILES['imagem_perfil']['name'], PATHINFO_EXTENSION));
                $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($extensao, $extensoesPermitidas)) {
                    $imagemNome = uniqid() . '.' . $extensao;
                    $caminhoDestino = __DIR__ . '/private/uploads/usuarios/' . $imagemNome;
                    
                    if (!is_dir(dirname($caminhoDestino))) {
                        mkdir(dirname($caminhoDestino), 0777, true);
                    }
                    
                    if ($usuario['IMAGEM_PERFIL']) {
                        $caminhoAntigo = __DIR__ . '/private/uploads/usuarios/' . $usuario['IMAGEM_PERFIL'];
                        if (file_exists($caminhoAntigo)) {
                            unlink($caminhoAntigo);
                        }
                    }
                    
                    if (move_uploaded_file($_FILES['imagem_perfil']['tmp_name'], $caminhoDestino)) {
                        $stmtImagem = $pdo->prepare("UPDATE tbusuario SET IMAGEM_PERFIL = ? WHERE ID_USUARIO = ?");
                        $stmtImagem->execute([$imagemNome, $userId]);
                        $usuario['IMAGEM_PERFIL'] = $imagemNome;
                    }
                }
            }
            
            $stmt->execute([$userId]);
            $usuario = $stmt->fetch();
            
            $sucesso = "Dados atualizados com sucesso!";
        }
    } catch (PDOException $e) {
        $erro = "Erro ao atualizar dados: " . $e->getMessage();
    }
}

function h($s)
{
  return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

try {
    $stmtPropriedades = $pdo->prepare('
        SELECT ID_PROPRIEDADE, NOME_PROP 
        FROM tbpropriedade 
        WHERE COD_USUARIO = ? 
        ORDER BY NOME_PROP
    ');
    $stmtPropriedades->execute([$userId]);
    $propriedades = $stmtPropriedades->fetchAll();
} catch (PDOException $e) {
    $propriedades = [];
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
  <script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
  
  <link rel="stylesheet" href="private/css/menu.css">
  <title>Perfil do Usuário</title>
  <style>
    .user-container {
      max-width: 800px;
      margin: 0 auto;
      padding: 20px;
    }
    
    .user-card {
      border-radius: 15px;
      box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
      border: none;
      overflow: hidden;
    }
    
    .user-header {
      background: linear-gradient(135deg, #4f46e5, #7c3aed);
      color: white;
      padding: 30px;
      text-align: center;
    }
    
    .user-avatar {
      width: 120px;
      height: 120px;
      border-radius: 50%;
      border: 4px solid white;
      object-fit: cover;
      margin-bottom: 15px;
    }
    
    .user-body {
      padding: 30px;
    }
    
    .info-group {
      margin-bottom: 25px;
      padding-bottom: 15px;
      border-bottom: 1px solid #e9ecef;
    }
    
    .info-label {
      font-weight: 600;
      color: #4f46e5;
      margin-bottom: 5px;
      font-size: 0.9rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    
    .info-value {
      font-size: 1.1rem;
      color: #2d3748;
    }
    
    .btn-edit {
      background: linear-gradient(135deg, #4f46e5, #7c3aed);
      border: none;
      color: white;
      padding: 10px 25px;
      border-radius: 8px;
      font-weight: 600;
      transition: all 0.3s ease;
    }
    
    .btn-edit:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(79, 70, 229, 0.3);
      color: white;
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
    
    .upload-avatar {
      width: 150px;
      height: 150px;
      border-radius: 50%;
      border: 3px dashed #dee2e6;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 20px auto;
      cursor: pointer;
      overflow: hidden;
      position: relative;
    }
    
    .upload-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .upload-avatar:hover {
      border-color: #4f46e5;
    }
    
    .avatar-placeholder {
      text-align: center;
      color: #6c757d;
    }
    
    .avatar-placeholder i {
      font-size: 3rem;
      margin-bottom: 10px;
    }
    
    .password-section {
      background: #f8f9fa;
      border-radius: 10px;
      padding: 20px;
      margin-top: 20px;
    }
    
    .section-title {
      color: #4f46e5;
      font-weight: 600;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid #e9ecef;
    }
  </style>
</head>

<body>
  <!-- Modal Editar Usuário -->
  <div class="modal fade" id="modalEditarUsuario" tabindex="-1" role="dialog" aria-labelledby="modalEditarUsuarioLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalEditarUsuarioLabel">
            <i class="fas fa-user-edit me-2"></i>Editar Perfil
          </h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Fechar">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" id="formEditarUsuario">
          <input type="hidden" name="atualizar_usuario" value="1">
          <div class="modal-body">
            <?php if (isset($erro)): ?>
              <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo h($erro); ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
            <?php endif; ?>
            
            <?php if (isset($sucesso)): ?>
              <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo h($sucesso); ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
                  <span aria-hidden="true">&times;</span>
                </button>
              </div>
            <?php endif; ?>

            <div class="form-group text-center">
              <label class="d-block mb-3">Foto de Perfil</label>
              <div class="upload-avatar" id="uploadAvatar">
                <?php if ($usuario['IMAGEM_PERFIL']): ?>
                  <img src="private/uploads/usuarios/<?php echo h($usuario['IMAGEM_PERFIL']); ?>" id="previewAvatar" alt="Avatar">
                <?php else: ?>
                  <div class="avatar-placeholder">
                    <i class="fas fa-user"></i>
                    <div>Adicionar Foto</div>
                  </div>
                <?php endif; ?>
              </div>
              <input type="file" class="d-none" id="imagemPerfil" name="imagem_perfil" accept="image/*">
              <small class="form-text text-muted">Clique na imagem para alterar (JPG, PNG, GIF)</small>
            </div>

            <div class="form-group">
              <label for="nomeUsuario"><i class="fas fa-user me-2"></i>Nome Completo *</label>
              <input type="text" class="form-control" id="nomeUsuario" name="nome" 
                     value="<?php echo h($usuario['NOME_USU']); ?>" required>
            </div>

            <div class="form-group">
              <label for="emailUsuario"><i class="fas fa-envelope me-2"></i>Email *</label>
              <input type="email" class="form-control" id="emailUsuario" name="email" 
                     value="<?php echo h($usuario['EMAIL_USU']); ?>" required>
            </div>

            <div class="form-group">
              <label for="enderecoUsuario"><i class="fas fa-map-marker-alt me-2"></i>Endereço</label>
              <textarea class="form-control" id="enderecoUsuario" name="endereco" 
                        rows="3"><?php echo h($usuario['ENDERECO_USU'] ?? ''); ?></textarea>
            </div>

            <div class="password-section">
              <h6 class="section-title"><i class="fas fa-lock me-2"></i>Alteração de Senha</h6>
              
              <div class="form-group">
                <label for="senhaAtual">Senha Atual *</label>
                <input type="password" class="form-control" id="senhaAtual" name="senha_atual" 
                       placeholder="Digite sua senha atual para confirmar alterações" required>
                <small class="form-text text-muted">É necessário confirmar sua senha atual para fazer alterações.</small>
              </div>

              <div class="form-group">
                <label for="novaSenha">Nova Senha</label>
                <input type="password" class="form-control" id="novaSenha" name="nova_senha" 
                       placeholder="Deixe em branco para manter a senha atual">
              </div>

              <div class="form-group">
                <label for="confirmarSenha">Confirmar Nova Senha</label>
                <input type="password" class="form-control" id="confirmarSenha" name="confirmar_senha" 
                       placeholder="Repita a nova senha">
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

  <nav id="sidebar">
    <div id="sidebar_content">
      <div id="user">
        <?php if ($usuario['IMAGEM_PERFIL']): ?>
          <img src="private/uploads/usuarios/<?php echo h($usuario['IMAGEM_PERFIL']); ?>" id="user_avatar" alt="Avatar">
        <?php else: ?>
          <img src="public/imagens/madu.jpg" id="user_avatar" alt="Avatar">
        <?php endif; ?>

        <p id="user_infos">
          <span class="item-description">
            <?php echo h($usuario['NOME_USU']); ?>
          </span>
          <span class="item-description">
            <?php echo h($usuario['EMAIL_USU']); ?>
          </span>
        </p>
      </div>

      <ul id="side_items">
        <?php if (!empty($propriedades)): ?>
          <li class="side-item">
            <a href="propriedadescad.php">
              <i class="fas fa-home"></i>
              <span class="item-description">
                Minhas Propriedades
              </span>
            </a>
          </li>
        <?php endif; ?>
        
        <?php foreach ($propriedades as $prop): ?>
          <li class="side-item">
            <a href="gerenciamentoPropriedades.php?id=<?php echo urlencode($prop['ID_PROPRIEDADE']); ?>">
              <i class="fas fa-warehouse"></i>
              <span class="item-description">
                <?php echo h($prop['NOME_PROP']); ?>
              </span>
            </a>
          </li>
        <?php endforeach; ?>

        <li class="side-item active">
          <a href="#">
            <i class="fa-solid fa-user"></i>
            <span class="item-description">
              Meu Perfil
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
    <div class="user-container">
      <div class="text-center mb-4">
        <h1 class="titulo" style="text-align: center; font-weight: 640; font-size: 40px;">Meu Perfil</h1>
        <p class="text-muted">Gerencie suas informações pessoais</p>
      </div>

      <div class="card user-card">
        <div class="user-header">
          <?php if ($usuario['IMAGEM_PERFIL']): ?>
            <img src="private/uploads/usuarios/<?php echo h($usuario['IMAGEM_PERFIL']); ?>" class="user-avatar" alt="Avatar">
          <?php else: ?>
            <div class="user-avatar bg-white d-flex align-items-center justify-content-center">
              <i class="fas fa-user fa-3x text-primary"></i>
            </div>
          <?php endif; ?>
          <h3><?php echo h($usuario['NOME_USU']); ?></h3>
          <p class="mb-0"><?php echo h($usuario['EMAIL_USU']); ?></p>
        </div>
        
        <div class="user-body">
          <div class="info-group">
            <div class="info-label">Nome Completo</div>
            <div class="info-value"><?php echo h($usuario['NOME_USU']); ?></div>
          </div>
          
          <div class="info-group">
            <div class="info-label">Email</div>
            <div class="info-value"><?php echo h($usuario['EMAIL_USU']); ?></div>
          </div>
          
          <div class="info-group">
            <div class="info-label">Endereço</div>
            <div class="info-value">
              <?php echo !empty($usuario['ENDERECO_USU']) ? h($usuario['ENDERECO_USU']) : '<span class="text-muted">Não informado</span>'; ?>
            </div>
          </div>
          
          <div class="info-group">
            <div class="info-label">ID do Usuário</div>
            <div class="info-value">#<?php echo h($usuario['ID_USUARIO']); ?></div>
          </div>
          
          <div class="text-center mt-4">
            <button type="button" class="btn btn-edit" data-toggle="modal" data-target="#modalEditarUsuario">
              <i class="fas fa-user-pen me-2"></i>Editar Perfil
            </button>
          </div>
        </div>
      </div>
    </div>
  </main>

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
      $('#uploadAvatar').on('click', function() {
        $('#imagemPerfil').click();
      });
      
      $('#imagemPerfil').on('change', function(e) {
        const file = e.target.files[0];
        if (file) {
          const reader = new FileReader();
          reader.onload = function(e) {
            $('#uploadAvatar').html('<img src="' + e.target.result + '" id="previewAvatar" alt="Avatar">');
          }
          reader.readAsDataURL(file);
        }
      });
      
      $('#formEditarUsuario').on('submit', function(e) {
        const novaSenha = $('#novaSenha').val();
        const confirmarSenha = $('#confirmarSenha').val();
        
        if (novaSenha !== '' && novaSenha !== confirmarSenha) {
          e.preventDefault();
          alert('As novas senhas não coincidem!');
          $('#confirmarSenha').focus();
        }
      });
      setTimeout(function() {
        $('.alert').alert('close');
      }, 5000);
      
      <?php if (isset($sucesso)): ?>
        $('#modalEditarUsuario').on('hidden.bs.modal', function() {
          location.reload();
        });
      <?php endif; ?>
    });
  </script>

</body>

</html>