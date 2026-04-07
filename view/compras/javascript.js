var tabelaOC, tabelaForn;

$(function() {
    inicializarTabelas();
    carregarAuxiliares(function() {
        carregarOC();
        carregarFornecedores();
    });
    bindEventos();

    if (!pode('compras.criar_editar')) {
        $('#btnNovaOC, #btnNovoFornecedor').hide();
    }
});

// ----------------------------------------------------------------
// Tabelas
// ----------------------------------------------------------------

function inicializarTabelas() {
    tabelaOC = $('#tabelaOC').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[0, 'desc']], pageLength: 25, dom: 'Blfrtip',
        buttons: [
            { extend: 'excelHtml5', text: '<i class="fas fa-file-excel"></i> Excel', className: 'btn btn-success btn-sm', exportOptions: { columns: ':not(.no-export)' } }
        ]
    });

    tabelaForn = $('#tabelaForn').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[1, 'asc']], pageLength: 25, dom: 'Blfrtip',
        buttons: [
            { extend: 'excelHtml5', text: '<i class="fas fa-file-excel"></i> Excel', className: 'btn btn-success btn-sm', exportOptions: { columns: ':not(.no-export)' } }
        ]
    });
}

// ----------------------------------------------------------------
// Auxiliares
// ----------------------------------------------------------------

function carregarAuxiliares(callback) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'produtos', controller: 'view/compras/controller.php' }
    }).done(function(res) {
        produtosCompra = res.lista || [];
    }).always(function() {
        carregarFornecedoresSelect(callback);
    });
}

function carregarFornecedoresSelect(callback) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'fornecedores_select', controller: 'view/compras/controller.php' }
    }).done(function(res) {
        var opts = '<option value="">— Selecione o fornecedor —</option>';
        var filtOpts = '<option value="">Todos os fornecedores</option>';
        $.each(res.lista, function(i, f) {
            opts += '<option value="' + f.id + '">' + escapeHtml(f.nome) + '</option>';
            filtOpts += '<option value="' + f.id + '">' + escapeHtml(f.nome) + '</option>';
        });
        $('#ocFornecedor').html(opts);
        $('#filtroFornecedor').html(filtOpts);
        if (callback) callback();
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
        if (tab === 'oc') {
            $('#tabOC').show(); $('#tabFornecedores').hide();
            $('#acoesOC').show(); $('#acoesForn').hide();
        } else {
            $('#tabOC').hide(); $('#tabFornecedores').show();
            $('#acoesOC').hide(); $('#acoesForn').show();
        }
    });

    $('#formFiltrosOC').on('submit', function(e) { e.preventDefault(); carregarOC(); });
    $('#btnLimparOC').on('click', function() { $('#filtroFornecedor').val(''); $('#filtroStatusOC').val(''); carregarOC(); });
    $('#formFiltrosForn').on('submit', function(e) { e.preventDefault(); carregarFornecedores(); });
    $('#btnLimparForn').on('click', function() { $('#filtroNomeForn').val(''); carregarFornecedores(); });

    $('#btnNovaOC').on('click', abrirModalNovaOC);
    $('#btnSalvarOC').on('click', salvarOC);
    $('#btnAddItemOC').on('click', function() { addLinhaItemOC(); });

    $('#btnNovoFornecedor').on('click', abrirModalNovoForn);
    $('#btnSalvarFornecedor').on('click', salvarFornecedor);

    $('#btnConfirmarRecebimento').on('click', confirmarRecebimento);

    $(document).on('input', '#corpoItensOC', recalcularTotalOC);
}

// ----------------------------------------------------------------
// Ordens de Compra — listing
// ----------------------------------------------------------------

var COR_STATUS = { rascunho: 'secondary', enviada: 'primary', parcial: 'warning', recebida: 'success', cancelada: 'danger' };
var LABEL_STATUS = { rascunho: 'Rascunho', enviada: 'Enviada', parcial: 'Parcial', recebida: 'Recebida', cancelada: 'Cancelada' };

function carregarOC() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: {
            acao: 'listing', controller: 'view/compras/controller.php',
            filtro_fornecedor: $('#filtroFornecedor').val(),
            filtro_status: $('#filtroStatusOC').val()
        }
    }).done(function(res) {
        tabelaOC.clear();
        $.each(res.lista, function(i, oc) {
            var badge = '<span class="badge badge-' + (COR_STATUS[oc.status] || 'secondary') + '">' + (LABEL_STATUS[oc.status] || oc.status) + '</span>';

            var acoes = '<button class="btn btn-xs btn-outline-primary mr-1" onclick="abrirOC(' + oc.id + ')" title="Ver/Editar"><i class="fas fa-eye"></i></button>';

            if (oc.status === 'rascunho' || oc.status === 'enviada' || oc.status === 'parcial') {
                if (pode('compras.receber')) {
                    acoes += '<button class="btn btn-xs btn-success mr-1" onclick="abrirReceber(' + oc.id + ')" title="Registrar recebimento"><i class="fas fa-truck-loading"></i></button>';
                }
            }
            if (oc.status === 'rascunho' && pode('compras.criar_editar')) {
                acoes += '<button class="btn btn-xs btn-outline-danger" onclick="excluirOC(' + oc.id + ',\'' + escapeHtml(oc.numero) + '\')" title="Excluir"><i class="fas fa-trash"></i></button>';
            }

            tabelaOC.row.add([
                '<strong>' + escapeHtml(oc.numero) + '</strong>',
                escapeHtml(oc.fornecedor_nome),
                badge,
                oc.qtd_itens,
                'R$ ' + parseFloat(oc.valor_total || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2}),
                fmtData(oc.data_emissao),
                fmtData(oc.data_previsao),
                acoes
            ]);
        });
        tabelaOC.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar ordens'); });
}

// ----------------------------------------------------------------
// Modal Nova / Editar OC
// ----------------------------------------------------------------

function abrirModalNovaOC() {
    $('#tituloOC').text('Nova Ordem de Compra');
    $('#ocId').val('');
    $('#ocFornecedor').val('');
    $('#ocEmissao').val(new Date().toISOString().slice(0,10));
    $('#ocPrevisao').val('');
    $('#ocObservacoes').val('');
    $('#corpoItensOC').empty();
    $('#ocTotal').text('R$ 0,00');
    addLinhaItemOC();
    $('#modalOC').modal('show');
}

function abrirOC(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get', controller: 'view/compras/controller.php', id: id }
    }).done(function(res) {
        var oc = res.ordem;
        var editavel = oc.status === 'rascunho' || oc.status === 'enviada';

        $('#tituloOC').text('Ordem ' + oc.numero + ' — ' + (LABEL_STATUS[oc.status] || oc.status));
        $('#ocId').val(oc.id);
        $('#ocFornecedor').val(oc.id_fornecedor);
        $('#ocEmissao').val(oc.data_emissao || '');
        $('#ocPrevisao').val(oc.data_previsao || '');
        $('#ocObservacoes').val(oc.observacoes || '');
        $('#corpoItensOC').empty();
        $.each(oc.itens, function(i, item) { addLinhaItemOC(item); });
        recalcularTotalOC();

        // Bloqueia edição se não editável ou sem permissão
        var bloqueado = !editavel || !pode('compras.criar_editar');
        $('#ocFornecedor, #ocEmissao, #ocPrevisao, #ocObservacoes').prop('disabled', bloqueado);
        $('#btnAddItemOC, #btnSalvarOC').toggle(!bloqueado);
        $('#corpoItensOC').find('input, select, button').prop('disabled', bloqueado);

        $('#modalOC').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar ordem'); });
}

function addLinhaItemOC(dados) {
    dados = dados || {};
    var prodOpts = '<option value="">— Sem produto cadastrado —</option>';
    $.each(produtosCompra, function(i, p) {
        var sel = dados.id_produto == p.id ? ' selected' : '';
        prodOpts += '<option value="' + p.id + '"' + sel + ' data-unit="' + p.unidade_compra + '" data-custo="' + p.custo_unitario + '">'
            + escapeHtml(p.nome) + ' (' + p.unidade_compra + ')'
            + '</option>';
    });

    var html =
        '<tr class="linha-item-oc">' +
        '<td>' +
            '<select class="form-control form-control-sm item-produto mb-1">' + prodOpts + '</select>' +
            '<input type="text" class="form-control form-control-sm item-desc" placeholder="Descrição *" value="' + escapeHtml(dados.descricao || '') + '">' +
        '</td>' +
        '<td><input type="number" class="form-control form-control-sm item-qtd" value="' + (dados.quantidade || 1) + '" min="0.001" step="0.001"></td>' +
        '<td><input type="text" class="form-control form-control-sm item-unit input-money" value="' + fmtMoedaInput(dados.valor_unitario || 0) + '"></td>' +
        '<td><span class="item-total font-weight-bold text-success">R$ ' + parseFloat(dados.valor_total || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2}) + '</span></td>' +
        '<td><button type="button" class="btn btn-xs btn-outline-danger btn-remover-item-oc"><i class="fas fa-times"></i></button></td>' +
        '</tr>';

    var $tr = $(html);

    // Preenche descrição e custo ao selecionar produto
    $tr.find('.item-produto').on('change', function() {
        var sel = $(this).find(':selected');
        var custo = sel.data('custo') || 0;
        var nome  = sel.text().replace(/\s*\(.*\)$/, '').trim();
        if (nome !== '— Sem produto cadastrado —') {
            $tr.find('.item-desc').val(nome);
            $tr.find('.item-unit').val(fmtMoedaInput(custo));
        }
        calcLinhaOC($tr);
        recalcularTotalOC();
    });

    $tr.on('input', '.item-qtd, .item-unit', function() { calcLinhaOC($tr); recalcularTotalOC(); });
    $tr.on('click', '.btn-remover-item-oc', function() { $tr.remove(); recalcularTotalOC(); });

    $('#corpoItensOC').append($tr);
}

function calcLinhaOC($tr) {
    var qtd  = parseFloat($tr.find('.item-qtd').val()) || 0;
    var unit = parseMoeda($tr.find('.item-unit').val());
    var tot  = qtd * unit;
    $tr.find('.item-total').text('R$ ' + tot.toLocaleString('pt-BR', {minimumFractionDigits: 2}));
}

function recalcularTotalOC() {
    var soma = 0;
    $('.linha-item-oc').each(function() {
        soma += (parseFloat($(this).find('.item-qtd').val()) || 0) * parseMoeda($(this).find('.item-unit').val());
    });
    $('#ocTotal').text('R$ ' + soma.toLocaleString('pt-BR', {minimumFractionDigits: 2}));
}

function salvarOC() {
    if (!$('#ocFornecedor').val()) { alertTop('warning', 'Selecione o fornecedor'); return; }

    var itens = [];
    $('.linha-item-oc').each(function() {
        var desc = $(this).find('.item-desc').val().trim();
        if (!desc) return;
        itens.push({
            id_produto:     $(this).find('.item-produto').val() || null,
            descricao:      desc,
            quantidade:     parseFloat($(this).find('.item-qtd').val()) || 0,
            valor_unitario: parseMoeda($(this).find('.item-unit').val())
        });
    });

    if (!itens.length) { alertTop('warning', 'Adicione ao menos um item'); return; }

    var id = $('#ocId').val();
    var dados = {
        acao:           id ? 'update' : 'insert',
        controller:     'view/compras/controller.php',
        id:             id,
        id_fornecedor:  $('#ocFornecedor').val(),
        data_emissao:   $('#ocEmissao').val(),
        data_previsao:  $('#ocPrevisao').val(),
        observacoes:    $('#ocObservacoes').val(),
        itens:          itens
    };

    var btn = $('#btnSalvarOC').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalOC').modal('hide');
        alertTop('success', res.mensagem);
        carregarOC();
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function excluirOC(id, numero) {
    if (!confirm('Excluir a ordem ' + numero + '?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'delete', controller: 'view/compras/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarOC();
    }).fail(function(xhr) {
        var msg = 'Erro ao excluir';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

// ----------------------------------------------------------------
// Modal Receber
// ----------------------------------------------------------------

function abrirReceber(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get', controller: 'view/compras/controller.php', id: id }
    }).done(function(res) {
        var oc = res.ordem;
        $('#receberId').val(oc.id);
        $('#tituloReceber').text('Receber — ' + oc.numero);

        var html = '';
        $.each(oc.itens, function(i, item) {
            var pendente = parseFloat(item.quantidade) - parseFloat(item.quantidade_recebida);
            if (pendente <= 0) return; // já recebido totalmente
            html +=
                '<tr>' +
                '<td>' + escapeHtml(item.descricao) +
                    (item.produto_nome && item.produto_nome !== item.descricao
                        ? '<br><small class="text-muted">' + escapeHtml(item.produto_nome) + '</small>' : '') +
                '</td>' +
                '<td class="text-center">' + parseFloat(item.quantidade).toLocaleString('pt-BR', {minimumFractionDigits: 3}) + (item.unidade_sigla ? ' ' + item.unidade_sigla : '') + '</td>' +
                '<td class="text-center">' + parseFloat(item.quantidade_recebida).toLocaleString('pt-BR', {minimumFractionDigits: 3}) + '</td>' +
                '<td class="text-center font-weight-bold">' + pendente.toLocaleString('pt-BR', {minimumFractionDigits: 3}) + '</td>' +
                '<td><input type="number" class="form-control form-control-sm rec-qtd" data-id-item="' + item.id + '" value="' + pendente.toFixed(3) + '" min="0" step="0.001" max="' + pendente.toFixed(3) + '"></td>' +
                '</tr>';
        });

        if (!html) {
            html = '<tr><td colspan="5" class="text-center text-success"><i class="fas fa-check mr-1"></i>Todos os itens já foram recebidos</td></tr>';
            $('#btnConfirmarRecebimento').hide();
        } else {
            $('#btnConfirmarRecebimento').show();
        }

        $('#corpoReceber').html(html);
        $('#modalReceber').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar ordem'); });
}

function confirmarRecebimento() {
    var id = $('#receberId').val();
    var itens = [];

    $('.rec-qtd').each(function() {
        var qtd = parseFloat($(this).val()) || 0;
        if (qtd > 0) {
            itens.push({ id_item: $(this).data('id-item'), quantidade: qtd });
        }
    });

    if (!itens.length) { alertTop('warning', 'Informe ao menos uma quantidade'); return; }

    var dados = {
        acao:       'receber',
        controller: 'view/compras/controller.php',
        id:         id,
        itens:      itens
    };

    var btn = $('#btnConfirmarRecebimento').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalReceber').modal('hide');
        alertTop('success', res.mensagem);
        carregarOC();
    }).fail(function(xhr) {
        var msg = 'Erro ao registrar recebimento';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

// ----------------------------------------------------------------
// Fornecedores
// ----------------------------------------------------------------

function carregarFornecedores() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'listing_fornecedores', controller: 'view/compras/controller.php', filtro_nome: $('#filtroNomeForn').val() }
    }).done(function(res) {
        tabelaForn.clear();
        $.each(res.lista, function(i, f) {
            var acoes = '';
            if (pode('compras.criar_editar')) {
                acoes =
                    '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarFornecedor(' + f.id + ')" title="Editar"><i class="fas fa-edit"></i></button>' +
                    '<button class="btn btn-xs btn-outline-danger" onclick="excluirFornecedor(' + f.id + ',\'' + escapeHtml(f.nome) + '\')" title="Excluir"><i class="fas fa-trash"></i></button>';
            }
            tabelaForn.row.add([
                f.id,
                escapeHtml(f.nome),
                f.cnpj || '—',
                f.telefone || '—',
                escapeHtml(f.contato || '—'),
                f.total_ordens,
                acoes
            ]);
        });
        tabelaForn.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar fornecedores'); });
}

function abrirModalNovoForn() {
    $('#tituloFornecedor').text('Novo Fornecedor');
    $('#fornecedorId').val('');
    $('#fornNome, #fornCnpj, #fornTelefone, #fornEmail, #fornContato, #fornObservacoes').val('');
    $('#modalFornecedor').modal('show');
}

function editarFornecedor(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get_fornecedor', controller: 'view/compras/controller.php', id: id }
    }).done(function(res) {
        var f = res.fornecedor;
        $('#tituloFornecedor').text('Editar Fornecedor');
        $('#fornecedorId').val(f.id);
        $('#fornNome').val(f.nome);
        $('#fornCnpj').val(f.cnpj);
        $('#fornTelefone').val(f.telefone);
        $('#fornEmail').val(f.email);
        $('#fornContato').val(f.contato);
        $('#fornObservacoes').val(f.observacoes);
        $('#modalFornecedor').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar fornecedor'); });
}

function salvarFornecedor() {
    var nome = $('#fornNome').val().trim();
    if (!nome) { alertTop('warning', 'Informe o nome do fornecedor'); return; }

    var id = $('#fornecedorId').val();
    var dados = {
        acao:        id ? 'update_fornecedor' : 'insert_fornecedor',
        controller:  'view/compras/controller.php',
        id:          id,
        nome:        nome,
        cnpj:        $('#fornCnpj').val(),
        telefone:    $('#fornTelefone').val(),
        email:       $('#fornEmail').val(),
        contato:     $('#fornContato').val(),
        observacoes: $('#fornObservacoes').val()
    };

    var btn = $('#btnSalvarFornecedor').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalFornecedor').modal('hide');
        alertTop('success', res.mensagem);
        carregarFornecedores();
        carregarFornecedoresSelect(null);
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function excluirFornecedor(id, nome) {
    if (!confirm('Excluir fornecedor "' + nome + '"?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'delete_fornecedor', controller: 'view/compras/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarFornecedores();
        carregarFornecedoresSelect(null);
    }).fail(function(xhr) {
        var msg = 'Erro ao excluir';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

// ----------------------------------------------------------------
// Utilitário
// ----------------------------------------------------------------

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
