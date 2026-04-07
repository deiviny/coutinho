var tabela;

$(function() {
    inicializarTabela();
    carregarClientes();
    bindEventos();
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
                '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarCliente(' + c.id + ')" title="Editar">' +
                    '<i class="fas fa-edit"></i>' +
                '</button>' +
                '<button class="btn btn-xs btn-outline-danger" onclick="excluirCliente(' + c.id + ',\'' + escapeHtml(c.nome) + '\')" title="Excluir">' +
                    '<i class="fas fa-trash"></i>' +
                '</button>';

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
