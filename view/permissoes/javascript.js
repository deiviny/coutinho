var _matriz = {}, _chaves = {}, _perfis = [];

var labelPerfil = {
    vendedor:   'Vendedor',
    projetista: 'Projetista',
    estoque:    'Estoque',
    montador:   'Montador',
    financeiro: 'Financeiro'
};

$(function() {
    carregarMatriz();
    $('#btnSalvarPerms').on('click', salvarPermissoes);
});

function carregarMatriz() {
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        data: { acao: 'get_matriz', controller: 'view/permissoes/controller.php' }
    }).done(function(res) {
        _matriz = res.matriz;
        _chaves = res.chaves;
        _perfis = res.perfis;
        renderMatriz();
    }).fail(function() {
        alertTop('danger', 'Erro ao carregar permissões');
    });
}

function renderMatriz() {
    // Cabeçalho
    var thead = '<thead class="thead-dark"><tr><th style="min-width:280px;">Ação</th>';
    $.each(_perfis, function(i, p) {
        thead += '<th class="text-center" style="min-width:110px;">' + (labelPerfil[p] || p) + '</th>';
    });
    thead += '</tr></thead>';

    // Corpo
    var tbody = '<tbody>';
    $.each(_chaves, function(grupo, acoes) {
        // Linha de grupo
        tbody += '<tr class="table-secondary">' +
            '<td colspan="' + (_perfis.length + 1) + '" class="font-weight-bold py-1 px-3">' +
            '<i class="fas fa-layer-group mr-1 text-muted"></i>' + escapeHtml(grupo) +
            '</td></tr>';

        $.each(acoes, function(chave, label) {
            tbody += '<tr><td class="py-1 pl-4">' + escapeHtml(label) + '</td>';
            $.each(_perfis, function(i, perfil) {
                var checked = (_matriz[perfil] && _matriz[perfil][chave]) ? 'checked' : '';
                tbody += '<td class="text-center py-1">' +
                    '<div class="custom-control custom-switch d-inline-block">' +
                    '<input type="checkbox" class="custom-control-input perm-check"' +
                        ' id="p_' + perfil + '_' + chave.replace(/\./g,'_') + '"' +
                        ' data-perfil="' + perfil + '"' +
                        ' data-chave="' + chave + '"' +
                        (checked ? ' checked' : '') + '>' +
                    '<label class="custom-control-label" for="p_' + perfil + '_' + chave.replace(/\./g,'_') + '"></label>' +
                    '</div>' +
                    '</td>';
            });
            tbody += '</tr>';
        });
    });
    tbody += '</tbody>';

    // Rodapé com "marcar todos" por perfil
    var tfoot = '<tfoot class="thead-light"><tr><td class="py-1 pl-3 text-muted small">Marcar / desmarcar todos:</td>';
    $.each(_perfis, function(i, perfil) {
        tfoot += '<td class="text-center py-1">' +
            '<button type="button" class="btn btn-xs btn-outline-secondary btn-toggle-perfil" data-perfil="' + perfil + '">' +
            '<i class="fas fa-check-double"></i></button>' +
            '</td>';
    });
    tfoot += '</tr></tfoot>';

    var html = '<div class="table-responsive">' +
        '<table class="table table-bordered table-sm table-hover mb-0" id="tabelaPerms">' +
        thead + tbody + tfoot + '</table></div>';

    $('#containerMatriz').html(html);

    // Toggle coluna inteira por perfil
    $(document).on('click', '.btn-toggle-perfil', function() {
        var perfil = $(this).data('perfil');
        var checks = $('.perm-check[data-perfil="' + perfil + '"]');
        var allChecked = checks.filter(':checked').length === checks.length;
        checks.prop('checked', !allChecked);
    });
}

function salvarPermissoes() {
    var permissoes = [];
    $('.perm-check').each(function() {
        permissoes.push({
            perfil:    $(this).data('perfil'),
            chave:     $(this).data('chave'),
            permitido: $(this).is(':checked') ? 1 : 0
        });
    });

    var btn = $('#btnSalvarPerms').prop('disabled', true);
    $.ajax({
        url: 'router.php', type: 'POST', dataType: 'json',
        contentType: 'application/json',
        data: JSON.stringify({
            acao: 'salvar',
            controller: 'view/permissoes/controller.php',
            permissoes: permissoes
        })
    }).done(function(res) {
        alertTop('success', res.mensagem);
    }).fail(function(xhr) {
        var msg = 'Erro ao salvar';
        try { msg = JSON.parse(xhr.responseText).error || msg; } catch(e) {}
        alertTop('danger', msg);
    }).always(function() { btn.prop('disabled', false); });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
