var tabela;

$(function() {
    tabela = $('#tabelaFerramentas').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[1, 'asc']], pageLength: 25, dom: 'Blfrtip',
        buttons: [
            { extend: 'excelHtml5', text: '<i class="fas fa-file-excel"></i> Excel', className: 'btn btn-success btn-sm', exportOptions: { columns: ':not(.no-export)' } }
        ]
    });

    carregarFerramentas();
    carregarUsuarios();

    $('#formFiltros').on('submit', function(e) { e.preventDefault(); carregarFerramentas(); });
    $('#btnLimpar').on('click', function() { $('#filtroNome').val(''); $('#filtroStatus').val(''); carregarFerramentas(); });
    $('#btnNovaFerramenta').on('click', abrirModalNovo);
    $('#btnSalvar').on('click', salvarFerramenta);
    $('#btnConfirmarRetirada').on('click', confirmarRetirada);
    $('#btnConfirmarDevolucao').on('click', confirmarDevolucao);
});

function carregarUsuarios() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'usuarios', controller: 'view/ferramentas/controller.php' }
    }).done(function(res) {
        var opts = '';
        $.each(res.lista, function(i, u) {
            var sel = (u.id == USUARIO_LOGADO_ID) ? ' selected' : '';
            opts += '<option value="' + u.id + '"' + sel + '>' + escapeHtml(u.nome) + '</option>';
        });
        $('#retiradaUsuario, #devolucaoUsuario').html(opts);
    });
}

function carregarFerramentas() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'listing', controller: 'view/ferramentas/controller.php', filtro_nome: $('#filtroNome').val(), filtro_status: $('#filtroStatus').val() }
    }).done(function(res) {
        tabela.clear();
        var corStatus = { disponivel: 'success', em_uso: 'warning', manutencao: 'info', baixada: 'secondary' };
        var corEstado = { otimo: 'success', bom: 'primary', regular: 'warning', ruim: 'danger' };

        $.each(res.lista, function(i, f) {
            var badgeStatus = '<span class="badge badge-' + (corStatus[f.status] || 'secondary') + '">' + f.status.replace('_', ' ') + '</span>';
            var badgeEstado = '<span class="badge badge-' + (corEstado[f.estado] || 'secondary') + '">' + f.estado + '</span>';

            var botaoAcao = '';
            if (pode('ferramentas.mov')) {
                if (f.status === 'disponivel') {
                    botaoAcao = '<button class="btn btn-xs btn-warning mr-1" onclick="abrirRetirada(' + f.id + ',\'' + escapeHtml(f.nome) + '\')" title="Registrar retirada"><i class="fas fa-hand-holding"></i></button>';
                } else if (f.status === 'em_uso') {
                    botaoAcao = '<button class="btn btn-xs btn-success mr-1" onclick="abrirDevolucao(' + f.id + ',\'' + escapeHtml(f.nome) + '\')" title="Registrar devolução"><i class="fas fa-undo"></i></button>';
                }
            }

            var acoes = botaoAcao +
                '<button class="btn btn-xs btn-outline-secondary mr-1" onclick="abrirHistorico(' + f.id + ',\'' + escapeHtml(f.nome) + '\')" title="Histórico"><i class="fas fa-history"></i></button>' +
                '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarFerramenta(' + f.id + ')" title="Editar"><i class="fas fa-edit"></i></button>' +
                '<button class="btn btn-xs btn-outline-danger" onclick="excluirFerramenta(' + f.id + ',\'' + escapeHtml(f.nome) + '\')" title="Excluir"><i class="fas fa-trash"></i></button>';

            tabela.row.add([
                f.id,
                escapeHtml(f.nome),
                f.patrimonio || '—',
                f.categoria  || '—',
                [(f.marca || ''), (f.modelo || '')].filter(Boolean).join(' / ') || '—',
                badgeEstado,
                badgeStatus,
                f.responsavel_atual || '—',
                fmtData(f.previsao_devolucao_atual),
                acoes
            ]);
        });
        tabela.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar ferramentas'); });
}

function abrirModalNovo() {
    $('#tituloModal').text('Nova Ferramenta');
    $('#formFerramenta')[0].reset();
    $('#ferramentaId').val('');
    $('#ferramentaEstado').val('bom');
    $('#modalFerramenta').modal('show');
}

function editarFerramenta(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get', controller: 'view/ferramentas/controller.php', id: id }
    }).done(function(res) {
        var f = res.ferramenta;
        $('#tituloModal').text('Editar Ferramenta');
        $('#ferramentaId').val(f.id);
        $('#ferramentaNome').val(f.nome);
        $('#ferramentaPatrimonio').val(f.patrimonio);
        $('#ferramentaCategoria').val(f.categoria);
        $('#ferramentaMarca').val(f.marca);
        $('#ferramentaModelo').val(f.modelo);
        $('#ferramentaEstado').val(f.estado);
        $('#modalFerramenta').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar ferramenta'); });
}

function salvarFerramenta() {
    var nome = $('#ferramentaNome').val().trim();
    if (!nome) { alertTop('warning', 'Informe o nome da ferramenta'); return; }

    var dados = {
        acao: $('#ferramentaId').val() ? 'update' : 'insert',
        controller: 'view/ferramentas/controller.php',
        id: $('#ferramentaId').val(),
        nome: nome,
        patrimonio: $('#ferramentaPatrimonio').val(),
        categoria:  $('#ferramentaCategoria').val(),
        marca:      $('#ferramentaMarca').val(),
        modelo:     $('#ferramentaModelo').val(),
        estado:     $('#ferramentaEstado').val()
    };

    var btn = $('#btnSalvar').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalFerramenta').modal('hide');
        alertTop('success', res.mensagem);
        carregarFerramentas();
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function excluirFerramenta(id, nome) {
    if (!confirm('Deseja excluir a ferramenta "' + nome + '"?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'delete', controller: 'view/ferramentas/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarFerramentas();
    }).fail(function(xhr) {
        var msg = 'Erro ao excluir';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

function abrirRetirada(id, nome) {
    $('#retiradaId').val(id);
    $('#nomeFerramentaRetirada').text(nome);
    $('#retiradaPrevisao').val('');
    $('#retiradaObservacao').val('');
    // pré-seleciona o usuário logado
    $('#retiradaUsuario').val(USUARIO_LOGADO_ID);
    $('#modalRetirada').modal('show');
}

function confirmarRetirada() {
    if (!$('#retiradaUsuario').val()) { alertTop('warning', 'Selecione quem está pegando a ferramenta'); return; }

    var dados = {
        acao: 'retirar', controller: 'view/ferramentas/controller.php',
        id_ferramenta:      $('#retiradaId').val(),
        id_usuario:         $('#retiradaUsuario').val(),
        previsao_devolucao: $('#retiradaPrevisao').val(),
        observacao:         $('#retiradaObservacao').val()
    };
    var btn = $('#btnConfirmarRetirada').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalRetirada').modal('hide');
        alertTop('success', res.mensagem);
        carregarFerramentas();
    }).fail(function(xhr) {
        var msg = 'Erro';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function abrirDevolucao(id, nome) {
    $('#devolucaoId').val(id);
    $('#nomeFerramentaDevolucao').text(nome);
    $('#devolucaoDano').val('');
    $('#devolucaoObservacao').val('');
    $('#devolucaoUsuario').val(USUARIO_LOGADO_ID);
    $('#modalDevolucao').modal('show');
}

function confirmarDevolucao() {
    if (!$('#devolucaoUsuario').val()) { alertTop('warning', 'Selecione quem está devolvendo a ferramenta'); return; }

    var dados = {
        acao: 'devolver', controller: 'view/ferramentas/controller.php',
        id_ferramenta: $('#devolucaoId').val(),
        id_usuario:    $('#devolucaoUsuario').val(),
        registro_dano: $('#devolucaoDano').val(),
        observacao:    $('#devolucaoObservacao').val()
    };
    var btn = $('#btnConfirmarDevolucao').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalDevolucao').modal('hide');
        alertTop('success', res.mensagem);
        carregarFerramentas();
    }).fail(function(xhr) {
        var msg = 'Erro';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function abrirHistorico(id, nome) {
    $('#nomeFerramentaHistorico').text(nome);
    $('#corpoHistorico').html('<tr><td colspan="6" class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> Carregando...</td></tr>');
    $('#semHistorico').addClass('d-none');
    $('#modalHistorico').modal('show');

    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'historico', controller: 'view/ferramentas/controller.php', id: id }
    }).done(function(res) {
        var lista = res.lista || [];
        if (!lista.length) {
            $('#corpoHistorico').empty();
            $('#semHistorico').removeClass('d-none');
            return;
        }

        var corTipo = { retirada: 'warning', devolucao: 'success' };
        var html = '';
        $.each(lista, function(i, m) {
            var badgeTipo = '<span class="badge badge-' + (corTipo[m.tipo] || 'secondary') + '">' + m.tipo + '</span>';
            var registrante = (m.usuario_registro_nome && m.usuario_registro_nome !== m.usuario_executor_nome)
                ? '<br><small class="text-muted">reg. por: ' + escapeHtml(m.usuario_registro_nome) + '</small>'
                : '';
            var danoObs = [m.registro_dano, m.observacao].filter(Boolean).join(' | ') || '—';

            html += '<tr>' +
                '<td>' + fmtData(m.criado_em) + '</td>' +
                '<td>' + badgeTipo + '</td>' +
                '<td>' + escapeHtml(m.usuario_executor_nome) + registrante + '</td>' +
                '<td>' + escapeHtml(m.usuario_registro_nome || m.usuario_executor_nome) + '</td>' +
                '<td>' + fmtData(m.previsao_devolucao) + '</td>' +
                '<td style="max-width:200px;word-break:break-word;">' + escapeHtml(danoObs) + '</td>' +
            '</tr>';
        });
        $('#corpoHistorico').html(html);
    }).fail(function() {
        $('#corpoHistorico').html('<tr><td colspan="6" class="text-center text-danger">Erro ao carregar histórico</td></tr>');
    });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
