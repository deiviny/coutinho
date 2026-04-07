var tabelaProdutos, tabelaMovs;
var unidades = [], categorias = [], usuariosLista = [];
var PODE_ESCOLHER_EXECUTOR = (PERFIL_USUARIO === 'administrador' || PERFIL_USUARIO === 'estoque');

$(function() {
    inicializarTabelas();
    carregarAuxiliares(function() {
        carregarProdutos();
    });
    if (PODE_ESCOLHER_EXECUTOR) {
        carregarUsuariosMovimentacao();
    }
    bindEventos();
});

// ----------------------------------------------------------------
// Tabelas
// ----------------------------------------------------------------

function inicializarTabelas() {
    tabelaProdutos = $('#tabelaProdutos').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[2, 'asc']], pageLength: 25, dom: 'Blfrtip',
        buttons: [
            { extend: 'excelHtml5', text: '<i class="fas fa-file-excel"></i> Excel', className: 'btn btn-success btn-sm', exportOptions: { columns: ':not(.no-export)' } },
            { extend: 'pdfHtml5',   text: '<i class="fas fa-file-pdf"></i> PDF',     className: 'btn btn-danger btn-sm',  exportOptions: { columns: ':not(.no-export)' }, orientation: 'landscape' }
        ]
    });

    tabelaMovs = $('#tabelaMovimentacoes').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[6, 'desc']], pageLength: 25, dom: 'lfrtip'
    });
}

// ----------------------------------------------------------------
// Tabs
// ----------------------------------------------------------------

function bindEventos() {
    $('[data-tab]').on('click', function(e) {
        e.preventDefault();
        var tab = $(this).data('tab');
        $('[data-tab]').removeClass('active');
        $(this).addClass('active');

        if (tab === 'produtos') {
            $('#tabProdutos').show();
            $('#tabMovimentacoes').hide();
        } else {
            $('#tabProdutos').hide();
            $('#tabMovimentacoes').show();
            carregarMovimentacoes();
        }
    });

    $('#formFiltros').on('submit', function(e) { e.preventDefault(); carregarProdutos(); });
    $('#btnLimparFiltros').on('click', function() {
        $('#filtroNome').val(''); $('#filtroCategoria').val(''); $('#filtroAbaixoMinimo').prop('checked', false);
        carregarProdutos();
    });

    $('#btnNovoProduto').on('click', abrirModalNovoProduto);
    $('#btnSalvarProduto').on('click', salvarProduto);
    $('#btnMovimentacao').on('click', abrirModalMovimentacao);

    if (!pode('estoque.movimentar')) $('#btnMovimentacao').hide();
    $('#btnSalvarMov').on('click', salvarMovimentacao);
    $('#btnAddItemMov').on('click', function() { addItemMovimentacao(); });

    $('#btnNovaCategoria').on('click', function() {
        var nome = prompt('Nome da nova categoria:');
        if (!nome) return;
        $.ajax({
            url: 'router.php', type: 'POST', dataType: 'json',
            data: { acao: 'inserir_categoria', controller: 'view/estoque/controller.php', nome: nome }
        }).done(function(res) {
            alertTop('success', res.mensagem);
            carregarAuxiliares();
        }).fail(function() { alertTop('danger', 'Erro ao criar categoria'); });
    });

    // Dica de conversão
    $('#produtoUnidadeCompra, #produtoUnidadeControle, #produtoFatorConversao').on('change input', atualizarDicaConversao);

    // Tipo da movimentação
    $('#movTipo').on('change', function() {
        var tipo = $(this).val();
        $('#grpFinalidade').toggle(tipo !== 'ajuste');
    });
}

// ----------------------------------------------------------------
// Auxiliares (categorias + unidades)
// ----------------------------------------------------------------

function carregarAuxiliares(callback) {
    var done = 0;
    function check() { done++; if (done === 2 && callback) callback(); }

    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'categorias', controller: 'view/estoque/controller.php' }
    }).done(function(res) {
        categorias = res.lista;
        var opts = '<option value="">— Sem categoria —</option>';
        $.each(categorias, function(i, c) { opts += '<option value="' + c.id + '">' + escapeHtml(c.nome) + '</option>'; });
        $('#produtoCategoria, #filtroCategoria').html(opts);
        check();
    });

    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'unidades', controller: 'view/estoque/controller.php' }
    }).done(function(res) {
        unidades = res.lista;
        var opts = '';
        $.each(unidades, function(i, u) { opts += '<option value="' + u.id + '">' + u.sigla + ' — ' + escapeHtml(u.descricao) + '</option>'; });
        $('#produtoUnidadeControle, #produtoUnidadeCompra').html(opts);
        check();
    });
}

// ----------------------------------------------------------------
// Produtos
// ----------------------------------------------------------------

function carregarProdutos() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: {
            acao: 'listing', controller: 'view/estoque/controller.php',
            filtro_nome: $('#filtroNome').val(),
            filtro_categoria: $('#filtroCategoria').val(),
            filtro_abaixo_minimo: $('#filtroAbaixoMinimo').is(':checked') ? 1 : ''
        }
    }).done(function(res) {
        tabelaProdutos.clear();
        $.each(res.lista, function(i, p) {
            var saldoClass = p.abaixo_minimo == 1 ? 'text-danger font-weight-bold' : '';
            var saldo = '<span class="' + saldoClass + '">' +
                parseFloat(p.quantidade_atual).toLocaleString('pt-BR', {minimumFractionDigits: 2}) +
                (p.abaixo_minimo == 1 ? ' <i class="fas fa-exclamation-triangle" title="Abaixo do mínimo"></i>' : '') +
                '</span>';

            var acoes =
                '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarProduto(' + p.id + ')" title="Editar"><i class="fas fa-edit"></i></button>' +
                '<button class="btn btn-xs btn-outline-danger" onclick="excluirProduto(' + p.id + ',\'' + escapeHtml(p.nome) + '\')" title="Excluir"><i class="fas fa-trash"></i></button>';

            tabelaProdutos.row.add([
                p.id,
                p.codigo || '—',
                escapeHtml(p.nome),
                p.categoria || '—',
                saldo,
                parseFloat(p.estoque_minimo).toLocaleString('pt-BR', {minimumFractionDigits: 2}),
                p.unidade_controle,
                'R$ ' + parseFloat(p.custo_unitario).toLocaleString('pt-BR', {minimumFractionDigits: 2}),
                acoes
            ]);
        });
        tabelaProdutos.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar produtos'); });
}

function abrirModalNovoProduto() {
    $('#tituloProduto').text('Novo Produto');
    $('#formProduto')[0].reset();
    $('#produtoId').val('');
    $('#produtoFatorConversao').val(1);
    $('#grpQtdInicial').show();
    atualizarDicaConversao();
    $('#modalProduto').modal('show');
}

function editarProduto(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get', controller: 'view/estoque/controller.php', id: id }
    }).done(function(res) {
        var p = res.produto;
        $('#tituloProduto').text('Editar Produto');
        $('#produtoId').val(p.id);
        $('#produtoNome').val(p.nome);
        $('#produtoCodigo').val(p.codigo);
        $('#produtoCategoria').val(p.id_categoria);
        $('#produtoDescricao').val(p.descricao);
        $('#produtoUnidadeControle').val(p.id_unidade_controle);
        $('#produtoUnidadeCompra').val(p.id_unidade_compra);
        $('#produtoFatorConversao').val(p.fator_conversao);
        $('#produtoEstoqueMinimo').val(p.estoque_minimo);
        $('#produtoCustoUnitario').val(fmtMoedaInput(p.custo_unitario));
        $('#grpQtdInicial').hide();
        atualizarDicaConversao();
        $('#modalProduto').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar produto'); });
}

function salvarProduto() {
    var nome = $('#produtoNome').val().trim();
    if (!nome) { alertTop('warning', 'Informe o nome do produto'); return; }

    var dados = {
        acao: $('#produtoId').val() ? 'update' : 'insert',
        controller: 'view/estoque/controller.php',
        id: $('#produtoId').val(),
        nome: nome,
        codigo: $('#produtoCodigo').val(),
        id_categoria: $('#produtoCategoria').val(),
        descricao: $('#produtoDescricao').val(),
        id_unidade_controle: $('#produtoUnidadeControle').val(),
        id_unidade_compra: $('#produtoUnidadeCompra').val(),
        fator_conversao: $('#produtoFatorConversao').val(),
        estoque_minimo: $('#produtoEstoqueMinimo').val(),
        custo_unitario: parseMoeda($('#produtoCustoUnitario').val()),
        quantidade_atual: $('#produtoQtdInicial').val() || 0
    };

    var btn = $('#btnSalvarProduto').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalProduto').modal('hide');
        alertTop('success', res.mensagem);
        carregarProdutos();
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function excluirProduto(id, nome) {
    if (!confirm('Deseja excluir o produto "' + nome + '"?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'delete', controller: 'view/estoque/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarProdutos();
    }).fail(function(xhr) {
        var msg = 'Erro ao excluir';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

function atualizarDicaConversao() {
    var fator = parseFloat($('#produtoFatorConversao').val()) || 1;
    var compra = $('#produtoUnidadeCompra option:selected').text().split('—')[0].trim();
    var ctrl   = $('#produtoUnidadeControle option:selected').text().split('—')[0].trim();
    $('#dicaConversao').text('1 ' + compra + ' = ' + fator + ' ' + ctrl);
}

// ----------------------------------------------------------------
// Usuários para movimentação
// ----------------------------------------------------------------

function carregarUsuariosMovimentacao() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'usuarios', controller: 'view/estoque/controller.php' }
    }).done(function(res) {
        usuariosLista = res.lista;
        var opts = '';
        $.each(usuariosLista, function(i, u) {
            opts += '<option value="' + u.id + '">' + escapeHtml(u.nome) + ' (' + u.perfil + ')</option>';
        });
        $('#movUsuarioExec').html(opts);
        // Seleciona o próprio usuário logado por padrão
        $('#movUsuarioExec').val(ID_USUARIO_LOGADO);
    });
}

// ----------------------------------------------------------------
// Movimentações
// ----------------------------------------------------------------

function carregarMovimentacoes() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'listing_movimentacoes', controller: 'view/estoque/controller.php' }
    }).done(function(res) {
        tabelaMovs.clear();
        var corTipo = { entrada: 'success', saida: 'danger', devolucao: 'info', ajuste: 'warning' };
        $.each(res.lista, function(i, m) {
            var badgeTipo = '<span class="badge badge-' + (corTipo[m.tipo] || 'secondary') + '">' + m.tipo + '</span>';
            var acoes = '<button class="btn btn-xs btn-outline-secondary" onclick="verMovimentacao(' + m.id + ')"><i class="fas fa-eye"></i></button>';
            var executor = escapeHtml(m.usuario_executor);
            if (m.usuario_registro && m.usuario_registro !== m.usuario_executor) {
                executor += ' <small class="text-muted">/ ' + escapeHtml(m.usuario_registro) + '</small>';
            }
            tabelaMovs.row.add([
                m.id, badgeTipo, m.finalidade || '—', m.qtd_itens,
                'R$ ' + parseFloat(m.custo_total || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2}),
                executor, fmtData(m.criado_em), acoes
            ]);
        });
        tabelaMovs.draw();
    });
}

function abrirModalMovimentacao() {
    $('#formMovimentacao')[0].reset();
    $('#listaItensMov').empty();
    $('#grpFinalidade').show();

    if (PODE_ESCOLHER_EXECUTOR) {
        // Admin/estoque: mostra seletor e define o próprio como padrão
        $('#grpUsuarioExec').show();
        $('#badgeUsuarioExec').text('Você pode alterar');
        $('#movUsuarioExec').val(ID_USUARIO_LOGADO).prop('disabled', false);
        $('#movUsuarioReg').val($('#movUsuarioExec option:selected').text() || '—');

        // Atualiza "Registrado por" conforme seleciona executor
        $('#movUsuarioExec').off('change.reg').on('change.reg', function() {
            $('#movUsuarioReg').val($(this).find('option:selected').text().split('(')[0].trim() || '');
        });
    } else {
        // Outros perfis: oculta seletor
        $('#grpUsuarioExec').hide();
    }

    addItemMovimentacao();
    $('#modalMovimentacao').modal('show');
}

function addItemMovimentacao(dados) {
    dados = dados || {};
    var optsUnidade = '';
    $.each(unidades, function(i, u) {
        optsUnidade += '<option value="' + u.id + '">' + u.sigla + '</option>';
    });

    var html =
        '<div class="card card-body p-2 mb-2 item-mov">' +
            '<div class="row align-items-end">' +
                '<div class="col-md-4 form-group mb-0">' +
                    '<label class="small">Produto</label>' +
                    '<select class="form-control form-control-sm item-produto">' +
                        '<option value="">— selecione —</option>' +
                    '</select>' +
                '</div>' +
                '<div class="col-md-2 form-group mb-0">' +
                    '<label class="small">Quantidade</label>' +
                    '<input type="number" class="form-control form-control-sm item-qtd" value="1" min="0.001" step="0.001">' +
                '</div>' +
                '<div class="col-md-2 form-group mb-0">' +
                    '<label class="small">Unidade</label>' +
                    '<select class="form-control form-control-sm item-unidade">' + optsUnidade + '</select>' +
                '</div>' +
                '<div class="col-md-3 form-group mb-0">' +
                    '<label class="small">Custo Unit. (R$)</label>' +
                    '<input type="text" class="form-control form-control-sm item-custo input-money" value="0,00">' +
                '</div>' +
                '<div class="col-md-1 form-group mb-0 text-right">' +
                    '<label class="small">&nbsp;</label>' +
                    '<button type="button" class="btn btn-sm btn-outline-danger d-block btn-remover-item"><i class="fas fa-times"></i></button>' +
                '</div>' +
            '</div>' +
            '<small class="text-muted item-saldo-info mt-1 d-block"></small>' +
        '</div>';

    var $el = $(html);
    $('#listaItensMov').append($el);

    // Popula select de produtos
    var $sel = $el.find('.item-produto');
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'listing', controller: 'view/estoque/controller.php' }
    }).done(function(res) {
        $.each(res.lista, function(i, p) {
            $sel.append('<option value="' + p.id + '" data-unidade-ctrl="' + p.id_unidade_controle + '" data-unidade-cmp="' + p.id_unidade_compra + '" data-custo="' + p.custo_unitario + '" data-saldo="' + p.quantidade_atual + '" data-und-sigla="' + p.unidade_controle + '">' + escapeHtml(p.nome) + ' [' + parseFloat(p.quantidade_atual).toFixed(2) + ' ' + p.unidade_controle + ']</option>');
        });
    });

    $el.on('change', '.item-produto', function() {
        var opt = $(this).find('option:selected');
        var saldo = opt.data('saldo');
        var und   = opt.data('und-sigla');
        var custo = opt.data('custo');
        $el.find('.item-custo').val(fmtMoedaInput(custo));
        $el.find('.item-saldo-info').text(saldo !== undefined ? 'Saldo atual: ' + parseFloat(saldo).toFixed(2) + ' ' + und : '');
        // Define unidade padrão como unidade de controle
        var undCtrl = opt.data('unidade-ctrl');
        if (undCtrl) $el.find('.item-unidade').val(undCtrl);
    });

    $el.on('click', '.btn-remover-item', function() { $el.remove(); });
}

function salvarMovimentacao() {
    var itens = [];
    var ok = true;

    $('.item-mov').each(function() {
        var idProd = $(this).find('.item-produto').val();
        var qtd    = parseFloat($(this).find('.item-qtd').val());
        var idUnd  = $(this).find('.item-unidade').val();
        var custo  = parseMoeda($(this).find('.item-custo').val());

        if (!idProd || !qtd) { ok = false; return false; }
        itens.push({ id_produto: idProd, quantidade: qtd, id_unidade: idUnd, custo_unitario: custo });
    });

    if (!ok || itens.length === 0) {
        alertTop('warning', 'Preencha todos os itens corretamente');
        return;
    }

    var dados = {
        acao: 'registrar_movimentacao',
        controller: 'view/estoque/controller.php',
        tipo: $('#movTipo').val(),
        finalidade: $('#movFinalidade').val(),
        observacao: $('#movObservacao').val(),
        id_usuario_exec: PODE_ESCOLHER_EXECUTOR ? $('#movUsuarioExec').val() : null,
        itens: itens
    };

    var btn = $('#btnSalvarMov').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalMovimentacao').modal('hide');
        alertTop('success', res.mensagem);
        carregarProdutos();
    }).fail(function(xhr) {
        var msg = 'Erro ao registrar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function verMovimentacao(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get_movimentacao', controller: 'view/estoque/controller.php', id: id }
    }).done(function(res) {
        var m = res.movimentacao;
        var registrante = (m.usuario_registro_nome && m.usuario_registro_nome !== m.usuario_executor_nome)
            ? ' &nbsp; <span class="text-muted small">(registrado por: ' + escapeHtml(m.usuario_registro_nome) + ')</span>'
            : '';
        var html = '<p><strong>Tipo:</strong> ' + m.tipo + ' &nbsp; <strong>Finalidade:</strong> ' + (m.finalidade || '—') + '</p>' +
            '<p><strong>Executado por:</strong> ' + escapeHtml(m.usuario_executor_nome) + registrante + ' &nbsp; <strong>Data:</strong> ' + fmtData(m.criado_em) + '</p>' +
            (m.observacao ? '<p><strong>Observação:</strong> ' + escapeHtml(m.observacao) + '</p>' : '') +
            '<table class="table table-sm table-bordered mt-2"><thead class="thead-light"><tr><th>Produto</th><th>Qtd</th><th>Un.</th><th>Qtd Real</th><th>Custo Unit.</th><th>Custo Total</th></tr></thead><tbody>';
        $.each(m.itens, function(i, it) {
            html += '<tr><td>' + escapeHtml(it.produto_nome) + '</td><td>' + it.quantidade + '</td><td>' + it.unidade_sigla +
                '</td><td>' + parseFloat(it.quantidade_real).toFixed(4) + '</td><td>R$ ' +
                parseFloat(it.custo_unitario).toLocaleString('pt-BR', {minimumFractionDigits: 2}) + '</td><td>R$ ' +
                parseFloat(it.custo_total).toLocaleString('pt-BR', {minimumFractionDigits: 2}) + '</td></tr>';
        });
        html += '</tbody></table>';
        $('#conteudoDetalheMov').html(html);
        $('#modalDetalheMov').modal('show');
    });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
