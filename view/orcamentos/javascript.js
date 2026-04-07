var tabela;

$(function() {
    tabela = $('#tabelaOrcamentos').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[6, 'desc']], pageLength: 25, dom: 'Blfrtip',
        buttons: [
            { extend: 'excelHtml5', text: '<i class="fas fa-file-excel"></i> Excel', className: 'btn btn-success btn-sm', exportOptions: { columns: ':not(.no-export)' } }
        ]
    });

    carregarOrcamentos();
    carregarClientes();

    $('#formFiltros').on('submit', function(e) { e.preventDefault(); carregarOrcamentos(); });
    $('#btnLimpar').on('click', function() { $('#filtroCliente').val(''); $('#filtroStatus').val(''); carregarOrcamentos(); });
    $('#btnNovoOrcamento').on('click', abrirModalNovo);
    $('#btnSalvarOrc').on('click', salvarOrcamento);

    if (!pode('orcamentos.criar_editar')) $('#btnNovoOrcamento').hide();
    $('#btnAddItemOrc').on('click', function() { addLinhaItem(); });
    $('#btnPdfOrc').on('click', function() { gerarPdf($(this).data('id')); });

    // Recalcular total quando mudar extras
    $(document).on('input', '#orcMaoDeObra, #orcTransporte, #orcDesconto', recalcularTotal);
});

function carregarClientes() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'clientes', controller: 'view/orcamentos/controller.php' }
    }).done(function(res) {
        var opts = '<option value="">— Selecione o cliente —</option>';
        $.each(res.lista, function(i, c) { opts += '<option value="' + c.id + '">' + escapeHtml(c.nome) + '</option>'; });
        $('#orcCliente').html(opts);
    });
}

function carregarOrcamentos() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'listing', controller: 'view/orcamentos/controller.php', filtro_cliente: $('#filtroCliente').val(), filtro_status: $('#filtroStatus').val() }
    }).done(function(res) {
        tabela.clear();
        var corStatus = { em_elaboracao: 'secondary', enviado: 'primary', aprovado: 'success', recusado: 'danger' };
        var labelStatus = { em_elaboracao: 'Em elaboração', enviado: 'Enviado', aprovado: 'Aprovado', recusado: 'Recusado' };

        $.each(res.lista, function(i, o) {
            var badge = '<span class="badge badge-' + (corStatus[o.status] || 'secondary') + '">' + (labelStatus[o.status] || o.status) + '</span>';

            var acoes = '';
            if (pode('orcamentos.criar_editar')) {
                acoes += '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarOrcamento(' + o.id + ')" title="Editar"><i class="fas fa-edit"></i></button>';
            }
            if (o.status === 'aprovado' && pode('orcamentos.converter')) {
                acoes += '<button class="btn btn-xs btn-success mr-1" onclick="converterPedido(' + o.id + ')" title="Converter em Pedido"><i class="fas fa-clipboard-check"></i></button>';
            }
            if (pode('orcamentos.excluir')) {
                acoes += '<button class="btn btn-xs btn-outline-danger" onclick="excluirOrcamento(' + o.id + ')" title="Excluir"><i class="fas fa-trash"></i></button>';
            }

            tabela.row.add([
                o.id,
                escapeHtml(o.cliente_nome),
                escapeHtml(o.descricao),
                'R$ ' + parseFloat(o.valor_total).toLocaleString('pt-BR', {minimumFractionDigits: 2}),
                badge,
                o.usuario_nome,
                fmtData(o.criado_em),
                acoes
            ]);
        });
        tabela.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar orçamentos'); });
}

function abrirModalNovo() {
    $('#tituloOrcamento').text('Novo Orçamento');
    $('#formOrcamento')[0].reset();
    $('#orcId').val('');
    $('#corpoItensOrc').empty();
    $('#orcTotal').text('R$ 0,00');
    $('#btnPdfOrc').addClass('d-none').data('id', '');
    addLinhaItem();
    $('#modalOrcamento').modal('show');
}

function editarOrcamento(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get', controller: 'view/orcamentos/controller.php', id: id }
    }).done(function(res) {
        var o = res.orcamento;
        $('#tituloOrcamento').text('Editar Orçamento #' + o.id);
        $('#orcId').val(o.id);
        $('#orcCliente').val(o.id_cliente);
        $('#orcDescricao').val(o.descricao);
        $('#orcStatus').val(o.status);
        $('#orcMaoDeObra').val(fmtMoedaInput(o.mao_de_obra));
        $('#orcTransporte').val(fmtMoedaInput(o.transporte));
        $('#orcDesconto').val(fmtMoedaInput(o.desconto));
        $('#orcPrazo').val(o.prazo_dias);
        $('#orcValidade').val(o.validade_dias);
        $('#orcObservacoes').val(o.observacoes);
        $('#orcCondicoesPagamento').val(o.condicoes_pagamento);
        $('#btnPdfOrc').data('id', o.id).removeClass('d-none');
        $('#corpoItensOrc').empty();
        $.each(o.itens, function(i, it) { addLinhaItem(it); });
        recalcularTotal();
        $('#modalOrcamento').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar orçamento'); });
}

function addLinhaItem(dados) {
    dados = dados || {};
    var html =
        '<tr class="linha-item-orc">' +
            '<td><input type="text" class="form-control form-control-sm item-desc" placeholder="Descrição" value="' + escapeHtml(dados.descricao || '') + '"></td>' +
            '<td><input type="number" class="form-control form-control-sm item-qtd" value="' + (dados.quantidade || 1) + '" min="0.01" step="0.01"></td>' +
            '<td><input type="text" class="form-control form-control-sm item-unit input-money" value="' + fmtMoedaInput(dados.valor_unitario || 0) + '"></td>' +
            '<td><span class="item-total font-weight-bold text-success">R$ ' + parseFloat(dados.valor_total || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2}) + '</span></td>' +
            '<td><button type="button" class="btn btn-xs btn-outline-danger btn-remover-item"><i class="fas fa-times"></i></button></td>' +
        '</tr>';

    var $tr = $(html);

    $tr.on('input', '.item-qtd, .item-unit', function() {
        var qtd  = parseFloat($tr.find('.item-qtd').val()) || 0;
        var unit = parseMoeda($tr.find('.item-unit').val());
        var tot  = qtd * unit;
        $tr.find('.item-total').text('R$ ' + tot.toLocaleString('pt-BR', {minimumFractionDigits: 2}));
        recalcularTotal();
    });

    $tr.on('click', '.btn-remover-item', function() {
        $tr.remove();
        recalcularTotal();
    });

    $('#corpoItensOrc').append($tr);
}

function recalcularTotal() {
    var soma = 0;
    $('.linha-item-orc').each(function() {
        var qtd  = parseFloat($(this).find('.item-qtd').val()) || 0;
        var unit = parseMoeda($(this).find('.item-unit').val());
        soma += qtd * unit;
    });
    soma += parseMoeda($('#orcMaoDeObra').val());
    soma += parseMoeda($('#orcTransporte').val());
    soma -= parseMoeda($('#orcDesconto').val());
    $('#orcTotal').text('R$ ' + soma.toLocaleString('pt-BR', {minimumFractionDigits: 2}));
}

function salvarOrcamento() {
    if (!$('#orcCliente').val()) { alertTop('warning', 'Selecione o cliente'); return; }
    if (!$('#orcDescricao').val().trim()) { alertTop('warning', 'Informe a descrição'); return; }

    var itens = [];
    $('.linha-item-orc').each(function() {
        var desc = $(this).find('.item-desc').val().trim();
        if (!desc) return;
        var qtd  = parseFloat($(this).find('.item-qtd').val()) || 0;
        var unit = parseMoeda($(this).find('.item-unit').val());
        itens.push({ descricao: desc, quantidade: qtd, valor_unitario: unit, valor_total: qtd * unit });
    });

    var dados = {
        acao: $('#orcId').val() ? 'update' : 'insert',
        controller: 'view/orcamentos/controller.php',
        id: $('#orcId').val(),
        id_cliente:   $('#orcCliente').val(),
        descricao:    $('#orcDescricao').val(),
        status:       $('#orcStatus').val(),
        mao_de_obra:  parseMoeda($('#orcMaoDeObra').val()),
        transporte:   parseMoeda($('#orcTransporte').val()),
        desconto:     parseMoeda($('#orcDesconto').val()),
        prazo_dias:   $('#orcPrazo').val(),
        validade_dias:$('#orcValidade').val(),
        observacoes:          $('#orcObservacoes').val(),
        condicoes_pagamento:  $('#orcCondicoesPagamento').val(),
        itens: itens
    };

    var btn = $('#btnSalvarOrc').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalOrcamento').modal('hide');
        alertTop('success', res.mensagem);
        carregarOrcamentos();
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function excluirOrcamento(id) {
    if (!confirm('Deseja excluir este orçamento?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'delete', controller: 'view/orcamentos/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarOrcamentos();
    }).fail(function(xhr) {
        var msg = 'Erro ao excluir';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

function converterPedido(id) {
    if (!confirm('Deseja converter este orçamento em pedido?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'converter_pedido', controller: 'view/orcamentos/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem + ' (Pedido #' + res.id_pedido + ')');
        carregarOrcamentos();
    }).fail(function(xhr) {
        var msg = 'Erro ao converter';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

function gerarPdf(id) {
    if (!id) return;
    window.open('router.php?acao=gerar_pdf&controller=view/orcamentos/controller.php&id=' + id, '_blank');
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
