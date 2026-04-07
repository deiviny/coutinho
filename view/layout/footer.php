    </div><!-- /#content -->
</div><!-- /#wrapper -->

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<!-- Bootstrap 4.6 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- DataTables -->
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap4.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<!-- Permissões do usuário logado -->
<?php
use Model\Permissoes;
$_permObj  = new Permissoes($_SESSION['sess_usuario']);
$_perfil   = $_SESSION['sess_usuario']['perfil'] ?? '';
$_permitidas = $_permObj->getPermitidas($_perfil);
?>
<script>
var PERFIL_LOGADO = <?= json_encode($_perfil) ?>;
var PODE = <?= json_encode(array_fill_keys($_permitidas, true)) ?>;
function pode(chave) { return PERFIL_LOGADO === 'administrador' || PODE[chave] === true; }
</script>
<!-- jQuery Mask Plugin -->
<script src="https://cdn.jsdelivr.net/npm/jquery-mask-plugin@1.14.16/dist/jquery.mask.min.js"></script>

<script>
// Aplica máscara monetária BRL em todos os .input-money presentes e futuros
$(document).on('focus', '.input-money', function() {
    $(this).mask('#.##0,00', { reverse: true });
});

/**
 * Converte valor mascarado "1.234,56" para float 1234.56
 */
function parseMoeda(val) {
    if (!val) return 0;
    return parseFloat(String(val).replace(/\./g, '').replace(',', '.')) || 0;
}

/**
 * Formata float para string mascarada "1.234,56"
 */
function fmtMoedaInput(val) {
    val = parseFloat(val) || 0;
    return val.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
</script>
<script>
// Toggle sidebar
$('#btnToggleSidebar').on('click', function() {
    $('#sidebar').toggleClass('collapsed');
});

// Sair
$('#btnSair').on('click', function(e) {
    e.preventDefault();
    $.ajax({
        url: 'router.php',
        type: 'POST',
        dataType: 'json',
        data: {
            acao: 'sair',
            controller: 'view/login/controller.php'
        }
    }).always(function(res) {
        var redirect = (res && res.redirect) ? res.redirect : 'view/login/index.php';
        window.location.href = redirect;
    });
});

/**
 * Exibe alerta flutuante no canto superior direito.
 * @param {string} tipo  'success' | 'danger' | 'warning' | 'info'
 * @param {string} msg   Mensagem a exibir
 */
/**
 * Formata data do banco (YYYY-MM-DD ou YYYY-MM-DD HH:MM:SS) para DD/MM/YYYY.
 */
function fmtData(val) {
    if (!val || val === '—') return val || '—';
    var p = String(val).substring(0, 10).split('-');
    if (p.length !== 3) return val;
    return p[2] + '/' + p[1] + '/' + p[0];
}

function alertTop(tipo, msg) {
    var icone = {
        success: 'check-circle',
        danger:  'exclamation-circle',
        warning: 'exclamation-triangle',
        info:    'info-circle'
    }[tipo] || 'info-circle';

    var html =
        '<div class="alert alert-' + tipo + ' alert-dismissible fade show shadow-sm" role="alert">' +
        '<i class="fas fa-' + icone + ' mr-1"></i>' + msg +
        '<button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>' +
        '</div>';

    $('#alertTop').append(html);

    // Remove automaticamente após 5s
    setTimeout(function() {
        $('#alertTop .alert:first').alert('close');
    }, 5000);
}
</script>
</body>
</html>
