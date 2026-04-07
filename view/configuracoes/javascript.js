$(function() {
    carregarEmpresa();
    carregarContas();
    carregarTokens();
    bindEventos();
});

// ================================================================
// EMPRESA
// ================================================================

function carregarEmpresa() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get_empresa', controller: 'view/configuracoes/controller.php' }
    }).done(function(res) {
        var e = res.empresa;
        $('#empNome').val(e.nome);
        $('#empCnpj').val(e.cnpj);
        $('#empTelefone').val(e.telefone);
        $('#empCelular').val(e.celular);
        $('#empEmail').val(e.email);
        $('#empSite').val(e.site);
        $('#empLogradouro').val(e.logradouro);
        $('#empNumero').val(e.numero);
        $('#empComplemento').val(e.complemento);
        $('#empBairro').val(e.bairro);
        $('#empCidade').val(e.cidade);
        $('#empEstado').val(e.estado);
        $('#empCep').val(e.cep);

        if (e.logo) {
            $('#previewLogo').attr('src', e.logo).show();
            $('#semLogo').hide();
        } else {
            $('#previewLogo').hide();
            $('#semLogo').show();
        }
    }).fail(function() { alertTop('danger', 'Erro ao carregar dados da empresa'); });
}

function bindEventos() {
    if (IS_ADMIN) {
        $('#btnSalvarEmpresa').on('click', salvarEmpresa);

        // Upload de logo ao selecionar arquivo
        $('#inputLogo').on('change', function() {
            if (!this.files[0]) return;
            var fd = new FormData();
            fd.append('acao', 'upload_logo');
            fd.append('controller', 'view/configuracoes/controller.php');
            fd.append('logo', this.files[0]);

            $.ajax({
                url: 'router.php', type: 'POST', dataType: 'json',
                data: fd, processData: false, contentType: false
            }).done(function(res) {
                alertTop('success', res.mensagem);
                $('#previewLogo').attr('src', res.caminho + '?t=' + Date.now()).show();
                $('#semLogo').hide();
            }).fail(function(xhr) {
                var msg = 'Erro ao enviar logo';
                try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
                alertTop('danger', msg);
            });
        });

        $('#btnRemoverLogo').on('click', function() {
            if (!confirm('Remover a logo da empresa?')) return;
            $.ajax({
                url: 'router.php', type: 'POST', dataType: 'json',
                data: { acao: 'remover_logo', controller: 'view/configuracoes/controller.php' }
            }).done(function(res) {
                alertTop('success', res.mensagem);
                $('#previewLogo').hide().attr('src', '');
                $('#semLogo').show();
            }).fail(function() { alertTop('danger', 'Erro ao remover logo'); });
        });

        // Contas
        $('#btnNovaConta').on('click', abrirModalNovaConta);
        $('#btnSalvarConta').on('click', salvarConta);

        // Tokens
        $('#btnNovoToken').on('click', abrirModalNovoToken);
        $('#btnSalvarToken').on('click', salvarToken);

        // Mostrar/ocultar token
        $('#btnMostrarToken').on('click', function() {
            var input = $('#tokenValor');
            var icone = $(this).find('i');
            if (input.attr('type') === 'password') {
                input.attr('type', 'text');
                icone.removeClass('fa-eye').addClass('fa-eye-slash');
            } else {
                input.attr('type', 'password');
                icone.removeClass('fa-eye-slash').addClass('fa-eye');
            }
        });
    }
}

function salvarEmpresa() {
    if (!$('#empNome').val().trim()) { alertTop('warning', 'Informe o nome da empresa'); return; }

    var dados = {
        acao: 'update_empresa', controller: 'view/configuracoes/controller.php',
        nome: $('#empNome').val(), cnpj: $('#empCnpj').val(),
        telefone: $('#empTelefone').val(), celular: $('#empCelular').val(),
        email: $('#empEmail').val(), site: $('#empSite').val(),
        logradouro: $('#empLogradouro').val(), numero: $('#empNumero').val(),
        complemento: $('#empComplemento').val(), bairro: $('#empBairro').val(),
        cidade: $('#empCidade').val(), estado: $('#empEstado').val(), cep: $('#empCep').val()
    };

    var btn = $('#btnSalvarEmpresa').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Salvando...');
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        alertTop('success', res.mensagem);
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() {
        btn.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Salvar dados da empresa');
    });
}

// ================================================================
// CONTAS BANCÁRIAS
// ================================================================

function carregarContas() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'listing_contas', controller: 'view/configuracoes/controller.php' }
    }).done(function(res) {
        if (!res.lista.length) {
            $('#listaContas').html('<p class="text-muted">Nenhuma conta bancária cadastrada.</p>');
            return;
        }

        var html = '<div class="row">';
        $.each(res.lista, function(i, c) {
            var badgePrincipal = c.principal === 's' ? '<span class="badge badge-success ml-1">Principal</span>' : '';
            var pix = c.pix_chave
                ? '<div class="small mt-1"><i class="fas fa-qrcode text-success mr-1"></i><strong>PIX:</strong> ' + escapeHtml(c.pix_chave) + ' <span class="text-muted">(' + (c.pix_tipo || '') + ')</span></div>'
                : '';
            var botoes = IS_ADMIN
                ? '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarConta(' + c.id + ')"><i class="fas fa-edit"></i></button>' +
                  '<button class="btn btn-xs btn-outline-danger" onclick="excluirConta(' + c.id + ')"><i class="fas fa-trash"></i></button>'
                : '';

            html +=
                '<div class="col-md-6 mb-3">' +
                    '<div class="card h-100 shadow-sm">' +
                        '<div class="card-body">' +
                            '<div class="d-flex justify-content-between align-items-start">' +
                                '<h6 class="mb-0">' + escapeHtml(c.banco) + badgePrincipal + '</h6>' +
                                '<div>' + botoes + '</div>' +
                            '</div>' +
                            '<div class="text-muted small mt-2">' +
                                (c.agencia ? 'Ag: <strong>' + c.agencia + '</strong> &nbsp; ' : '') +
                                (c.conta   ? 'Cc: <strong>' + c.conta + '</strong> &nbsp; '   : '') +
                                '<span class="badge badge-light border">' + c.tipo + '</span>' +
                            '</div>' +
                            (c.titular ? '<div class="small mt-1"><i class="fas fa-user mr-1 text-muted"></i>' + escapeHtml(c.titular) + (c.cpf_cnpj ? ' &nbsp; ' + c.cpf_cnpj : '') + '</div>' : '') +
                            pix +
                        '</div>' +
                    '</div>' +
                '</div>';
        });
        html += '</div>';
        $('#listaContas').html(html);
    });
}

function abrirModalNovaConta() {
    $('#tituloConta').text('Nova Conta Bancária');
    $('#contaId').val('');
    $('#contaBanco, #contaAgencia, #contaConta, #contaTitular, #contaCpfCnpj, #contaPixChave').val('');
    $('#contaTipo').val('corrente');
    $('#contaPixTipo').val('');
    $('#contaPrincipal').prop('checked', false);
    $('#modalConta').modal('show');
}

function editarConta(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get_conta', controller: 'view/configuracoes/controller.php', id: id }
    }).done(function(res) {
        var c = res.conta;
        $('#tituloConta').text('Editar Conta Bancária');
        $('#contaId').val(c.id);
        $('#contaBanco').val(c.banco);
        $('#contaAgencia').val(c.agencia);
        $('#contaConta').val(c.conta);
        $('#contaTipo').val(c.tipo);
        $('#contaTitular').val(c.titular);
        $('#contaCpfCnpj').val(c.cpf_cnpj);
        $('#contaPixTipo').val(c.pix_tipo);
        $('#contaPixChave').val(c.pix_chave);
        $('#contaPrincipal').prop('checked', c.principal === 's');
        $('#modalConta').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar conta'); });
}

function salvarConta() {
    if (!$('#contaBanco').val().trim()) { alertTop('warning', 'Informe o banco'); return; }

    var dados = {
        acao: $('#contaId').val() ? 'update_conta' : 'insert_conta',
        controller: 'view/configuracoes/controller.php',
        id: $('#contaId').val(),
        banco:     $('#contaBanco').val(),
        agencia:   $('#contaAgencia').val(),
        conta:     $('#contaConta').val(),
        tipo:      $('#contaTipo').val(),
        titular:   $('#contaTitular').val(),
        cpf_cnpj:  $('#contaCpfCnpj').val(),
        pix_tipo:  $('#contaPixTipo').val(),
        pix_chave: $('#contaPixChave').val(),
        principal: $('#contaPrincipal').is(':checked') ? 's' : 'n'
    };

    var btn = $('#btnSalvarConta').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalConta').modal('hide');
        alertTop('success', res.mensagem);
        carregarContas();
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function excluirConta(id) {
    if (!confirm('Remover esta conta bancária?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'delete_conta', controller: 'view/configuracoes/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarContas();
    }).fail(function() { alertTop('danger', 'Erro ao remover conta'); });
}

// ================================================================
// TOKENS DE API
// ================================================================

var SERVICO_DOCS = {
    asaas:     'Acesse app.asaas.com → Minha Conta → Integrações → API',
    zapsign:   'Acesse app.zapsign.com.br → Configurações → API Token',
    whatsapp:  'Informe o token da sessão WhatsApp Business',
    sms:       'Informe o token do provedor de SMS',
    correios:  'Informe o token dos Correios (SIGEP Web)',
    outro:     'Cole o token/chave de acesso fornecido pelo serviço'
};

function carregarTokens() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'listing_tokens', controller: 'view/configuracoes/controller.php' }
    }).done(function(res) {
        if (!res.lista.length) {
            $('#listaTokens').html('<p class="text-muted">Nenhum token cadastrado.</p>');
            return;
        }

        var icones = { asaas:'credit-card', zapsign:'file-signature', whatsapp:'whatsapp fab', sms:'sms', correios:'truck', outro:'key' };
        var html = '<div class="table-responsive"><table class="table table-sm table-hover"><thead class="thead-light"><tr><th>Serviço</th><th>Nome</th><th>Token</th><th>Ambiente</th><th>Status</th><th>Cadastrado em</th>';
        if (IS_ADMIN) html += '<th class="text-center">Ações</th>';
        html += '</tr></thead><tbody>';

        $.each(res.lista, function(i, t) {
            var icone  = icones[t.servico] || 'key';
            var badgeAmb   = t.ambiente === 'producao' ? 'badge-success' : 'badge-warning';
            var badgeAtivo = t.ativo === 's' ? '<span class="badge badge-success">Ativo</span>' : '<span class="badge badge-secondary">Inativo</span>';
            var botoes = IS_ADMIN
                ? '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarToken(' + t.id + ')"><i class="fas fa-edit"></i></button>' +
                  '<button class="btn btn-xs btn-outline-danger" onclick="excluirToken(' + t.id + ')"><i class="fas fa-trash"></i></button>'
                : '';

            html += '<tr>' +
                '<td><i class="fas fa-' + icone + ' mr-1 text-muted"></i>' + t.servico + '</td>' +
                '<td>' + escapeHtml(t.nome) + '</td>' +
                '<td><code class="small">' + escapeHtml(t.token_mascarado) + '</code></td>' +
                '<td><span class="badge ' + badgeAmb + '">' + t.ambiente + '</span></td>' +
                '<td>' + badgeAtivo + '</td>' +
                '<td class="small text-muted">' + t.criado_em + '</td>' +
                (IS_ADMIN ? '<td class="text-center">' + botoes + '</td>' : '') +
                '</tr>';
        });
        html += '</tbody></table></div>';
        $('#listaTokens').html(html);
    });
}

function abrirModalNovoToken() {
    $('#tituloToken').text('Novo Token de API');
    $('#tokenId').val('');
    $('#tokenServico, #tokenNome, #tokenAmbiente').val('');
    $('#tokenServico').val('asaas');
    $('#tokenAmbiente').val('producao');
    $('#tokenAtivo').val('s');
    $('#tokenValor').val('').attr('type', 'password');
    $('#labelTokenObrig').show();
    $('#dicaToken').text(SERVICO_DOCS['asaas'] || '');
    $('#modalToken').modal('show');

    $('#tokenServico').off('change.dica').on('change.dica', function() {
        $('#dicaToken').text(SERVICO_DOCS[$(this).val()] || '');
    });
}

function editarToken(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get_token', controller: 'view/configuracoes/controller.php', id: id }
    }).done(function(res) {
        var t = res.token;
        $('#tituloToken').text('Editar Token — ' + t.nome);
        $('#tokenId').val(t.id);
        $('#tokenServico').val(t.servico);
        $('#tokenNome').val(t.nome);
        $('#tokenAmbiente').val(t.ambiente);
        $('#tokenAtivo').val(t.ativo);
        $('#tokenValor').val('').attr('placeholder', 'Deixe em branco para manter o token atual').attr('type', 'password');
        $('#labelTokenObrig').hide();
        $('#dicaToken').text('Deixe o campo vazio para não alterar o token atual.');

        $('#tokenServico').off('change.dica').on('change.dica', function() {
            $('#dicaToken').text(SERVICO_DOCS[$(this).val()] || '');
        });

        $('#modalToken').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar token'); });
}

function salvarToken() {
    if (!$('#tokenNome').val().trim()) { alertTop('warning', 'Informe um nome para o token'); return; }
    if (!$('#tokenId').val() && !$('#tokenValor').val().trim()) {
        alertTop('warning', 'Informe o token');
        return;
    }

    var dados = {
        acao: $('#tokenId').val() ? 'update_token' : 'insert_token',
        controller: 'view/configuracoes/controller.php',
        id:       $('#tokenId').val(),
        servico:  $('#tokenServico').val(),
        nome:     $('#tokenNome').val(),
        token:    $('#tokenValor').val(),
        ambiente: $('#tokenAmbiente').val(),
        ativo:    $('#tokenAtivo').val()
    };

    var btn = $('#btnSalvarToken').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalToken').modal('hide');
        alertTop('success', res.mensagem);
        carregarTokens();
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function excluirToken(id) {
    if (!confirm('Remover este token? A integração deixará de funcionar.')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'delete_token', controller: 'view/configuracoes/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarTokens();
    }).fail(function() { alertTop('danger', 'Erro ao remover token'); });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
