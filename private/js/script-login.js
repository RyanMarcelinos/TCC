const accordions = document.querySelectorAll('.accordion');

accordions.forEach(accordion => {
   accordion.addEventListener('click', () => {
    const body = accordion.querySelector('.accordion-body');
    body.classList.toggle('active');
});
});

// Função de masccara de email: regras da mascara
// - Não possuir espaços
// - Possuir exatamente um '@'
// - Possuir pelo menos um caractere antes do '@'
// - Possuir pelo menos um caractere depois do '@'
// - Possuir pelo menos um ponto depois do '@' e pelo menos um caractere após esse ponto
function validateEmail(email) {
  if (!email) return false;
  if (/\s/.test(email)) return false; // não pode ter espaços

  const firstAt = email.indexOf('@');
  const lastAt = email.lastIndexOf('@');
  if (firstAt <= 0) return false; // precisa ter caractere antes do @ e existir @
  if (firstAt !== lastAt) return false; // apenas um @

  const afterAt = email.slice(firstAt + 1);
  if (afterAt.length === 0) return false; // precisa ter algo depois do @

  const dotIndex = afterAt.indexOf('.');
  if (dotIndex <= 0) return false; // precisa ter ponto e pelo menos um caractere entre @ e o ponto
  if (dotIndex === afterAt.length - 1) return false; // precisa ter algo depois o ponto

  return true;
}


const emailInputs = document.querySelectorAll('input[type="email"]');
emailInputs.forEach(input => {
  input.addEventListener('keydown', (e) => {
    if (e.key === ' ') e.preventDefault();
  });


  input.addEventListener('paste', (e) => {
    e.preventDefault();
    const pasted = (e.clipboardData || window.clipboardData).getData('text');
    const cleaned = pasted.replace(/\s+/g, '');
    const start = input.selectionStart || 0;
    const end = input.selectionEnd || 0;
    input.value = input.value.slice(0, start) + cleaned + input.value.slice(end);
    input.dispatchEvent(new Event('input'));
  });

  input.addEventListener('input', () => {
    const val = input.value;
    if (validateEmail(val)) {
      input.classList.remove('is-danger'); // Bulma class visual (opcional)
      input.setCustomValidity(''); // limpa mensagem de validade
    } else {
      input.classList.add('is-danger');
      input.setCustomValidity('Email inválido. Verifique o formato (sem espaços, um @, ponto após o domínio, etc.).');
    }
  });
});

function showInlineAuthMessage(containerId, type, message) {
  const container = document.getElementById(containerId);
  if (!container) return;

  // criar alerta dismissible Bootstrap 4
  const alertDiv = document.createElement('div');
  alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
  alertDiv.setAttribute('role', 'alert');
  alertDiv.style.marginBottom = '0';
  alertDiv.innerHTML = `
    ${escapeHtml(message)}
    <button type="button" class="close" data-dismiss="alert" aria-label="Fechar">
      <span aria-hidden="true">&times;</span>
    </button>
  `;

  container.innerHTML = '';
  container.appendChild(alertDiv);

  if (window.history && history.replaceState) {
    try {
      const url = new URL(window.location.href);
      url.search = '';
      history.replaceState(null, '', url.toString());
    } catch (e) {
    }
  }
}

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', () => {

  const params = new URLSearchParams(window.location.search || '');
  if (!params) return;

  if (params.has('login')) {
    const v = params.get('login');
    let msg = 'Falha no login.';
    let type = 'danger';
    if (v === 'missing') msg = 'Preencha e-mail e senha.';
    if (v === 'notfound') msg = 'Usuário não encontrado.';
    if (v === 'badpass') msg = 'Senha incorreta.';
    showInlineAuthMessage('auth-message-login', type, msg);
  }

  if (params.has('register')) {
    const v = params.get('register');
    let msg = 'Falha no cadastro.';
    let type = 'danger';
    if (v === 'missing') msg = 'Preencha todos os campos.';
    if (v === 'invalid_email') msg = 'E-mail inválido.';
    if (v === 'exists') msg = 'E-mail já cadastrado.';
    if (v === 'success') {
      msg = 'Cadastro realizado com sucesso. Você já está logado.';
      type = 'success';
    }
    showInlineAuthMessage('auth-message-register', type, msg);
  }
});

