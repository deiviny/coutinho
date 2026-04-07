var tabela;

$(function() {
    tabela = $('#tabelaUsuarios').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json' },
        order: [[1, 'asc']],
        pageLength: 25,
        dom: 'Blfrtip',
        buttons: [
            { extend: 'excelHtml5', text: '<i class="fas fa-file-excel"></i> Excel', className: 'btn btn-success btn-sm', exportOptions: { columns: ':not(.no-export)' } }
        ]
    });

    carregarUsuarios();

    $('#formFiltros').on('submit', function(e) { e.preventDefault(); carregarUsuarios(); });
    $('#btnLimpar').on('click', function() { $('#filtroNome').val(''); $('#filtroPerfil').val(''); carregarUsuarios(); });
    $('#btnNovoUsuario').on('click', abrirModalNovo);
    $('#btnSalvar').on('click', salvarUsuario);

    if (!pode('usuarios.crud')) $('#btnNovoUsuario').hide();
});

function carregarUsuarios() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'listing', controller: 'view/usuarios/controller.php', filtro_nome: $('#filtroNome').val(), filtro_perfil: $('#filtroPerfil').val() }
    }).done(function(res) {
        tabela.clear();
        $.each(res.lista, function(i, u) {
            var badgePerfil = {
                administrador: 'danger', vendedor: 'primary', projetista: 'info',
                estoque: 'warning', montador: 'secondary', financeiro: 'success'
            }[u.perfil] || 'secondary';

            var badgeStatus = u.status === 'ativo'
                ? '<span class="badge badge-success">Ativo</span>'
                : '<span class="badge badge-secondary">Inativo</span>';

            var acoes = '';
            if (pode('usuarios.crud')) {
                acoes =
                    '<button class="btn btn-xs btn-outline-primary mr-1" onclick="editarUsuario(' + u.id + ')"><i class="fas fa-edit"></i></button>' +
                    '<button class="btn btn-xs btn-outline-danger" onclick="excluirUsuario(' + u.id + ',\'' + escapeHtml(u.nome) + '\')"><i class="fas fa-trash"></i></button>';
            }

            tabela.row.add([
                u.id,
                escapeHtml(u.nome),
                u.email,
                u.cargo || '—',
                '<span class="badge badge-' + badgePerfil + '">' + u.perfil + '</span>',
                badgeStatus,
                acoes
            ]);
        });
        tabela.draw();
    }).fail(function() { alertTop('danger', 'Erro ao carregar usuários'); });
}

function abrirModalNovo() {
    $('#tituloModal').text('Novo Usuário');
    $('#formUsuario')[0].reset();
    $('#usuarioId').val('');
    $('#labelSenha').html('Senha <span class="text-danger">*</span>');
    $('#dicaSenha').text('');
    $('#modalUsuario').modal('show');
}

function editarUsuario(id) {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get', controller: 'view/usuarios/controller.php', id: id }
    }).done(function(res) {
        var u = res.usuario;
        $('#tituloModal').text('Editar Usuário');
        $('#usuarioId').val(u.id);
        $('#usuarioNome').val(u.nome);
        $('#usuarioCpf').val(u.cpf);
        $('#usuarioEmail').val(u.email);
        $('#usuarioTelefone').val(u.telefone);
        $('#usuarioCargo').val(u.cargo);
        $('#usuarioPerfil').val(u.perfil);
        $('#usuarioStatus').val(u.status);
        $('#usuarioSenha').val('');
        $('#labelSenha').text('Nova Senha');
        $('#dicaSenha').text('Deixe em branco para manter a senha atual');
        $('#modalUsuario').modal('show');
    }).fail(function() { alertTop('danger', 'Erro ao carregar usuário'); });
}

function salvarUsuario() {
    var nome  = $('#usuarioNome').val().trim();
    var email = $('#usuarioEmail').val().trim();
    var id    = $('#usuarioId').val();

    if (!nome || !email) {
        alertTop('warning', 'Nome e e-mail são obrigatórios');
        return;
    }
    if (!id && !$('#usuarioSenha').val()) {
        alertTop('warning', 'Informe a senha para novo usuário');
        return;
    }

    var dados = {
        acao: id ? 'update' : 'insert',
        controller: 'view/usuarios/controller.php',
        id: id, nome: nome, cpf: $('#usuarioCpf').val(),
        email: email, senha: $('#usuarioSenha').val(),
        telefone: $('#usuarioTelefone').val(),
        cargo: $('#usuarioCargo').val(),
        perfil: $('#usuarioPerfil').val(),
        status: $('#usuarioStatus').val()
    };

    var btn = $('#btnSalvar').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json', data: JSON.stringify(dados)
    }).done(function(res) {
        $('#modalUsuario').modal('hide');
        alertTop('success', res.mensagem);
        carregarUsuarios();
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function excluirUsuario(id, nome) {
    if (!confirm('Deseja excluir o usuário "' + nome + '"?')) return;
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'delete', controller: 'view/usuarios/controller.php', id: id }
    }).done(function(res) {
        alertTop('success', res.mensagem);
        carregarUsuarios();
    }).fail(function(xhr) {
        var msg = 'Erro ao excluir';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
