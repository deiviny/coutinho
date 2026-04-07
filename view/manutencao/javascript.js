var tabela;

$(function() {
    tabela = $('#tabelaOrdens').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[0, 'desc']], pageLength: 25, dom: 'Blfrtip',
        buttons: [
            { extend: 'excelHtml5', text: '<i class="fas fa-file-excel"></i> Excel', className: 'btn btn-success btn-sm', exportOptions: { columns: ':not(.no-export)' } }
        ]
    });

    carregarOrdens();
    carregarAuxiliares();

    $('#formFiltros').on('submit', function(e) { e.preventDefault(); carregarOrdens(); });
    $('#btnLimpar').on('click', function() { $('#filtroCliente').val(''); $('#filtroStatus').val(''); carregarOrdens(); });
    $('#btnNovaOrdem').on('click', abrirModalNovo);
    $('#btnSalvarOrdem').on('click', salvarOrdem);

    if (!pode('manutencao.criar_editar')) $('#btnNovaOrdem').hide();
    $('#btnEncerrarOrdem').on('click', encerrarOrdem);
    $('#btnPdfOrdem').on('click', function() { gerarPdf($(this).data('id')); });
    $('#btnAddItemOM').on('click', function() { addLinhaItem(); });

    $(document).on('input', '#corpoItensOM', recalcularCusto);
});

function carregarAuxiliares() {
    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'clientes', controller: 'view/manutencao/controller.php' }
    }).done(function(res) {
        var opts = '<option value="">— Selecione o cliente —</option>';
        $.each(res.lista, function(i, c) { opts += '<option value="' + c.id + '">' + escapeHtml(c.nome) + '</option>'; });
        $('#omCliente').html(opts);
    });

    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'usuarios', controller: 'view/manutencao/controller.php' }
    }).done(function(res) {
        var opts = '<option value="">— Selecione o responsável —</option>';
        $.each(res.lista, function(i, u) { opts += '<option value="' + u.id + '">' + escapeHtml(u.nome) + '</option>'; });
        $('#omResponsavel').html(opts);
    });

    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'pedidos', controller: 'view/manutencao/controller.php' }
    }).done(function(res) {
        var opts = '<option value="">— Nenhum —</option>';
        $.each(res.lista, function(i, p) {
            opts += '<option value="' + p.id + '">' + escapeHtml(p.numero) + ' — ' + escapeHtml(p.cliente_nome) + '</option>';
        });
        $('#omPedido').html(opts);
    });
}

function carregarOrdens() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'listing', controller: 'view/manutencao/controller.php',
                filtro_cliente: $('#filtroCliente').val(), filtro_status: $('#filtroStatus').val() }
    }).done(function(res) {
        tabela.clear();
        var corStatus = { aberta: 'danger', em_execucao: 'warning', encerrada: 'success' };
        var labelStatus = { aberta: 'Aberta', em_execucao: 'Em execução', encerrada: 'Encerrada' };

        $.each(res.lista, function(i, o) {
            var badge = '<span class="badge badge-' + (corStatus[o.status] || 'secondary') + '">'
                      + (labelStatus[o.status] || o.status) + '</span>';

            var acoes = '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarOrdem(' + o.id + ')" title="Ver/Editar"><i class="fas fa-edit"></i></button>';
            if (o.status !== 'encerrada' && pode('manutencao.criar_editar')) {
                acoes += '<button class="btn btn-xs btn-outline-danger" onclick="excluirOrdem(' + o.id + ')" title="Excluir"><i class="fas fa-trash"></i></button>';
            }

            tabela.row.add([
                o.id,
                escapeHtml(o.cliente_nome),
                escapeHtml(o.motivo_resumo),
                badge,
                escapeHtml(o.responsavel_nome),
                o.pedido_numero || '—',
                'R$ ' + parseFloat(o.custo_total || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2}),
                fmtData(o.data_agendada),
                fmtData(o.criado_em),
                acoes
            ]);
        });
        tabela.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar ordens'); });
}

function abrirModalNovo() {
    $('#tituloOrdem').text('Nova Ordem de Manutenção');
    $('#formOrdem')[0].reset();
    $('#omId').val('');
    $('#omStatus').val('aberta');
    $('#corpoItensOM').empty();
    $('#omCustoTotal').text('R$ 0,00');
    $('#btnEncerrarOrdem').addClass('d-none');
    $('#btnPdfOrdem').addClass('d-none').data('id', '');
    addLinhaItem();
    $('#modalOrdem').modal('show');
}

function editarOrdem(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get', controller: 'view/manutencao/controller.php', id: id }
    }).done(function(res) {
        var o = res.ordem;
        $('#tituloOrdem').text('Ordem de Manutenção #' + o.id);
        $('#omId').val(o.id);
        $('#omCliente').val(o.id_cliente);
        $('#omResponsavel').val(o.id_responsavel);
        $('#omPedido').val(o.id_pedido || '');
        $('#omMotivo').val(o.motivo);
        $('#omStatus').val(o.status);
        $('#omDataAgendada').val(o.data_agendada || '');
        $('#omDataExecucao').val(o.data_execucao || '');
        $('#omObservacoes').val(o.observacoes || '');
        $('#corpoItensOM').empty();
        $.each(o.itens, function(i, it) { addLinhaItem(it); });
        recalcularCusto();

        if (o.status !== 'encerrada' && pode('manutencao.encerrar')) {
            $('#btnEncerrarOrdem').removeClass('d-none');
        } else {
            $('#btnEncerrarOrdem').addClass('d-none');
        }

        $('#btnPdfOrdem').data('id', o.id).removeClass('d-none');

        $('#modalOrdem').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar ordem'); });
}

function addLinhaItem(dados) {
    dados = dados || {};
    var html =
        '<tr class="linha-item-om">' +
            '<td><input type="text" class="form-control form-control-sm item-desc" placeholder="Material / serviço" value="' + escapeHtml(dados.descricao || '') + '"></td>' +
            '<td><input type="number" class="form-control form-control-sm item-qtd" value="' + (dados.quantidade || 1) + '" min="0.01" step="0.01"></td>' +
            '<td><input type="text" class="form-control form-control-sm item-unit input-money" value="' + fmtMoedaInput(dados.custo_unitario || 0) + '"></td>' +
            '<td><span class="item-total font-weight-bold text-danger">R$ ' + parseFloat(dados.custo_total || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2}) + '</span></td>' +
            '<td><button type="button" class="btn btn-xs btn-outline-danger btn-remover-item-om"><i class="fas fa-times"></i></button></td>' +
        '</tr>';

    var $tr = $(html);

    $tr.on('input', '.item-qtd, .item-unit', function() {
        var qtd  = parseFloat($tr.find('.item-qtd').val()) || 0;
        var unit = parseMoeda($tr.find('.item-unit').val());
        $tr.find('.item-total').text('R$ ' + (qtd * unit).toLocaleString('pt-BR', {minimumFractionDigits: 2}));
        recalcularCusto();
    });

    $tr.on('click', '.btn-remover-item-om', function() { $tr.remove(); recalcularCusto(); });

    $('#corpoItensOM').append($tr);
}

function recalcularCusto() {
    var soma = 0;
    $('.linha-item-om').each(function() {
        var qtd  = parseFloat($(this).find('.item-qtd').val()) || 0;
        var unit = parseMoeda($(this).find('.item-unit').val());
        soma += qtd * unit;
    });
    $('#omCustoTotal').text('R$ ' + soma.toLocaleString('pt-BR', {minimumFractionDigits: 2}));
}

function salvarOrdem() {
    if (!$('#omCliente').val())     { alertTop('warning', 'Selecione o cliente'); return; }
    if (!$('#omResponsavel').val()) { alertTop('warning', 'Selecione o responsável'); return; }
    if (!$('#omMotivo').val().trim()) { alertTop('warning', 'Informe o motivo'); return; }

    var itens = [];
    $('.linha-item-om').each(function() {
        var desc = $(this).find('.item-desc').val().trim();
        if (!desc) return;
        var qtd  = parseFloat($(this).find('.item-qtd').val()) || 0;
        var unit = parseMoeda($(this).find('.item-unit').val());
        itens.push({ descricao: desc, quantidade: qtd, custo_unitario: unit, custo_total: qtd * unit });
    });

    var dados = {
        acao:          $('#omId').val() ? 'update' : 'insert',
        controller:    'view/manutencao/controller.php',
        id:            $('#omId').val(),
        id_cliente:    $('#omCliente').val(),
        id_responsavel:$('#omResponsavel').val(),
        id_pedido:     $('#omPedido').val(),
        motivo:        $('#omMotivo').val(),
        status:        $('#omStatus').val(),
        data_agendada: $('#omDataAgendada').val(),
        data_execucao: $('#omDataExecucao').val(),
        observacoes:   $('#omObservacoes').val(),
        itens: itens
    };

    var btn = $('#btnSalvarOrdem').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalOrdem').modal('hide');
        alertTop('success', res.mensagem);
        carregarOrdens();
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function encerrarOrdem() {
    var id = $('#omId').val();
    if (!id || !confirm('Deseja encerrar esta ordem de manutenção?')) return;

    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'encerrar', controller: 'view/manutencao/controller.php', id: id }
    }).done(function(res) {
        $('#modalOrdem').modal('hide');
        alertTop('success', res.mensagem);
        carregarOrdens();
    }).fail(function(xhr) {
        var msg = 'Erro ao encerrar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

function excluirOrdem(id) {
    if (!confirm('Deseja excluir esta ordem de manutenção?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'delete', controller: 'view/manutencao/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarOrdens();
    }).fail(function(xhr) {
        var msg = 'Erro ao excluir';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

function gerarPdf(id) {
    if (!id) return;
    window.open('router.php?acao=gerar_pdf&controller=view/manutencao/controller.php&id=' + id, '_blank');
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
