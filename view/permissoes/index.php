<?php
$pageTitle = 'Permissões';
require_once __DIR__ . '/../layout/header.php';

if (($_SESSION['sess_usuario']['perfil'] ?? '') !== 'administrador') {
    echo '<div class="alert alert-danger"><i class="fas fa-lock mr-2"></i>Acesso restrito a administradores.</div>';
    require_once __DIR__ . '/../layout/footer.php';
    return;
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-shield-alt mr-2"></i>Permissões por Perfil</h4>
    <button class="btn btn-primary btn-sm" id="btnSalvarPerms">
        <i class="fas fa-save mr-1"></i> Salvar Permissões
    </button>
</div>

<div class="alert alert-info py-2 small">
    <i class="fas fa-info-circle mr-1"></i>
    O perfil <strong>Administrador</strong> sempre tem acesso total e não pode ser restringido.
    As alterações abaixo se aplicam aos demais perfis.
</div>

<div class="card shadow-sm">
    <div class="card-body p-0" id="containerMatriz">
        <div class="text-center py-5 text-muted">
            <i class="fas fa-spinner fa-spin fa-2x"></i><br>Carregando...
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script src="view/permissoes/javascript.js"></script>
