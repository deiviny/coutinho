<?php
$pageTitle = 'Usuários';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-user-cog mr-2"></i>Usuários</h4>
    <button class="btn btn-primary btn-sm" id="btnNovoUsuario">
        <i class="fas fa-plus mr-1"></i> Novo Usuário
    </button>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form id="formFiltros" class="form-inline flex-wrap" style="gap:8px;">
            <input type="text" class="form-control form-control-sm" id="filtroNome" placeholder="Buscar por nome..." style="min-width:200px;">
            <select class="form-control form-control-sm" id="filtroPerfil">
                <option value="">Todos os perfis</option>
                <option value="administrador">Administrador</option>
                <option value="vendedor">Vendedor</option>
                <option value="projetista">Projetista</option>
                <option value="estoque">Estoque</option>
                <option value="montador">Montador</option>
                <option value="financeiro">Financeiro</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i> Filtrar</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpar"><i class="fas fa-times mr-1"></i> Limpar</button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <table id="tabelaUsuarios" class="table table-hover table-sm mb-0" style="width:100%">
            <thead class="thead-light">
                <tr>
                    <th>#</th>
                    <th>Nome</th>
                    <th>E-mail</th>
                    <th>Cargo</th>
                    <th>Perfil</th>
                    <th>Status</th>
                    <th class="no-export text-center">Ações</th>
                </tr>
            </thead>
            <tbody id="corpoUsuarios"></tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="modalUsuario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModal">Novo Usuário</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="formUsuario">
                    <input type="hidden" id="usuarioId">
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label>Nome <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="usuarioNome" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>CPF</label>
                            <input type="text" class="form-control" id="usuarioCpf" placeholder="000.000.000-00">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>E-mail <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="usuarioEmail" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Telefone</label>
                            <input type="text" class="form-control" id="usuarioTelefone">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Cargo</label>
                            <input type="text" class="form-control" id="usuarioCargo" placeholder="Ex: Vendedor Sênior">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Perfil <span class="text-danger">*</span></label>
                            <select class="form-control" id="usuarioPerfil">
                                <option value="administrador">Administrador</option>
                                <option value="vendedor" selected>Vendedor</option>
                                <option value="projetista">Projetista</option>
                                <option value="estoque">Estoque</option>
                                <option value="montador">Montador</option>
                                <option value="financeiro">Financeiro</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label id="labelSenha">Senha <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="usuarioSenha">
                            <small class="text-muted" id="dicaSenha"></small>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Status</label>
                            <select class="form-control" id="usuarioStatus">
                                <option value="ativo">Ativo</option>
                                <option value="inativo">Inativo</option>
                            </select>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnSalvar">
                    <i class="fas fa-save mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script src="view/usuarios/javascript.js"></script>
