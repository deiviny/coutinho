var tabelaPagar, tabelaReceber;
var graficoFluxo = null;
var _auxClientes = [], _auxFornecedores = [], _auxPedidos = [];
var _catPagar = [], _catReceber = [], _catAmbos = [];

var MESES_LABEL = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];

$(function() {
    inicializarTabelas();
    carregarAuxiliares();
    preencherAnoFluxo();
    bindEventos();

    if (!pode('financeiro.lancar')) $('#btnNovoLancamento').hide();
});

// ----------------------------------------------------------------
// Tabelas
// ----------------------------------------------------------------

function inicializarTabelas() {
    var btnExcel = { extend: 'excelHtml5', text: '<i class="fas fa-file-excel"></i> Excel', className: 'btn btn-success btn-sm', exportOptions: { columns: ':not(.no-export)' } };

    tabelaPagar = $('#tabelaPagar').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[4, 'asc']], pageLength: 25, dom: 'Blfrtip',
        buttons: [btnExcel]
    });
    tabelaReceber = $('#tabelaReceber').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[5, 'asc']], pageLength: 25, dom: 'Blfrtip',
        buttons: [btnExcel]
    });
}

// ----------------------------------------------------------------
// Auxiliares
// ----------------------------------------------------------------

function carregarAuxiliares() {
    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'categorias', controller: 'view/financeiro/controller.php', tipo: '' }
    }).done(function(res) {
        var cats = res.lista || [];
        _catAmbos = cats.filter(function(c) { return c.tipo === 'ambos'; });
        _catPagar = cats.filter(function(c) { return c.tipo === 'pagar' || c.tipo === 'ambos'; });
        _catReceber = cats.filter(function(c) { return c.tipo === 'receber' || c.tipo === 'ambos'; });
        preencherCategorias('#filtroCategoriaPagar', _catPagar);
        preencherCategorias('#filtroCategoriaReceber', _catReceber);
        preencherCategorias('#lancCategoria', cats);
    });

    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'clientes', controller: 'view/financeiro/controller.php' }
    }).done(function(res) {
        _auxClientes = res.lista || [];
        var opts = '<option value="">— Selecione —</option>';
        $.each(_auxClientes, function(i, c) { opts += '<option value="' + c.id + '">' + escapeHtml(c.nome) + '</option>'; });
        $('#lancCliente').html(opts);
    });

    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'fornecedores', controller: 'view/financeiro/controller.php' }
    }).done(function(res) {
        _auxFornecedores = res.lista || [];
        var opts = '<option value="">— Selecione —</option>';
        $.each(_auxFornecedores, function(i, f) { opts += '<option value="' + f.id + '">' + escapeHtml(f.nome) + '</option>'; });
        $('#lancFornecedor').html(opts);
    });

    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'pedidos', controller: 'view/financeiro/controller.php' }
    }).done(function(res) {
        _auxPedidos = res.lista || [];
        var opts = '<option value="">— Selecione —</option>';
        $.each(_auxPedidos, function(i, p) { opts += '<option value="' + p.id + '">' + escapeHtml(p.numero) + '</option>'; });
        $('#lancPedido').html(opts);
    });

    carregarResumo();
    carregarPagar();
    carregarReceber();
}

function preencherCategorias(sel, lista) {
    var opts = '<option value="">— Categoria —</option>';
    $.each(lista, function(i, c) { opts += '<option value="' + c.id + '">' + escapeHtml(c.nome) + '</option>'; });
    $(sel).html(opts);
}

// ----------------------------------------------------------------
// Eventos
// ----------------------------------------------------------------

function bindEventos() {
    $('[data-ftab]').on('click', function(e) {
        e.preventDefault();
        var tab = $(this).data('ftab');
        $('[data-ftab]').removeClass('active');
        $(this).addClass('active');
        $('#ftabPagar, #ftabReceber, #ftabFluxo').hide();
        $('#ftab' + tab.charAt(0).toUpperCase() + tab.slice(1)).show();
        if (tab === 'fluxo') carregarFluxo();
    });

    $('#formFiltrosPagar').on('submit', function(e) { e.preventDefault(); carregarPagar(); });
    $('#btnLimparPagar').on('click', function() {
        $('#filtroStatusPagar').val('pendente'); $('#filtroCategoriaPagar').val('');
        $('#filtroDepagar').val(''); $('#filtroAtepagar').val('');
        carregarPagar();
    });

    $('#formFiltrosReceber').on('submit', function(e) { e.preventDefault(); carregarReceber(); });
    $('#btnLimparReceber').on('click', function() {
        $('#filtroStatusReceber').val('pendente'); $('#filtroCategoriaReceber').val('');
        $('#filtroDereceber').val(''); $('#filtroAtereceber').val('');
        carregarReceber();
    });

    $('#btnCarregarFluxo').on('click', carregarFluxo);
    $('#btnNovoLancamento').on('click', function() { abrirModalNovo(); });
    $('#btnSalvarLanc').on('click', salvarLancamento);
    $('#btnConfirmarBaixa').on('click', confirmarBaixa);

    $('#lancTipo').on('change', function() {
        var tipo = $(this).val();
        var cats = tipo === 'pagar' ? _catPagar : (tipo === 'receber' ? _catReceber : _catAmbos.concat(_catPagar, _catReceber));
        preencherCategorias('#lancCategoria', cats);
    });

    $('#lancVinculo').on('change', function() {
        var v = $(this).val();
        $('#grpVinculoCliente, #grpVinculoFornecedor, #grpVinculoPedido').hide();
        if (v === 'cliente')    $('#grpVinculoCliente').show();
        if (v === 'fornecedor') $('#grpVinculoFornecedor').show();
        if (v === 'pedido')     $('#grpVinculoPedido').show();
    });

    $('#btnNovaCategoria').on('click', function() {
        var nome = prompt('Nome da nova categoria:');
        if (!nome) return;
        var tipo = $('#lancTipo').val() || 'ambos';
        $.ajax({
            url: 'router.php', type: 'POST', dataType: 'json',
            data: { acao: 'inserir_categoria', controller: 'view/financeiro/controller.php', nome: nome, tipo: tipo }
        }).done(function(res) {
            alertTop('success', res.mensagem);
            carregarAuxiliares();
        }).fail(function() { alertTop('danger', 'Erro ao criar categoria'); });
    });
}

// ----------------------------------------------------------------
// Resumo
// ----------------------------------------------------------------

function carregarResumo() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'resumo', controller: 'view/financeiro/controller.php' }
    }).done(function(r) {
        var fmt = function(v) { return 'R$ ' + parseFloat(v || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2}); };
        $('#cardAPagar').text(fmt(r.a_pagar));
        $('#cardVencidosPagar').text(fmt(r.vencidos_pagar));
        $('#cardAReceber').text(fmt(r.a_receber));
        $('#cardRecebidoMes').text(fmt(r.recebido_mes));
        $('#cardPagoMes').text(fmt(r.pago_mes));
        var saldo = parseFloat(r.saldo_projetado || 0);
        $('#cardSaldo').text(fmt(saldo)).removeClass('text-success text-danger').addClass(saldo >= 0 ? 'text-success' : 'text-danger');
    });
}

// ----------------------------------------------------------------
// Listing A Pagar
// ----------------------------------------------------------------

function carregarPagar() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: {
            acao: 'listing', controller: 'view/financeiro/controller.php',
            tipo: 'pagar',
            filtro_status:    $('#filtroStatusPagar').val(),
            filtro_categoria: $('#filtroCategoriaPagar').val(),
            filtro_de:        $('#filtroDepagar').val(),
            filtro_ate:       $('#filtroAtepagar').val()
        }
    }).done(function(res) {
        tabelaPagar.clear();
        var hoje = new Date().toISOString().slice(0,10);
        $.each(res.lista, function(i, l) {
            var badge = badgeStatus(l.status, l.tipo);
            var vencClass = (l.status === 'pendente' && l.data_vencimento < hoje) ? 'text-danger font-weight-bold' : '';

            var acoes = '';
            if (l.status === 'pendente') {
                if (pode('financeiro.baixar')) {
                    acoes += '<button class="btn btn-xs btn-success mr-1" onclick="abrirBaixar(' + l.id + ',\'pagar\',\'' + escapeHtml(l.descricao) + '\')" title="Registrar pagamento"><i class="fas fa-check"></i></button>';
                }
                if (pode('financeiro.lancar')) {
                    acoes += '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarLancamento(' + l.id + ')" title="Editar"><i class="fas fa-edit"></i></button>';
                    acoes += '<button class="btn btn-xs btn-outline-danger" onclick="excluirLancamento(' + l.id + ')" title="Excluir"><i class="fas fa-trash"></i></button>';
                }
            }

            tabelaPagar.row.add([
                escapeHtml(l.descricao),
                escapeHtml(l.categoria_nome || '—'),
                escapeHtml(l.fornecedor_nome || '—'),
                'R$ ' + parseFloat(l.valor).toLocaleString('pt-BR', {minimumFractionDigits: 2}),
                '<span class="' + vencClass + '">' + fmtData(l.data_vencimento) + '</span>',
                fmtData(l.data_pagamento),
                badge,
                acoes
            ]);
        });
        tabelaPagar.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar contas a pagar'); });
}

// ----------------------------------------------------------------
// Listing A Receber
// ----------------------------------------------------------------

function carregarReceber() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: {
            acao: 'listing', controller: 'view/financeiro/controller.php',
            tipo: 'receber',
            filtro_status:    $('#filtroStatusReceber').val(),
            filtro_categoria: $('#filtroCategoriaReceber').val(),
            filtro_de:        $('#filtroDereceber').val(),
            filtro_ate:       $('#filtroAtereceber').val()
        }
    }).done(function(res) {
        tabelaReceber.clear();
        var hoje = new Date().toISOString().slice(0,10);
        $.each(res.lista, function(i, l) {
            var badge = badgeStatus(l.status, l.tipo);
            var vencClass = (l.status === 'pendente' && l.data_vencimento < hoje) ? 'text-danger font-weight-bold' : '';

            var acoes = '';
            if (l.status === 'pendente') {
                if (pode('financeiro.baixar')) {
                    acoes += '<button class="btn btn-xs btn-success mr-1" onclick="abrirBaixar(' + l.id + ',\'receber\',\'' + escapeHtml(l.descricao) + '\')" title="Registrar recebimento"><i class="fas fa-check"></i></button>';
                }
                if (pode('financeiro.lancar')) {
                    acoes += '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarLancamento(' + l.id + ')" title="Editar"><i class="fas fa-edit"></i></button>';
                    acoes += '<button class="btn btn-xs btn-outline-danger" onclick="excluirLancamento(' + l.id + ')" title="Excluir"><i class="fas fa-trash"></i></button>';
                }
            }

            tabelaReceber.row.add([
                escapeHtml(l.descricao),
                escapeHtml(l.categoria_nome || '—'),
                escapeHtml(l.cliente_nome || '—'),
                escapeHtml(l.pedido_numero || '—'),
                'R$ ' + parseFloat(l.valor).toLocaleString('pt-BR', {minimumFractionDigits: 2}),
                '<span class="' + vencClass + '">' + fmtData(l.data_vencimento) + '</span>',
                fmtData(l.data_pagamento),
                badge,
                acoes
            ]);
        });
        tabelaReceber.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar contas a receber'); });
}

function badgeStatus(status, tipo) {
    var cor = { pendente: 'warning', pago: 'success', cancelado: 'secondary' };
    var label = { pendente: 'Pendente', pago: (tipo === 'receber' ? 'Recebido' : 'Pago'), cancelado: 'Cancelado' };
    return '<span class="badge badge-' + (cor[status] || 'secondary') + '">' + (label[status] || status) + '</span>';
}

// ----------------------------------------------------------------
// Modal Lançamento
// ----------------------------------------------------------------

function abrirModalNovo(tipo) {
    $('#tituloLancamento').text('Novo Lançamento');
    $('#lancId').val('');
    $('#lancTipo').val(tipo || 'pagar').trigger('change');
    $('#lancDescricao').val('');
    $('#lancValor').val('0,00');
    $('#lancVencimento').val(new Date().toISOString().slice(0,10));
    $('#lancVinculo').val('').trigger('change');
    $('#lancObservacoes').val('');
    $('#btnSalvarLanc').show();
    $('#lancTipo, #lancDescricao, #lancValor, #lancVencimento, #lancCategoria, #lancVinculo, #lancObservacoes').prop('disabled', false);
    $('#modalLancamento').modal('show');
}

function editarLancamento(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get', controller: 'view/financeiro/controller.php', id: id }
    }).done(function(res) {
        var l = res.lancamento;
        $('#tituloLancamento').text('Editar Lançamento');
        $('#lancId').val(l.id);
        $('#lancTipo').val(l.tipo).trigger('change');
        setTimeout(function() { $('#lancCategoria').val(l.id_categoria); }, 100);
        $('#lancDescricao').val(l.descricao);
        $('#lancValor').val(fmtMoedaInput(l.valor));
        $('#lancVencimento').val(l.data_vencimento);
        $('#lancObservacoes').val(l.observacoes || '');

        // Vínculo
        if (l.id_cliente) {
            $('#lancVinculo').val('cliente').trigger('change');
            $('#lancCliente').val(l.id_cliente);
        } else if (l.id_fornecedor) {
            $('#lancVinculo').val('fornecedor').trigger('change');
            $('#lancFornecedor').val(l.id_fornecedor);
        } else if (l.id_pedido) {
            $('#lancVinculo').val('pedido').trigger('change');
            $('#lancPedido').val(l.id_pedido);
        } else {
            $('#lancVinculo').val('').trigger('change');
        }

        $('#btnSalvarLanc').show();
        $('#lancTipo, #lancDescricao, #lancValor, #lancVencimento, #lancCategoria, #lancVinculo, #lancObservacoes').prop('disabled', false);
        $('#modalLancamento').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar lançamento'); });
}

function salvarLancamento() {
    var desc = $('#lancDescricao').val().trim();
    if (!desc) { alertTop('warning', 'Informe a descrição'); return; }
    var valor = parseMoeda($('#lancValor').val());
    if (valor <= 0) { alertTop('warning', 'Informe o valor'); return; }
    if (!$('#lancVencimento').val()) { alertTop('warning', 'Informe o vencimento'); return; }

    var vinculo = $('#lancVinculo').val();
    var id = $('#lancId').val();
    var dados = {
        acao:           id ? 'update' : 'insert',
        controller:     'view/financeiro/controller.php',
        id:             id,
        tipo:           $('#lancTipo').val(),
        descricao:      desc,
        valor:          valor,
        data_vencimento: $('#lancVencimento').val(),
        id_categoria:   $('#lancCategoria').val() || null,
        id_cliente:     vinculo === 'cliente'    ? $('#lancCliente').val()    : null,
        id_fornecedor:  vinculo === 'fornecedor' ? $('#lancFornecedor').val() : null,
        id_pedido:      vinculo === 'pedido'     ? $('#lancPedido').val()     : null,
        observacoes:    $('#lancObservacoes').val()
    };

    var btn = $('#btnSalvarLanc').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalLancamento').modal('hide');
        alertTop('success', res.mensagem);
        carregarPagar(); carregarReceber(); carregarResumo();
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function excluirLancamento(id) {
    if (!confirm('Excluir este lançamento?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'delete', controller: 'view/financeiro/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarPagar(); carregarReceber(); carregarResumo();
    }).fail(function(xhr) {
        var msg = 'Erro ao excluir';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

// ----------------------------------------------------------------
// Modal Baixar
// ----------------------------------------------------------------

function abrirBaixar(id, tipo, descricao) {
    $('#baixarId').val(id);
    $('#tituloBaixar').text(tipo === 'receber' ? 'Confirmar Recebimento' : 'Confirmar Pagamento');
    $('#textoBaixar').text((tipo === 'receber' ? 'Marcar como recebido: ' : 'Marcar como pago: ') + descricao);
    $('#baixarData').val(new Date().toISOString().slice(0,10));
    $('#modalBaixar').modal('show');
}

function confirmarBaixa() {
    var id   = $('#baixarId').val();
    var data = $('#baixarData').val();
    if (!data) { alertTop('warning', 'Informe a data'); return; }

    var btn = $('#btnConfirmarBaixa').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json',
        data: JSON.stringify({ acao: 'baixar', controller: 'view/financeiro/controller.php', id: id, data_pagamento: data })
    }).done(function(res) {
        $('#modalBaixar').modal('hide');
        alertTop('success', res.mensagem);
        carregarPagar(); carregarReceber(); carregarResumo();
    }).fail(function(xhr) {
        var msg = 'Erro ao baixar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

// ----------------------------------------------------------------
// Fluxo de Caixa
// ----------------------------------------------------------------

function preencherAnoFluxo() {
    var anoAtual = new Date().getFullYear();
    var opts = '';
    for (var a = anoAtual; a >= anoAtual - 3; a--) {
        opts += '<option value="' + a + '"' + (a === anoAtual ? ' selected' : '') + '>' + a + '</option>';
    }
    $('#filtroAnoFluxo').html(opts);
}

function carregarFluxo() {
    var ano = $('#filtroAnoFluxo').val();
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'fluxo', controller: 'view/financeiro/controller.php', ano: ano }
    }).done(function(res) {
        renderFluxo(res.dados || []);
    }).fail(function() { alertTop('danger', 'Erro ao carregar fluxo de caixa'); });
}

function renderFluxo(dados) {
    var labels    = dados.map(function(d) { return MESES_LABEL[parseInt(d.mes.split('-')[1]) - 1]; });
    var entradas  = dados.map(function(d) { return d.entradas; });
    var saidas    = dados.map(function(d) { return d.saidas; });
    var resultado = dados.map(function(d) { return d.resultado; });

    if (graficoFluxo) graficoFluxo.destroy();

    graficoFluxo = new Chart($('#graficoFluxo')[0].getContext('2d'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                { label: 'Entradas', data: entradas,  backgroundColor: 'rgba(40,167,69,0.7)',  borderColor: '#28a745', borderWidth: 1 },
                { label: 'Saídas',   data: saidas,    backgroundColor: 'rgba(220,53,69,0.7)',  borderColor: '#dc3545', borderWidth: 1 },
                { label: 'Resultado', data: resultado, type: 'line', borderColor: '#007bff', backgroundColor: 'transparent', borderWidth: 2, pointRadius: 4, tension: 0.3 }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: { ticks: { callback: function(v) { return 'R$ ' + v.toLocaleString('pt-BR', {minimumFractionDigits: 2}); } } }
            }
        }
    });

    // Tabela
    var acumulado = 0;
    var html = '';
    $.each(dados, function(i, d) {
        acumulado += d.resultado;
        var resClass = d.resultado >= 0 ? 'text-success' : 'text-danger';
        var acClass  = acumulado  >= 0 ? 'text-success' : 'text-danger';
        var fmt = function(v) { return 'R$ ' + parseFloat(v || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2}); };
        html +=
            '<tr>' +
            '<td>' + MESES_LABEL[parseInt(d.mes.split('-')[1]) - 1] + '/' + d.mes.split('-')[0] + '</td>' +
            '<td class="text-right text-success">' + fmt(d.entradas) + '</td>' +
            '<td class="text-right text-danger">'  + fmt(d.saidas)   + '</td>' +
            '<td class="text-right ' + resClass + '">' + fmt(d.resultado) + '</td>' +
            '<td class="text-right font-weight-bold ' + acClass + '">' + fmt(acumulado) + '</td>' +
            '</tr>';
    });
    $('#corpoFluxo').html(html);
}

// ----------------------------------------------------------------
// Utilitário
// ----------------------------------------------------------------

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
