var tabelaEstoque, tabelaMovs, tabelaFerr, tabelaCusto, tabelaMat;

var dtOpts = {
    language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
    pageLength: 25,
    dom: 'Blfrtip',
    buttons: [
        { extend: 'excelHtml5', text: '<i class="fas fa-file-excel"></i> Excel',
          className: 'btn btn-success btn-sm', exportOptions: { columns: ':not(.no-export)' } },
        { extend: 'print', text: '<i class="fas fa-print"></i> Imprimir',
          className: 'btn btn-secondary btn-sm', exportOptions: { columns: ':not(.no-export)' } }
    ]
};

$(function() {
    tabelaEstoque = $('#tabelaEstoque').DataTable($.extend(true, {}, dtOpts, { order: [[8,'asc'],[1,'asc']] }));
    tabelaMovs    = $('#tabelaMovs').DataTable($.extend(true, {}, dtOpts, { order: [[7,'desc']] }));
    tabelaFerr    = $('#tabelaFerremUso').DataTable($.extend(true, {}, dtOpts, { order: [[8,'desc'],[6,'asc']] }));
    tabelaCusto   = $('#tabelaCusto').DataTable($.extend(true, {}, dtOpts, { order: [[7,'desc']] }));
    tabelaMat     = $('#tabelaMat').DataTable($.extend(true, {}, dtOpts, { order: [[7,'desc']] }));

    carregarCategorias();

    // Carrega a aba ativa ao iniciar
    carregarEstoque();

    // Carrega ao trocar de aba
    $('a[data-toggle="tab"]').on('shown.bs.tab', function(e) {
        var aba = $(e.target).attr('href');
        if      (aba === '#tabEstoque')       carregarEstoque();
        else if (aba === '#tabMovimentacoes') carregarMovimentacoes();
        else if (aba === '#tabFerramentas')   carregarFerramentasEmUso();
        else if (aba === '#tabCustoPedido')   carregarCustoPedido();
        else if (aba === '#tabMatManutencao') carregarMateriaisManutencao();
    });

    $('#formFiltroEstoque').on('submit', function(e) { e.preventDefault(); carregarEstoque(); });
    $('#btnLimparEstoque').on('click', function() { $('#estCategoria').val(''); $('#estSituacao').val(''); carregarEstoque(); });

    $('#formFiltroMovs').on('submit', function(e) { e.preventDefault(); carregarMovimentacoes(); });
    $('#btnLimparMovs').on('click', function() { $('#movDataInicio,#movDataFim,#movTipo').val(''); carregarMovimentacoes(); });

    $('#formFiltroCusto').on('submit', function(e) { e.preventDefault(); carregarCustoPedido(); });
    $('#btnLimparCusto').on('click', function() { $('#custoDataInicio,#custoDataFim,#custoStatus').val(''); carregarCustoPedido(); });

    $('#formFiltroMat').on('submit', function(e) { e.preventDefault(); carregarMateriaisManutencao(); });
    $('#btnLimparMat').on('click', function() { $('#matDataInicio,#matDataFim,#matStatus').val(''); carregarMateriaisManutencao(); });
});

function fmtR(val) {
    return 'R$ ' + parseFloat(val || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2});
}

// ----------------------------------------------------------------
function carregarCategorias() {
    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'categorias', controller: 'view/relatorios/controller.php' }
    }).done(function(res) {
        var opts = '<option value="">Todas as categorias</option>';
        $.each(res.lista, function(i, c) { opts += '<option value="' + c.id + '">' + escapeHtml(c.nome) + '</option>'; });
        $('#estCategoria').html(opts);
    });
}

// ----------------------------------------------------------------
function carregarEstoque() {
    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'estoque_atual', controller: 'view/relatorios/controller.php',
                filtro_categoria: $('#estCategoria').val(), filtro_situacao: $('#estSituacao').val() }
    }).done(function(res) {
        tabelaEstoque.clear();
        var total = 0;
        var corSit = { ok: 'success', baixo: 'warning', zerado: 'danger' };
        var labelSit = { ok: 'Normal', baixo: 'Abaixo do mínimo', zerado: 'Zerado' };

        $.each(res.lista, function(i, p) {
            var badge = '<span class="badge badge-' + (corSit[p.situacao] || 'secondary') + '">' + (labelSit[p.situacao] || p.situacao) + '</span>';
            total += parseFloat(p.valor_total_estoque || 0);
            tabelaEstoque.row.add([
                p.codigo || '—',
                escapeHtml(p.nome),
                p.categoria || '—',
                p.unidade_controle || '—',
                parseFloat(p.quantidade_atual).toLocaleString('pt-BR', {minimumFractionDigits: 2}),
                parseFloat(p.estoque_minimo).toLocaleString('pt-BR', {minimumFractionDigits: 2}),
                fmtR(p.custo_unitario),
                fmtR(p.valor_total_estoque),
                badge
            ]);
        });
        tabelaEstoque.draw();
        $('#totalEstoque').text(fmtR(total));
    }).fail(function() { alertTop('danger', 'Erro ao carregar estoque'); });
}

// ----------------------------------------------------------------
function carregarMovimentacoes() {
    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'movimentacoes', controller: 'view/relatorios/controller.php',
                data_inicio: $('#movDataInicio').val(), data_fim: $('#movDataFim').val(),
                filtro_tipo: $('#movTipo').val() }
    }).done(function(res) {
        tabelaMovs.clear();
        var corTipo = { entrada: 'success', saida: 'danger', devolucao: 'info', ajuste: 'warning' };

        $.each(res.lista, function(i, m) {
            var badge = '<span class="badge badge-' + (corTipo[m.tipo] || 'secondary') + '">' + m.tipo + '</span>';
            var registrante = (m.usuario_registro && m.usuario_registro !== m.usuario_executor)
                ? '<br><small class="text-muted">' + escapeHtml(m.usuario_registro) + '</small>' : '';
            tabelaMovs.row.add([
                m.id, badge, m.finalidade || '—',
                escapeHtml(m.usuario_executor) + registrante,
                escapeHtml(m.usuario_registro || m.usuario_executor),
                m.qtd_itens,
                fmtR(m.custo_total),
                fmtData(m.criado_em)
            ]);
        });
        tabelaMovs.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar movimentações'); });
}

// ----------------------------------------------------------------
function carregarFerramentasEmUso() {
    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'ferramentas_em_uso', controller: 'view/relatorios/controller.php' }
    }).done(function(res) {
        tabelaFerr.clear();

        $.each(res.lista, function(i, f) {
            var atrasada = f.situacao === 'atrasada';
            var badge = atrasada
                ? '<span class="badge badge-danger">Atrasada</span>'
                : '<span class="badge badge-success">No prazo</span>';
            var dias = '<span class="' + (atrasada ? 'text-danger font-weight-bold' : '') + '">' + f.dias_fora + ' dias</span>';

            tabelaFerr.row.add([
                f.id,
                escapeHtml(f.nome),
                f.patrimonio || '—',
                f.categoria  || '—',
                escapeHtml(f.responsavel),
                fmtData(f.data_retirada),
                fmtData(f.previsao_devolucao),
                dias,
                badge
            ]);
        });
        tabelaFerr.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar ferramentas'); });
}

// ----------------------------------------------------------------
function carregarCustoPedido() {
    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'custo_pedido', controller: 'view/relatorios/controller.php',
                filtro_status: $('#custoStatus').val(),
                data_inicio: $('#custoDataInicio').val(), data_fim: $('#custoDataFim').val() }
    }).done(function(res) {
        tabelaCusto.clear();
        var totOrc = 0, totMat = 0, totMan = 0, totMarg = 0;

        var labelStatus = {
            aguardando_aprovacao: 'Aguard. aprovação', projeto: 'Projeto',
            producao: 'Produção', separacao: 'Separação',
            instalacao: 'Instalação', finalizado: 'Finalizado'
        };
        var corStatus = {
            aguardando_aprovacao: 'secondary', projeto: 'info', producao: 'primary',
            separacao: 'warning', instalacao: 'warning', finalizado: 'success'
        };

        $.each(res.lista, function(i, p) {
            var margem  = parseFloat(p.margem || 0);
            var badge   = '<span class="badge badge-' + (corStatus[p.status] || 'secondary') + '">' + (labelStatus[p.status] || p.status) + '</span>';
            var corMarg = margem >= 0 ? 'text-success' : 'text-danger';
            totOrc  += parseFloat(p.valor_orcado  || 0);
            totMat  += parseFloat(p.custo_materiais || 0);
            totMan  += parseFloat(p.custo_manutencao || 0);
            totMarg += margem;

            tabelaCusto.row.add([
                '<strong>' + escapeHtml(p.numero) + '</strong>',
                escapeHtml(p.cliente_nome),
                badge,
                fmtR(p.valor_orcado),
                fmtR(p.custo_materiais),
                fmtR(p.custo_manutencao),
                '<span class="' + corMarg + ' font-weight-bold">' + fmtR(margem) + '</span>',
                fmtData(p.criado_em)
            ]);
        });
        tabelaCusto.draw();
        $('#totalOrcado').text(fmtR(totOrc));
        $('#totalMateriais').text(fmtR(totMat));
        $('#totalManutencao').text(fmtR(totMan));
        var corTotMarg = totMarg >= 0 ? 'text-success' : 'text-danger';
        $('#totalMargem').html('<span class="' + corTotMarg + ' font-weight-bold">' + fmtR(totMarg) + '</span>');
    }).fail(function() { alertTop('danger', 'Erro ao carregar custos'); });
}

// ----------------------------------------------------------------
function carregarMateriaisManutencao() {
    $.ajax({ url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'materiais_manutencao', controller: 'view/relatorios/controller.php',
                data_inicio: $('#matDataInicio').val(), data_fim: $('#matDataFim').val(),
                filtro_status: $('#matStatus').val() }
    }).done(function(res) {
        tabelaMat.clear();
        var total = 0;
        var corStatus = { aberta: 'danger', em_execucao: 'warning', encerrada: 'success' };
        var labelStatus = { aberta: 'Aberta', em_execucao: 'Em execução', encerrada: 'Encerrada' };

        $.each(res.lista, function(i, m) {
            var badge = '<span class="badge badge-' + (corStatus[m.status_ordem] || 'secondary') + '">' + (labelStatus[m.status_ordem] || m.status_ordem) + '</span>';
            total += parseFloat(m.custo_total || 0);
            tabelaMat.row.add([
                '#' + m.id_ordem,
                escapeHtml(m.cliente_nome),
                badge,
                escapeHtml(m.descricao),
                parseFloat(m.quantidade).toLocaleString('pt-BR', {minimumFractionDigits: 2}) + (m.unidade_sigla ? ' ' + m.unidade_sigla : ''),
                fmtR(m.custo_unitario),
                fmtR(m.custo_total),
                fmtData(m.criado_em)
            ]);
        });
        tabelaMat.draw();
        $('#totalMat').text(fmtR(total));
    }).fail(function() { alertTop('danger', 'Erro ao carregar materiais'); });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
