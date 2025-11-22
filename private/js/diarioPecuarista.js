class GerenciadorNotas {
    constructor() {
        this.notasPorPagina = 5;
        this.paginaAtual = 1;
        this.totalNotas = 0;
        this.filtroCategoriaAtual = 'todas';
        this.termoPesquisaAtual = '';
        this.init();
    }

    init() {
        console.log('Inicializando sistema de notas...');
        this.inicializarEventos();
        this.inicializarContadores();
        this.inicializarUpload();
        this.configurarPesquisaEFiltros();
        this.configurarPaginacao();
        this.verificarNotas();
    }

    inicializarEventos() {
        console.log('Configurando eventos...');
        
        $('#modalCriarNota').on('shown.bs.modal', () => {
            console.log('Modal de criação aberto');
            this.limparFormulario();
        });
        
        $('#modalCriarNota').on('hidden.bs.modal', () => {
            console.log('Modal de criação fechado');
            this.limparFormulario();
        });

        $(document).on('click', '.visualizar-nota', (e) => this.visualizarNota(e));

        $(document).on('click', '.btn-excluir-nota', (e) => this.confirmarExclusao(e));

        $(document).on('click', '.pagina-btn', (e) => this.mudarPagina(e));

        this.configurarSubmissao();

        this.inicializarAlertas();

        this.inicializarSistemaCategorias();
    }

    inicializarSistemaCategorias() {
        console.log('Inicializando sistema de categorias...');

        $('#corCategoria').on('input', function() {
            $('#colorPreview').css('background-color', $(this).val());
        });

        $('#modalCriarCategoria').on('hidden.bs.modal', () => {
            if ($('input[name="criar_categoria"]').val() === '1') {
                location.reload();
            }
        });
    }

    configurarPesquisaEFiltros() {
        console.log('Configurando sistema de pesquisa e filtros...');

        $('#campoPesquisa').on('input', () => {
            this.termoPesquisaAtual = $('#campoPesquisa').val().toLowerCase();
            this.filtrarNotas();
        });

        $('#btnPesquisar').on('click', () => {
            this.termoPesquisaAtual = $('#campoPesquisa').val().toLowerCase();
            this.filtrarNotas();
        });

        $(document).on('click', '.categoria-item', (e) => {
            $('.categoria-item').removeClass('active');
            $(e.currentTarget).addClass('active');
            this.filtroCategoriaAtual = $(e.currentTarget).data('categoria');
            this.filtrarNotas();
        });
    }

    filtrarNotas() {
        console.log('Filtrando notas...', {
            pesquisa: this.termoPesquisaAtual,
            categoria: this.filtroCategoriaAtual
        });

        const notas = $('.card-nota');
        let notasVisiveis = 0;

        notas.each((index, element) => {
            const nota = $(element);
            const titulo = nota.data('titulo').toLowerCase();
            const conteudo = nota.data('conteudo').toLowerCase();
            const categoria = nota.data('categoria');

            const correspondePesquisa = this.termoPesquisaAtual === '' || 
                                      titulo.includes(this.termoPesquisaAtual) || 
                                      conteudo.includes(this.termoPesquisaAtual);

            let correspondeCategoria = false;
            if (this.filtroCategoriaAtual === 'todas') {
                correspondeCategoria = true;
            } else if (this.filtroCategoriaAtual === 'sem') {
                correspondeCategoria = categoria === 'sem';
            } else {
                correspondeCategoria = categoria === this.filtroCategoriaAtual.toString();
            }

            if (correspondePesquisa && correspondeCategoria) {
                nota.show();
                notasVisiveis++;
            } else {
                nota.hide();
            }
        });

        $('#contadorResultados').text(notasVisiveis + ' notas');
        
        this.mostrarMensagemSemResultados(notasVisiveis);
        
        this.configurarPaginacao();
    }

    mostrarMensagemSemResultados(notasVisiveis) {
        if (notasVisiveis === 0) {
            if ($('#sem-resultados').length === 0) {
                $('#gridNotas').append(`
                    <div class="col-12 text-center py-5" id="sem-resultados">
                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">Nenhuma nota encontrada</h4>
                        <p class="text-muted">Tente ajustar os filtros ou termos de pesquisa.</p>
                    </div>
                `);
            }
        } else {
            $('#sem-resultados').remove();
        }
    }

    inicializarContadores() {
        console.log('Configurando contadores...');
        
        // Contador do título - CORRIGIDO
        $('#tituloNota').on('input', function() {
            const count = $(this).val().length;
            const max = 45;
            $('#contadorTitulo').text(count + '/' + max);
            
            if (count > max) {
                $('#contadorTitulo').addClass('atingido');
                $(this).val($(this).val().substring(0, max));
            } else {
                $('#contadorTitulo').removeClass('atingido');
            }
        });

        // Contador do conteúdo - CORRIGIDO
        $('#conteudoNota').on('input', function() {
            const count = $(this).val().length;
            $('#contadorConteudo').text(count);
        });
    }

    inicializarUpload() {
        console.log('Configurando upload...');
        
        const fileInput = $('#imagemNota');
        const previewContainer = $('#previewContainer');
        const previewImagem = $('#previewImagem');
        const btnRemover = $('#btnRemoverImagem');
        const uploadContent = $('#uploadContent');

        $('#uploadArea').on('click', (e) => {
            if (!$(e.target).is('button')) {
                fileInput.click();
            }
        });

        fileInput.on('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImagem.attr('src', e.target.result);
                    previewContainer.show();
                    uploadContent.hide();
                    btnRemover.show();
                };
                reader.readAsDataURL(file);
            }
        });

        // Remover imagem
        btnRemover.on('click', function() {
            fileInput.val('');
            previewContainer.hide();
            uploadContent.show();
            btnRemover.hide();
        });

        // Drag and drop
        this.inicializarDragDrop();
    }

    inicializarDragDrop() {
        const uploadArea = $('#uploadArea')[0];
        const fileInput = $('#imagemNota')[0];

        if (!uploadArea) return;

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, this.prevenirPadrao, false);
        });

        ['dragenter', 'dragover'].forEach(eventName => {
            uploadArea.addEventListener(eventName, () => this.destacarArea(), false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, () => this.removerDestaque(), false);
        });

        uploadArea.addEventListener('drop', (e) => this.manipularDrop(e), false);
    }

    prevenirPadrao(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    destacarArea() {
        $('#uploadArea').css({
            'border-color': '#4f46e5',
            'background-color': '#e0e7ff'
        });
    }

    removerDestaque() {
        $('#uploadArea').css({
            'border-color': '',
            'background-color': ''
        });
    }

    manipularDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        
        if (files.length > 0) {
            $('#imagemNota')[0].files = files;
            $('#imagemNota').trigger('change');
        }
    }

    inicializarAlertas() {
        console.log('Configurando alertas...');
        
        // Fechar alertas automaticamente após 5 segundos
        setTimeout(() => {
            $('.alert').alert('close');
        }, 5000);

        // Fechar alertas ao clicar no X
        $('.alert .close').on('click', function() {
            $(this).closest('.alert').alert('close');
        });
    }

    verificarNotas() {
        this.totalNotas = $('.card-nota').length;
        console.log(`Total de notas encontradas: ${this.totalNotas}`);
    }

    configurarPaginacao() {
        const notasVisiveis = $('.card-nota:visible').length;
        const totalPaginas = Math.ceil(notasVisiveis / this.notasPorPagina);
        
        console.log(`Configurando paginação: ${notasVisiveis} notas visíveis, ${totalPaginas} páginas`);
        
        if (totalPaginas > 1) {
            this.criarPaginacao(totalPaginas);
            this.mostrarPagina(1);
        } else {
            $('.paginacao').hide();
            // Mostrar todas as notas visíveis se não precisa d paginação
            $('.card-nota:visible').show();
        }
    }

    criarPaginacao(totalPaginas) {
        console.log(`Criando paginação com ${totalPaginas} páginas`);
        
        let paginacaoHTML = '';
        
        paginacaoHTML += '<button class="pagina-btn" data-pagina="anterior">&laquo; Anterior</button>';
        
        for (let i = 1; i <= totalPaginas; i++) {
            const ativa = i === 1 ? 'ativa' : '';
            paginacaoHTML += `<button class="pagina-btn ${ativa}" data-pagina="${i}">${i}</button>`;
        }
        
        paginacaoHTML += '<button class="pagina-btn" data-pagina="proximo">Próximo &raquo;</button>';
        
        paginacaoHTML += `<span class="pagina-info">Página 1 de ${totalPaginas}</span>`;
        
        $('.paginacao').html(paginacaoHTML).show();
    }

    mudarPagina(e) {
        e.preventDefault();
        
        const botao = $(e.target);
        const acao = botao.data('pagina');
        const totalPaginas = Math.ceil($('.card-nota:visible').length / this.notasPorPagina);
        
        let novaPagina = this.paginaAtual;
        
        if (acao === 'anterior' && this.paginaAtual > 1) {
            novaPagina = this.paginaAtual - 1;
        } else if (acao === 'proximo' && this.paginaAtual < totalPaginas) {
            novaPagina = this.paginaAtual + 1;
        } else if (!isNaN(acao)) {
            novaPagina = parseInt(acao);
        }
        
        if (novaPagina !== this.paginaAtual) {
            console.log(`Mudando para página ${novaPagina}`);
            this.mostrarPagina(novaPagina);
        }
    }

    mostrarPagina(pagina) {
        const totalPaginas = Math.ceil($('.card-nota:visible').length / this.notasPorPagina);
        
        console.log(`Mostrando página ${pagina} de ${totalPaginas}`);
        
        $('.card-nota:visible').hide();
        
        const inicio = (pagina - 1) * this.notasPorPagina;
        const fim = inicio + this.notasPorPagina;
        
        $('.card-nota:visible').slice(inicio, fim).show();
        
        this.paginaAtual = pagina;
        this.atualizarBotoesPaginacao(pagina, totalPaginas);
        
        console.log(`Mostrando notas ${inicio + 1} a ${Math.min(fim, $('.card-nota:visible').length)}`);
    }

    atualizarBotoesPaginacao(paginaAtual, totalPaginas) {
        $('.pagina-btn').removeClass('ativa');
        $(`.pagina-btn[data-pagina="${paginaAtual}"]`).addClass('ativa');
        $('.pagina-info').text(`Página ${paginaAtual} de ${totalPaginas}`);
        $('.pagina-btn[data-pagina="anterior"]').prop('disabled', paginaAtual === 1);
        $('.pagina-btn[data-pagina="proximo"]').prop('disabled', paginaAtual === totalPaginas);
    }

    visualizarNota(e) {
        e.preventDefault();
        console.log('Visualizando nota...');
        
        const botao = $(e.currentTarget);
        const titulo = botao.data('titulo');
        const conteudo = botao.data('conteudo');
        const imagem = botao.data('imagem');
        const data = botao.data('data');
        const categoria = botao.data('categoria');
        const corCategoria = botao.data('cor-categoria');

        console.log('Dados da nota:', { titulo, conteudo, imagem, data, categoria });

        // Configurar modal de visualização
        $('#modalVisualizarNotaLabel').text(titulo);
        $('#notaConteudo').html(this.formatarConteudo(conteudo));
        $('#notaData').html(`<i class="fas fa-calendar me-2"></i>${data}`);

        // Configurar categoria se existir
        if (categoria && corCategoria) {
            $('#notaCategoria').html(`
                <span class="badge" style="background-color: ${corCategoria}; color: white;">
                    <i class="fas fa-tag me-1"></i>${categoria}
                </span>
            `);
        } else {
            $('#notaCategoria').empty();
        }

        const containerImagem = $('#notaImagemContainer');
        containerImagem.empty();

        if (imagem && imagem !== '') {
            containerImagem.html(`
                <img src="${imagem}" class="img-fluid rounded shadow-lg mb-3" 
                     alt="Imagem da nota" style="max-height: 300px; width: auto;">
            `);
        }

        // Mostrar modal
        $('#modalVisualizarNota').modal('show');
    }

    formatarConteudo(conteudo) {
        return $('<div>').text(conteudo).html().replace(/\n/g, '<br>');
    }

    confirmarExclusao(e) {
        e.preventDefault();
        console.log('Confirmando exclusão...');
        
        const link = $(e.currentTarget);
        const url = link.attr('href');

        if (confirm('Tem certeza que deseja excluir esta nota? Esta ação não pode ser desfeita.')) {
            console.log('Excluindo nota...');
            window.location.href = url;
        }
    }

    configurarSubmissao() {
        console.log('Configurando submissão do formulário...');
        
        $('#formCriarNota').on('submit', (e) => {
            console.log('Formulário submetido...');
            
            if (this.validarFormulario()) {
                console.log('Formulário válido, submetendo...');
                this.mostrarLoading();
            } else {
                console.log('Formulário inválido, impedindo submissão...');
                e.preventDefault();
            }
        });
    }

    validarFormulario() {
        console.log('Validando formulário...');
        
        let valido = true;
        const titulo = $('#tituloNota').val().trim();
        const conteudo = $('#conteudoNota').val().trim();

        this.limparValidacoes();

        if (titulo === '') {
            this.marcarInvalido('#tituloNota', 'O título é obrigatório.');
            valido = false;
        } else if (titulo.length > 45) {
            this.marcarInvalido('#tituloNota', 'O título deve ter no máximo 45 caracteres.');
            valido = false;
        } else {
            this.marcarValido('#tituloNota');
        }

        if (conteudo === '') {
            this.marcarInvalido('#conteudoNota', 'O conteúdo é obrigatório.');
            valido = false;
        } else {
            this.marcarValido('#conteudoNota');
        }

        console.log('Formulário válido:', valido);
        return valido;
    }

    marcarInvalido(seletor, mensagem) {
        const elemento = $(seletor);
        elemento.addClass('is-invalid');
        elemento.next('.invalid-feedback').remove();
        elemento.after(`<div class="invalid-feedback">${mensagem}</div>`);
    }

    marcarValido(seletor) {
        const elemento = $(seletor);
        elemento.removeClass('is-invalid');
        elemento.addClass('is-valid');
    }

    limparValidacoes() {
        $('.form-control').removeClass('is-invalid is-valid');
        $('.invalid-feedback').remove();
    }

    mostrarLoading() {
        console.log('Mostrando estado de loading...');
        
        const botao = $('#formCriarNota button[type="submit"]');
        const textoOriginal = botao.html();
        
        botao.prop('disabled', true);
        botao.html(`
            <div class="spinner-border spinner-border-sm me-2" role="status">
                <span class="sr-only">Carregando...</span>
            </div>
            Salvando...
        `);

        setTimeout(() => {
            botao.prop('disabled', false);
            botao.html(textoOriginal);
        }, 3000);
    }

    limparFormulario() {
        console.log('Limpando formulário...');
        $('#formCriarNota')[0].reset();
        $('#previewContainer').hide();
        $('#uploadContent').show();
        $('#btnRemoverImagem').hide();
        $('#contadorTitulo').text('0/45');
        $('#contadorConteudo').text('0');
        this.limparValidacoes();
    }

    mostrarErro(mensagem) {
        console.error('Erro:', mensagem);
        this.mostrarAlerta(mensagem, 'danger');
    }

    mostrarSucesso(mensagem) {
        console.log('Sucesso:', mensagem);
        this.mostrarAlerta(mensagem, 'success');
    }

    mostrarAlerta(mensagem, tipo) {
        const alerta = $(`
            <div class="alert alert-${tipo} alert-dismissible fade show" role="alert">
                <i class="fas fa-${tipo === 'success' ? 'check' : 'exclamation'}-circle me-2"></i>
                ${mensagem}
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        `);
        
        $('main').prepend(alerta);
        
        setTimeout(() => {
            alerta.alert('close');
        }, 5000);
    }

    // Método para limpar filtros
    limparFiltros() {
        $('#campoPesquisa').val('');
        this.termoPesquisaAtual = '';
        $('.categoria-item').removeClass('active');
        $('.categoria-item[data-categoria="todas"]').addClass('active');
        this.filtroCategoriaAtual = 'todas';
        this.filtrarNotas();
    }
}

// ===== INICIALIZAÇÃO QUANDO O DOCUMENTO ESTIVER PRONTO =====
$(document).ready(function() {
    console.log('Documento pronto - inicializando sistema de notas...');
    
    try {
        // Inicializar gerenciador de notas
        const gerenciadorNotas = new GerenciadorNotas();
        $('<style>').text(`
            .contador.atingido {
                color: #ef4444;
                font-weight: 600;
            }
            .is-invalid {
                border-color: #ef4444 !important;
            }
            .is-valid {
                border-color: #10b981 !important;
            }
            .invalid-feedback {
                display: block;
                width: 100%;
                margin-top: 0.25rem;
                font-size: 0.875rem;
                color: #ef4444;
            }
            .pagina-btn:disabled {
                opacity: 0.5;
                cursor: not-allowed;
            }
            .pagina-btn:disabled:hover {
                background: white;
                border-color: #d1d5db;
                color: #374151;
            }
            .categoria-item {
                cursor: pointer;
                transition: all 0.3s ease;
            }
            .categoria-item:hover {
                background: #e9ecef;
            }
            .categoria-item.active {
                background: #4f46e5;
                color: white;
            }
        `).appendTo('head');
        
        console.log('✅ Sistema de notas inicializado com sucesso!');
        
    } catch (error) {
        console.error('❌ Erro ao inicializar sistema de notas:', error);
    }
});

// ===== FUNÇÕES GLOBAIS PARA USO EXTERNO =====
function abrirModalCriacao() {
    $('#modalCriarNota').modal('show');
}

function fecharModalCriacao() {
    $('#modalCriarNota').modal('hide');
}

function abrirModalCategoria() {
    $('#modalCriarCategoria').modal('show');
}

function recarregarNotas() {
    location.reload();
}

function limparFiltros() {
    if (window.gerenciadorNotas) {
        window.gerenciadorNotas.limparFiltros();
    }
}

// Exportar para uso global
if (typeof window !== 'undefined') {
    window.GerenciadorNotas = GerenciadorNotas;
    window.abrirModalCriacao = abrirModalCriacao;
    window.fecharModalCriacao = fecharModalCriacao;
    window.abrirModalCategoria = abrirModalCategoria;
    window.recarregarNotas = recarregarNotas;
    window.limparFiltros = limparFiltros;
}