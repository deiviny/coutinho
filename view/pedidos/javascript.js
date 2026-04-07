var tabela;
var pedidoAtual = null;
var usuarios = [];

var ETAPAS = [
    { key: 'aguardando_aprovacao', label: 'Aguardando',  cor: '#6c757d' },
    { key: 'projeto',              label: 'Projeto',      cor: '#17a2b8' },
    { key: 'producao',             label: 'Produção',     cor: '#ffc107' },
    { key: 'separacao',            label: 'Separação',    cor: '#fd7e14' },
    { key: 'instalacao',           label: 'Instalação',   cor: '#007bff' },
    { key: 'finalizado',           label: 'Finalizado',   cor: '#28a745' },
    { key: 'cancelado',            label: 'Cancelado',    cor: '#dc3545' }
];

$(function() {
    tabela = $('#tabelaPedidos').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[6, 'desc']], pageLength: 25, dom: 'Blfrtip',
        buttons: [
            { extend: 'excelHtml5', text: '<i class="fas fa-file-excel"></i> Excel', className: 'btn btn-success btn-sm', exportOptions: { columns: ':not(.no-export)' } }
        ]
    });

    carregarPedidos();
    carregarUsuarios();

    $('#formFiltros').on('submit', function(e) { e.preventDefault(); carregarPedidos(); });
    $('#btnLimpar').on('click', function() { $('#filtroCliente').val(''); $('#filtroStatus').val(''); carregarPedidos(); });
    $('#btnAvancarPedido').on('click', avancarEtapa);
    $('#btnCancelarPedido').on('click', cancelarPedido);
    $('#btnSalvarPedido').on('click', salvarPedido);
});

function carregarUsuarios() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'usuarios', controller: 'view/pedidos/controller.php' }
    }).done(function(res) { usuarios = res.lista; });
}

function carregarPedidos() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'listing', controller: 'view/pedidos/controller.php', filtro_cliente: $('#filtroCliente').val(), filtro_status: $('#filtroStatus').val() }
    }).done(function(res) {
        // Cards de etapas
        var contagem = {};
        $.each(ETAPAS, function(i, e) { contagem[e.key] = 0; });
        $.each(res.lista, function(i, p) { if (contagem[p.status] !== undefined) contagem[p.status]++; });

        var cardsHtml = '';
        $.each(ETAPAS.slice(0, 6), function(i, e) {
            cardsHtml +=
                '<div class="col-md-2 mb-2">' +
                    '<div class="card etapa-card shadow-sm" style="border-left-color:' + e.cor + ';" onclick="filtrarEtapa(\'' + e.key + '\')">' +
                        '<div class="card-body py-2 px-3">' +
                            '<div class="small text-muted">' + e.label + '</div>' +
                            '<div class="h5 mb-0 font-weight-bold">' + contagem[e.key] + '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>';
        });
        $('#cardsEtapas').html(cardsHtml);

        // Tabela
        tabela.clear();
        $.each(res.lista, function(i, p) {
            var etapa = ETAPAS.find(function(e) { return e.key === p.status; });
            var badge = etapa ? '<span class="badge" style="background:' + etapa.cor + ';color:#fff;">' + etapa.label + '</span>' : p.status;

            var acoes = '<button class="btn btn-xs btn-outline-primary" onclick="abrirPedido(' + p.id + ')" title="Ver/Editar"><i class="fas fa-eye"></i></button>';

            tabela.row.add([
                '<strong>' + p.numero + '</strong>',
                escapeHtml(p.cliente_nome),
                badge,
                p.responsavel_nome,
                'R$ ' + parseFloat(p.valor_total).toLocaleString('pt-BR', {minimumFractionDigits: 2}),
                fmtData(p.data_previsao),
                fmtData(p.criado_em),
                acoes
            ]);
        });
        tabela.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar pedidos'); });
}

function filtrarEtapa(status) {
    $('#filtroStatus').val(status);
    carregarPedidos();
}

function abrirPedido(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get', controller: 'view/pedidos/controller.php', id: id }
    }).done(function(res) {
        pedidoAtual = res.pedido;
        var p = pedidoAtual;

        var etapa = ETAPAS.find(function(e) { return e.key === p.status; });
        $('#tituloPedido').html('Pedido <strong>' + p.numero + '</strong> &nbsp; <span class="badge" style="background:' + (etapa ? etapa.cor : '#999') + ';color:#fff;">' + (etapa ? etapa.label : p.status) + '</span>');

        var optsResp = '';
        $.each(usuarios, function(i, u) {
            optsResp += '<option value="' + u.id + '"' + (u.id == p.id_responsavel ? ' selected' : '') + '>' + escapeHtml(u.nome) + '</option>';
        });

        var html =
            '<div class="row mb-3">' +
                '<div class="col-md-6"><strong>Cliente:</strong> ' + escapeHtml(p.cliente_nome) + '</div>' +
                '<div class="col-md-6"><strong>Orçamento:</strong> ' + (p.orcamento_descricao ? escapeHtml(p.orcamento_descricao) : '—') + '</div>' +
            '</div>' +
            '<div class="row">' +
                '<div class="col-md-4 form-group"><label>Responsável</label><select class="form-control" id="pedResp">' + optsResp + '</select></div>' +
                '<div class="col-md-4 form-group"><label>Previsão de Entrega</label><input type="date" class="form-control" id="pedPrevisao" value="' + (p.data_previsao || '') + '"></div>' +
                '<div class="col-md-4 form-group"><label>Data de Instalação</label><input type="date" class="form-control" id="pedInstalacao" value="' + (p.data_instalacao || '') + '"></div>' +
            '</div>' +
            '<div class="form-group"><label>Observações</label><textarea class="form-control" id="pedObservacoes" rows="2">' + escapeHtml(p.observacoes || '') + '</textarea></div>';

        // Progresso da etapa
        var etapaIndex = ETAPAS.findIndex(function(e) { return e.key === p.status; });
        var progressHtml = '<div class="d-flex mb-3" style="gap:4px;">';
        $.each(ETAPAS.slice(0, 6), function(i, e) {
            var ativo = i <= etapaIndex;
            progressHtml += '<div style="flex:1;height:8px;border-radius:4px;background:' + (ativo ? e.cor : '#dee2e6') + ';" title="' + e.label + '"></div>';
        });
        progressHtml += '</div>';

        $('#corpoPedido').html(progressHtml + html);

        var podeAvancar = p.status !== 'finalizado' && p.status !== 'cancelado';
        $('#btnAvancarPedido').toggle(podeAvancar && pode('pedidos.avancar'));
        $('#btnCancelarPedido').toggle(p.status !== 'cancelado' && p.status !== 'finalizado' && pode('pedidos.cancelar'));

        $('#modalPedido').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar pedido'); });
}

function salvarPedido() {
    if (!pedidoAtual) return;
    var dados = {
        acao: 'update', controller: 'view/pedidos/controller.php',
        id: pedidoAtual.id,
        id_responsavel: $('#pedResp').val(),
        data_previsao:  $('#pedPrevisao').val(),
        data_instalacao:$('#pedInstalacao').val(),
        observacoes:    $('#pedObservacoes').val()
    };
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarPedidos();
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

function avancarEtapa() {
    if (!pedidoAtual) return;
    if (!confirm('Avançar o pedido para a próxima etapa?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'avancar', controller: 'view/pedidos/controller.php', id: pedidoAtual.id }
    }).done(function(res) {
        $('#modalPedido').modal('hide');
        alertTop('success', res.mensagem);
        carregarPedidos();
    }).fail(function(xhr) {
        var msg = 'Erro';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

function cancelarPedido() {
    if (!pedidoAtual) return;
    if (!confirm('Tem certeza que deseja cancelar este pedido?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'cancelar', controller: 'view/pedidos/controller.php', id: pedidoAtual.id }
    }).done(function(res) {
        $('#modalPedido').modal('hide');
        alertTop('success', res.mensagem);
        carregarPedidos();
    }).fail(function(xhr) {
        var msg = 'Erro';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
