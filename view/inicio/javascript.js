$(function() {
    carregarResumo();
});

function carregarResumo() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'resumo', controller: 'view/inicio/controller.php' }
    }).done(function(res) {

        // --- Cards ---
        $('#qtdPedidos').text(res.pedidos_andamento ?? 0);
        $('#qtdOrcamentos').text(res.orcamentos_pendentes ?? 0);
        $('#qtdEstoqueZerado').text(res.estoque_zerado ?? 0);
        $('#qtdEstoqueBaixo').text(res.estoque_baixo ?? 0);
        $('#qtdFerramentas').text(res.ferramentas_em_uso ?? 0);
        $('#qtdManutencoes').text(res.manutencoes_abertas ?? 0);

        if ((res.ferramentas_atrasadas ?? 0) > 0) {
            $('#qtdFerrAtrasadas').text(res.ferramentas_atrasadas);
            $('#lblFerrAtrasadas').removeClass('d-none');
        }

        // --- Gráficos ---
        renderGraficoPedidos(res.pedidos_por_etapa ?? []);
        renderGraficoOrcamentos(res.orcamentos_status ?? []);
        renderGraficoMovs(res.movimentacoes_30dias ?? []);

        // --- Alertas estoque ---
        var $tbEst = $('#tblAlertasEstoque tbody').empty();
        var alertas = res.alertas_estoque ?? [];
        if (alertas.length) {
            $.each(alertas, function(i, p) {
                var cor = p.situacao === 'zerado' ? 'text-danger' : 'text-warning';
                $tbEst.append('<tr>' +
                    '<td>' + escHtml(p.nome) + '</td>' +
                    '<td class="text-right ' + cor + ' font-weight-bold">' + parseFloat(p.quantidade_atual).toFixed(2) + ' ' + (p.unidade || '') + '</td>' +
                    '<td class="text-right text-muted">' + parseFloat(p.estoque_minimo).toFixed(2) + '</td>' +
                    '<td><span class="badge badge-' + (p.situacao === 'zerado' ? 'danger' : 'warning') + '">' + (p.situacao === 'zerado' ? 'Zerado' : 'Baixo') + '</span></td>' +
                '</tr>');
            });
        } else {
            $('#semAlertasEstoque').removeClass('d-none');
        }

        // --- Alertas ferramentas ---
        var $tbFerr = $('#tblAlertasFerramentas tbody').empty();
        var alertasF = res.alertas_ferramentas ?? [];
        if (alertasF.length) {
            $.each(alertasF, function(i, f) {
                $tbFerr.append('<tr>' +
                    '<td>' + escHtml(f.nome) + '</td>' +
                    '<td>' + escHtml(f.responsavel) + '</td>' +
                    '<td class="text-center text-danger font-weight-bold">' + f.dias_atraso + 'd</td>' +
                '</tr>');
            });
        } else {
            $('#semAlertasFerramentas').removeClass('d-none');
        }

        // --- Pedidos atrasados ---
        var $tbPed = $('#tblPedidosAtrasados tbody').empty();
        var atrasados = res.pedidos_atrasados ?? [];
        if (atrasados.length) {
            $.each(atrasados, function(i, p) {
                $tbPed.append('<tr>' +
                    '<td><strong>' + escHtml(p.numero) + '</strong></td>' +
                    '<td>' + escHtml(p.cliente) + '</td>' +
                    '<td class="text-center text-danger font-weight-bold">' + p.dias_atraso + 'd</td>' +
                '</tr>');
            });
        } else {
            $('#semPedidosAtrasados').removeClass('d-none');
        }

        // --- Últimos orçamentos ---
        var $tbOrc = $('#tblUltimosOrc tbody').empty();
        var corStatus = { em_elaboracao: 'secondary', enviado: 'primary', aprovado: 'success', recusado: 'danger' };
        var labelStatus = { em_elaboracao: 'Em elaboração', enviado: 'Enviado', aprovado: 'Aprovado', recusado: 'Recusado' };
        $.each(res.ultimos_orcamentos ?? [], function(i, o) {
            var badge = '<span class="badge badge-' + (corStatus[o.status] || 'secondary') + '">' + (labelStatus[o.status] || o.status) + '</span>';
            $tbOrc.append('<tr>' +
                '<td>' + o.id + '</td>' +
                '<td>' + escHtml(o.cliente_nome) + '</td>' +
                '<td>' + escHtml(o.descricao) + '</td>' +
                '<td>' + badge + '</td>' +
                '<td class="text-right">R$ ' + parseFloat(o.valor_total).toLocaleString('pt-BR', {minimumFractionDigits:2}) + '</td>' +
                '<td>' + fmtData(o.criado_em) + '</td>' +
            '</tr>');
        });

    }).fail(function() {
        alertTop('warning', 'Não foi possível carregar o resumo');
    });
}

// ----------------------------------------------------------------
var labelEtapa = {
    aguardando_aprovacao: 'Aguard. Aprov.', projeto: 'Projeto',
    producao: 'Produção', separacao: 'Separação',
    instalacao: 'Instalação', finalizado: 'Finalizado', cancelado: 'Cancelado'
};
var corEtapa = {
    aguardando_aprovacao: '#858796', projeto: '#36b9cc',
    producao: '#4e73df', separacao: '#f6c23e',
    instalacao: '#fd7e14', finalizado: '#1cc88a', cancelado: '#e74a3b'
};

function renderGraficoPedidos(dados) {
    var ctx = document.getElementById('graficoPedidos').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: dados.map(function(d) { return labelEtapa[d.etapa] || d.etapa; }),
            datasets: [{
                label: 'Pedidos',
                data: dados.map(function(d) { return d.total; }),
                backgroundColor: dados.map(function(d) { return corEtapa[d.etapa] || '#4e73df'; }),
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
}

function renderGraficoOrcamentos(dados) {
    var labelOrc = { em_elaboracao: 'Em elaboração', enviado: 'Enviado', aprovado: 'Aprovado', recusado: 'Recusado' };
    var ctx = document.getElementById('graficoOrcamentos').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: dados.map(function(d) { return labelOrc[d.status] || d.status; }),
            datasets: [{
                data: dados.map(function(d) { return d.total; }),
                backgroundColor: ['#858796', '#4e73df', '#1cc88a', '#e74a3b'],
                hoverOffset: 8
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } }
        }
    });
}

function renderGraficoMovs(dados) {
    // Gera os últimos 30 dias como labels
    var dias = [];
    for (var i = 29; i >= 0; i--) {
        var d = new Date();
        d.setDate(d.getDate() - i);
        dias.push(d.toISOString().substring(0, 10));
    }

    // Agrupa por tipo e dia
    var tipos = { entrada: {}, saida: {}, devolucao: {}, ajuste: {} };
    $.each(dados, function(i, m) {
        if (tipos[m.tipo] !== undefined) {
            tipos[m.tipo][m.dia] = parseInt(m.total);
        }
    });

    var corMovs = { entrada: '#1cc88a', saida: '#e74a3b', devolucao: '#36b9cc', ajuste: '#f6c23e' };
    var labelMovs = { entrada: 'Entrada', saida: 'Saída', devolucao: 'Devolução', ajuste: 'Ajuste' };

    var datasets = Object.keys(tipos).map(function(tipo) {
        return {
            label: labelMovs[tipo],
            data: dias.map(function(d) { return tipos[tipo][d] || 0; }),
            borderColor: corMovs[tipo],
            backgroundColor: corMovs[tipo] + '22',
            fill: true,
            tension: 0.3,
            pointRadius: 2
        };
    });

    var ctx = document.getElementById('graficoMovs').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: dias.map(function(d) { return fmtData(d); }),
            datasets: datasets
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'top', labels: { boxWidth: 12 } } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
}

function escHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
