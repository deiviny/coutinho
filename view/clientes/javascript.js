var tabela;
var _histClienteId = null;

$(function() {
    inicializarTabela();
    carregarClientes();
    bindEventos();

    if (!pode('clientes.criar_editar')) $('#btnNovoCliente').hide();

    $('#inputAnexo').on('change', function() {
        var file = this.files[0];
        if (!file || !_histClienteId) return;
        uploadAnexo(_histClienteId, file);
        this.value = '';
    });
});

// ----------------------------------------------------------------
// Tabela
// ----------------------------------------------------------------

function inicializarTabela() {
    tabela = $('#tabelaClientes').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[1, 'asc']],
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        dom: 'Blfrtip',
        buttons: [
            {
                extend: 'excelHtml5',
                text: '<i class="fas fa-file-excel"></i> Excel',
                className: 'btn btn-success btn-sm',
                exportOptions: { columns: ':not(.no-export)' }
            },
            {
                extend: 'pdfHtml5',
                text: '<i class="fas fa-file-pdf"></i> PDF',
                className: 'btn btn-danger btn-sm',
                orientation: 'landscape',
                exportOptions: { columns: ':not(.no-export)' }
            }
        ]
    });
}

function carregarClientes() {
    $.ajax({
        url: 'router.php',
        type: 'POST',
        dataType: 'json',
        data: {
            acao: 'listing',
            controller: 'view/clientes/controller.php',
            filtro_nome: $('#filtroNome').val(),
            filtro_tipo: $('#filtroTipo').val()
        }
    }).done(function(res) {
        tabela.clear();

        $.each(res.lista, function(i, c) {
            var badge = c.tipo === 'pj'
                ? '<span class="badge badge-info">PJ</span>'
                : '<span class="badge badge-secondary">PF</span>';

            var acoes =
                '<button class="btn btn-xs btn-outline-secondary mr-1" onclick="abrirHistorico(' + c.id + ',\'' + escapeHtml(c.nome) + '\')" title="Histórico"><i class="fas fa-history"></i></button>';
            if (pode('clientes.criar_editar')) {
                acoes +=
                    '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarCliente(' + c.id + ')" title="Editar">' +
                        '<i class="fas fa-edit"></i>' +
                    '</button>';
            }
            if (pode('clientes.excluir')) {
                acoes +=
                    '<button class="btn btn-xs btn-outline-danger" onclick="excluirCliente(' + c.id + ',\'' + escapeHtml(c.nome) + '\')" title="Excluir">' +
                        '<i class="fas fa-trash"></i>' +
                    '</button>';
            }

            tabela.row.add([
                c.id,
                escapeHtml(c.nome),
                badge,
                c.cpf_cnpj || '—',
                c.whatsapp  || '—',
                c.email     || '—',
                c.total_pedidos,
                acoes
            ]);
        });

        tabela.draw();
    }).fail(function() {
        alertTop('danger', 'Erro ao carregar clientes');
    });
}

// ----------------------------------------------------------------
// Eventos
// ----------------------------------------------------------------

function bindEventos() {
    $('#formFiltros').on('submit', function(e) {
        e.preventDefault();
        carregarClientes();
    });

    $('#btnLimparFiltros').on('click', function() {
        $('#filtroNome').val('');
        $('#filtroTipo').val('');
        carregarClientes();
    });

    $('#btnNovoCliente').on('click', function() {
        abrirModalNovo();
    });

    $('#btnSalvarCliente').on('click', function() {
        salvarCliente();
    });

    $('#btnAddTelefone').on('click', function() {
        addLinhaFone();
    });

    $('#btnAddEndereco').on('click', function() {
        addLinhaEndereco();
    });
}

// ----------------------------------------------------------------
// Modal
// ----------------------------------------------------------------

function abrirModalNovo() {
    $('#tituloModal').text('Novo Cliente');
    $('#formCliente')[0].reset();
    $('#clienteId').val('');
    $('#listaTelefones').empty();
    $('#listaEnderecos').empty();
    addLinhaFone();
    addLinhaEndereco();
    $('#modalCliente').modal('show');
}

function editarCliente(id) {
    $.ajax({
        url: 'router.php',
        type: 'POST',
        dataType: 'json',
        data: { acao: 'get', controller: 'view/clientes/controller.php', id: id }
    }).done(function(res) {
        var c = res.cliente;
        $('#tituloModal').text('Editar Cliente');
        $('#clienteId').val(c.id);
        $('#clienteNome').val(c.nome);
        $('#clienteTipo').val(c.tipo);
        $('#clienteCpfCnpj').val(c.cpf_cnpj);
        $('#clienteWhatsapp').val(c.whatsapp);
        $('#clienteEmail').val(c.email);
        $('#clienteObservacoes').val(c.observacoes);

        $('#listaTelefones').empty();
        if (c.telefones && c.telefones.length > 0) {
            $.each(c.telefones, function(i, t) { addLinhaFone(t); });
        } else {
            addLinhaFone();
        }

        $('#listaEnderecos').empty();
        if (c.enderecos && c.enderecos.length > 0) {
            $.each(c.enderecos, function(i, e) { addLinhaEndereco(e); });
        } else {
            addLinhaEndereco();
        }

        $('#modalCliente').modal('show');
    }).fail(function() {
        alertTop('danger', 'Erro ao carregar dados do cliente');
    });
}

function salvarCliente() {
    var nome = $('#clienteNome').val().trim();
    if (!nome) {
        alertTop('warning', 'Informe o nome do cliente');
        return;
    }

    var telefones = [];
    $('#listaTelefones .linha-fone').each(function() {
        var num = $(this).find('.fone-numero').val().trim();
        if (num) {
            telefones.push({ numero: num, tipo: $(this).find('.fone-tipo').val() });
        }
    });

    var enderecos = [];
    $('#listaEnderecos .linha-endereco').each(function() {
        var log = $(this).find('.end-logradouro').val().trim();
        if (log) {
            enderecos.push({
                logradouro:  log,
                numero:      $(this).find('.end-numero').val(),
                complemento: $(this).find('.end-complemento').val(),
                bairro:      $(this).find('.end-bairro').val(),
                cidade:      $(this).find('.end-cidade').val(),
                estado:      $(this).find('.end-estado').val(),
                cep:         $(this).find('.end-cep').val()
            });
        }
    });

    var dados = {
        acao:        $('#clienteId').val() ? 'update' : 'insert',
        controller:  'view/clientes/controller.php',
        id:          $('#clienteId').val(),
        nome:        nome,
        tipo:        $('#clienteTipo').val(),
        cpf_cnpj:    $('#clienteCpfCnpj').val(),
        whatsapp:    $('#clienteWhatsapp').val(),
        email:       $('#clienteEmail').val(),
        observacoes: $('#clienteObservacoes').val(),
        telefones:   telefones,
        enderecos:   enderecos
    };

    var btn = $('#btnSalvarCliente').prop('disabled', true);

    $.ajax({
        url: 'router.php',
        type: 'POST',
        dataType: 'json',
        contentType: 'application/json',
        data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalCliente').modal('hide');
        alertTop('success', res.mensagem);
        carregarClientes();
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() {
        btn.prop('disabled', false);
    });
}

function excluirCliente(id, nome) {
    if (!confirm('Deseja excluir o cliente "' + nome + '"?')) return;

    $.ajax({
        url: 'router.php',
        type: 'POST',
        dataType: 'json',
        data: { acao: 'delete', controller: 'view/clientes/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarClientes();
    }).fail(function(xhr) {
        var msg = 'Erro ao excluir';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

// ----------------------------------------------------------------
// Telefones dinâmicos
// ----------------------------------------------------------------

function addLinhaFone(dados) {
    dados = dados || {};
    var html =
        '<div class="input-group input-group-sm mb-1 linha-fone">' +
            '<input type="text" class="form-control fone-numero" placeholder="(11) 99999-9999" value="' + escapeHtml(dados.numero || '') + '">' +
            '<select class="form-control fone-tipo" style="max-width:120px;">' +
                '<option value="celular"'   + (dados.tipo === 'celular'   ? ' selected' : '') + '>Celular</option>' +
                '<option value="fixo"'      + (dados.tipo === 'fixo'      ? ' selected' : '') + '>Fixo</option>' +
                '<option value="whatsapp"'  + (dados.tipo === 'whatsapp'  ? ' selected' : '') + '>WhatsApp</option>' +
                '<option value="outro"'     + (dados.tipo === 'outro'     ? ' selected' : '') + '>Outro</option>' +
            '</select>' +
            '<div class="input-group-append">' +
                '<button type="button" class="btn btn-outline-danger btn-remover-fone"><i class="fas fa-times"></i></button>' +
            '</div>' +
        '</div>';

    $('#listaTelefones').append(html);

    $('#listaTelefones').off('click', '.btn-remover-fone').on('click', '.btn-remover-fone', function() {
        $(this).closest('.linha-fone').remove();
    });
}

// ----------------------------------------------------------------
// Endereços dinâmicos
// ----------------------------------------------------------------

function addLinhaEndereco(dados) {
    dados = dados || {};
    var idx = $('#listaEnderecos .linha-endereco').length;
    var html =
        '<div class="card card-body p-2 mb-2 linha-endereco">' +
            '<div class="d-flex justify-content-between mb-1">' +
                '<strong class="small">Endereço ' + (idx + 1) + '</strong>' +
                '<button type="button" class="btn btn-xs btn-outline-danger btn-remover-end"><i class="fas fa-times"></i></button>' +
            '</div>' +
            '<div class="row">' +
                '<div class="col-md-6 form-group mb-1"><input type="text" class="form-control form-control-sm end-logradouro" placeholder="Logradouro *" value="' + escapeHtml(dados.logradouro || '') + '"></div>' +
                '<div class="col-md-2 form-group mb-1"><input type="text" class="form-control form-control-sm end-numero" placeholder="Nº" value="' + escapeHtml(dados.numero || '') + '"></div>' +
                '<div class="col-md-4 form-group mb-1"><input type="text" class="form-control form-control-sm end-complemento" placeholder="Complemento" value="' + escapeHtml(dados.complemento || '') + '"></div>' +
            '</div>' +
            '<div class="row">' +
                '<div class="col-md-3 form-group mb-1"><input type="text" class="form-control form-control-sm end-bairro" placeholder="Bairro" value="' + escapeHtml(dados.bairro || '') + '"></div>' +
                '<div class="col-md-4 form-group mb-1"><input type="text" class="form-control form-control-sm end-cidade" placeholder="Cidade" value="' + escapeHtml(dados.cidade || '') + '"></div>' +
                '<div class="col-md-2 form-group mb-1"><input type="text" class="form-control form-control-sm end-estado" placeholder="UF" maxlength="2" value="' + escapeHtml(dados.estado || '') + '"></div>' +
                '<div class="col-md-3 form-group mb-1"><input type="text" class="form-control form-control-sm end-cep" placeholder="CEP" value="' + escapeHtml(dados.cep || '') + '"></div>' +
            '</div>' +
        '</div>';

    $('#listaEnderecos').append(html);

    $('#listaEnderecos').off('click', '.btn-remover-end').on('click', '.btn-remover-end', function() {
        $(this).closest('.linha-endereco').remove();
    });
}

// ----------------------------------------------------------------
// Histórico
// ----------------------------------------------------------------

function abrirHistorico(id, nome) {
    _histClienteId = id;
    $('#tituloHistorico').text('Histórico — ' + nome);
    $('#corpoHistPedidos').html('<tr><td colspan="7" class="text-center text-muted">Carregando...</td></tr>');
    $('#corpoHistOrcamentos').html('<tr><td colspan="6" class="text-center text-muted">Carregando...</td></tr>');
    $('#corpoAnexos').html('<tr><td colspan="6" class="text-center text-muted">Carregando...</td></tr>');

    // Garante aba pedidos ativa ao abrir
    $('[data-htab]').removeClass('active');
    $('[data-htab="pedidos"]').addClass('active');
    $('#htabPedidos').show();
    $('#htabOrcamentos').hide();
    $('#htabAnexos').hide();

    $('#modalHistorico').modal('show');

    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'historico', controller: 'view/clientes/controller.php', id: id }
    }).done(function(res) {
        renderHistPedidos(res.pedidos || []);
        renderHistOrcamentos(res.orcamentos || []);
    }).fail(function() {
        $('#corpoHistPedidos').html('<tr><td colspan="7" class="text-center text-danger">Erro ao carregar</td></tr>');
    });

    carregarAnexos(id);
}

function renderHistPedidos(lista) {
    $('#badgePedidos').text(lista.length);
    if (!lista.length) {
        $('#corpoHistPedidos').html('<tr><td colspan="7" class="text-center text-muted">Nenhum pedido encontrado</td></tr>');
        return;
    }
    var ETAPAS = {
        aguardando_aprovacao: { label: 'Aguardando',  cor: '#6c757d' },
        projeto:              { label: 'Projeto',      cor: '#17a2b8' },
        producao:             { label: 'Produção',     cor: '#ffc107' },
        separacao:            { label: 'Separação',    cor: '#fd7e14' },
        instalacao:           { label: 'Instalação',   cor: '#007bff' },
        finalizado:           { label: 'Finalizado',   cor: '#28a745' },
        cancelado:            { label: 'Cancelado',    cor: '#dc3545' }
    };
    var html = '';
    $.each(lista, function(i, p) {
        var etapa = ETAPAS[p.status] || { label: p.status, cor: '#999' };
        html +=
            '<tr>' +
            '<td><strong>' + escapeHtml(p.numero) + '</strong></td>' +
            '<td><span class="badge" style="background:' + etapa.cor + ';color:#fff;">' + etapa.label + '</span></td>' +
            '<td>' + escapeHtml(p.responsavel_nome || '—') + '</td>' +
            '<td>R$ ' + parseFloat(p.valor_total || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2}) + '</td>' +
            '<td>' + fmtData(p.data_previsao) + '</td>' +
            '<td>' + fmtData(p.data_instalacao) + '</td>' +
            '<td>' + fmtData(p.criado_em) + '</td>' +
            '</tr>';
    });
    $('#corpoHistPedidos').html(html);
}

function renderHistOrcamentos(lista) {
    $('#badgeOrcamentos').text(lista.length);
    if (!lista.length) {
        $('#corpoHistOrcamentos').html('<tr><td colspan="6" class="text-center text-muted">Nenhum orçamento encontrado</td></tr>');
        return;
    }
    var corStatus = { em_elaboracao: 'secondary', enviado: 'primary', aprovado: 'success', recusado: 'danger' };
    var labelStatus = { em_elaboracao: 'Em elaboração', enviado: 'Enviado', aprovado: 'Aprovado', recusado: 'Recusado' };
    var html = '';
    $.each(lista, function(i, o) {
        html +=
            '<tr>' +
            '<td>' + o.id + '</td>' +
            '<td>' + escapeHtml(o.descricao) + '</td>' +
            '<td><span class="badge badge-' + (corStatus[o.status] || 'secondary') + '">' + (labelStatus[o.status] || o.status) + '</span></td>' +
            '<td>R$ ' + parseFloat(o.valor_total || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2}) + '</td>' +
            '<td>' + escapeHtml(o.usuario_nome || '—') + '</td>' +
            '<td>' + fmtData(o.criado_em) + '</td>' +
            '</tr>';
    });
    $('#corpoHistOrcamentos').html(html);
}

$(document).on('click', '[data-htab]', function(e) {
    e.preventDefault();
    var tab = $(this).data('htab');
    $('[data-htab]').removeClass('active');
    $(this).addClass('active');
    $('#htabPedidos').hide();
    $('#htabOrcamentos').hide();
    $('#htabAnexos').hide();
    if (tab === 'pedidos')    $('#htabPedidos').show();
    else if (tab === 'orcamentos') $('#htabOrcamentos').show();
    else                      $('#htabAnexos').show();
});

// ----------------------------------------------------------------
// Anexos
// ----------------------------------------------------------------

function carregarAnexos(idCliente) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'listar_anexos', controller: 'view/clientes/controller.php', id: idCliente }
    }).done(function(res) {
        renderAnexos(res.lista || []);
    }).fail(function() {
        $('#corpoAnexos').html('<tr><td colspan="6" class="text-center text-danger">Erro ao carregar anexos</td></tr>');
    });
}

function renderAnexos(lista) {
    $('#badgeAnexos').text(lista.length);
    if (!lista.length) {
        $('#corpoAnexos').html('<tr><td colspan="6" class="text-center text-muted">Nenhum anexo</td></tr>');
        return;
    }
    var icones = {
        'application/pdf': 'fa-file-pdf text-danger',
        'image/jpeg': 'fa-file-image text-warning',
        'image/png':  'fa-file-image text-warning',
        'image/gif':  'fa-file-image text-warning',
        'image/webp': 'fa-file-image text-warning',
        'text/plain': 'fa-file-alt text-secondary',
    };
    var html = '';
    $.each(lista, function(i, a) {
        var icone = icones[a.tipo_mime] || 'fa-file text-secondary';
        var kb = a.tamanho < 1024 * 1024
            ? Math.ceil(a.tamanho / 1024) + ' KB'
            : (a.tamanho / (1024 * 1024)).toFixed(1) + ' MB';
        var urlDownload = 'router.php?acao=download_anexo&controller=view/clientes/controller.php&id=' + a.id;
        html +=
            '<tr>' +
            '<td><i class="fas ' + icone + ' mr-1"></i><a href="' + urlDownload + '" target="_blank">' + escapeHtml(a.nome_original) + '</a></td>' +
            '<td><small class="text-muted">' + escapeHtml(a.tipo_mime) + '</small></td>' +
            '<td>' + kb + '</td>' +
            '<td>' + escapeHtml(a.usuario_nome || '—') + '</td>' +
            '<td>' + fmtData(a.criado_em) + '</td>' +
            '<td class="text-center">' +
                '<button class="btn btn-xs btn-outline-danger" onclick="deletarAnexo(' + a.id + ')" title="Remover"><i class="fas fa-trash"></i></button>' +
            '</td>' +
            '</tr>';
    });
    $('#corpoAnexos').html(html);
}

function uploadAnexo(idCliente, file) {
    $('#uploadStatus').html('<span class="text-muted"><i class="fas fa-spinner fa-spin mr-1"></i>Enviando...</span>');
    var form = new FormData();
    form.append('acao', 'upload_anexo');
    form.append('controller', 'view/clientes/controller.php');
    form.append('id_cliente', idCliente);
    form.append('arquivo', file);

    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: form, processData: false, contentType: false
    }).done(function(res) {
        $('#uploadStatus').html('<span class="text-success"><i class="fas fa-check mr-1"></i>' + res.mensagem + '</span>');
        carregarAnexos(idCliente);
        setTimeout(function() { $('#uploadStatus').html(''); }, 3000);
    }).fail(function(xhr) {
        var msg = 'Erro ao enviar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        $('#uploadStatus').html('<span class="text-danger">' + escapeHtml(msg) + '</span>');
    });
}

function deletarAnexo(idAnexo) {
    if (!confirm('Remover este anexo?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'deletar_anexo', controller: 'view/clientes/controller.php', id: idAnexo }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarAnexos(_histClienteId);
    }).fail(function(xhr) {
        var msg = 'Erro ao remover';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

// ----------------------------------------------------------------
// Utilitário
// ----------------------------------------------------------------

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}
