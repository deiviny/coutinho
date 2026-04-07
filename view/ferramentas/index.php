<?php
$pageTitle = 'Ferramentas';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-tools mr-2"></i>Ferramentas</h4>
    <button class="btn btn-primary btn-sm" id="btnNovaFerramenta">
        <i class="fas fa-plus mr-1"></i> Nova Ferramenta
    </button>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form id="formFiltros" class="form-inline flex-wrap" style="gap:8px;">
            <input type="text" class="form-control form-control-sm" id="filtroNome" placeholder="Buscar ferramenta..." style="min-width:200px;">
            <select class="form-control form-control-sm" id="filtroStatus">
                <option value="">Todos os status</option>
                <option value="disponivel">Disponível</option>
                <option value="em_uso">Em uso</option>
                <option value="manutencao">Manutenção</option>
                <option value="baixada">Baixada</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i> Filtrar</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpar"><i class="fas fa-times mr-1"></i> Limpar</button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <table id="tabelaFerramentas" class="table table-hover table-sm mb-0" style="width:100%">
            <thead class="thead-light">
                <tr>
                    <th>#</th>
                    <th>Nome</th>
                    <th>Patrimônio</th>
                    <th>Categoria</th>
                    <th>Marca/Modelo</th>
                    <th>Estado</th>
                    <th>Status</th>
                    <th>Com</th>
                    <th>Previsão Dev.</th>
                    <th class="no-export text-center">Ações</th>
                </tr>
            </thead>
            <tbody id="corpoFerramentas"></tbody>
        </table>
    </div>
</div>

<!-- Modal Cadastro -->
<div class="modal fade" id="modalFerramenta" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModal">Nova Ferramenta</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="formFerramenta">
                    <input type="hidden" id="ferramentaId">
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label>Nome <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="ferramentaNome" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Patrimônio</label>
                            <input type="text" class="form-control" id="ferramentaPatrimonio">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Categoria</label>
                            <input type="text" class="form-control" id="ferramentaCategoria" placeholder="Ex: Elétrica">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Marca</label>
                            <input type="text" class="form-control" id="ferramentaMarca">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Modelo</label>
                            <input type="text" class="form-control" id="ferramentaModelo">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Estado</label>
                        <select class="form-control" id="ferramentaEstado">
                            <option value="otimo">Ótimo</option>
                            <option value="bom" selected>Bom</option>
                            <option value="regular">Regular</option>
                            <option value="ruim">Ruim</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnSalvar"><i class="fas fa-save mr-1"></i> Salvar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Retirada -->
<div class="modal fade" id="modalRetirada" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">Retirada de Ferramenta</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p id="nomeFerramentaRetirada" class="font-weight-bold mb-3"></p>
                <input type="hidden" id="retiradaId">
                <div class="form-group">
                    <label>Quem está pegando <span class="text-danger">*</span></label>
                    <select class="form-control" id="retiradaUsuario"></select>
                </div>
                <div class="form-group">
                    <label>Previsão de Devolução</label>
                    <input type="date" class="form-control" id="retiradaPrevisao">
                </div>
                <div class="form-group">
                    <label>Observação</label>
                    <input type="text" class="form-control" id="retiradaObservacao" placeholder="Finalidade, local de uso...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-warning" id="btnConfirmarRetirada"><i class="fas fa-hand-holding mr-1"></i> Confirmar Retirada</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Devolução -->
<div class="modal fade" id="modalDevolucao" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Devolução de Ferramenta</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <p id="nomeFerramentaDevolucao" class="font-weight-bold mb-3"></p>
                <input type="hidden" id="devolucaoId">
                <div class="form-group">
                    <label>Quem está devolvendo <span class="text-danger">*</span></label>
                    <select class="form-control" id="devolucaoUsuario"></select>
                </div>
                <div class="form-group">
                    <label>Registro de Dano (deixe em branco se não houver)</label>
                    <textarea class="form-control" id="devolucaoDano" rows="2" placeholder="Descreva danos encontrados..."></textarea>
                </div>
                <div class="form-group">
                    <label>Observação</label>
                    <input type="text" class="form-control" id="devolucaoObservacao" placeholder="Condição na entrega...">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" id="btnConfirmarDevolucao"><i class="fas fa-undo mr-1"></i> Confirmar Devolução</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Histórico -->
<div class="modal fade" id="modalHistorico" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-history mr-2"></i>Histórico: <span id="nomeFerramentaHistorico"></span></h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body p-0">
                <table class="table table-sm table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th>Data</th>
                            <th>Tipo</th>
                            <th>Colaborador</th>
                            <th>Registrado por</th>
                            <th>Previsão Dev.</th>
                            <th>Dano / Observação</th>
                        </tr>
                    </thead>
                    <tbody id="corpoHistorico"></tbody>
                </table>
                <p id="semHistorico" class="text-center text-muted py-3 d-none">Nenhuma movimentação registrada.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script>
var USUARIO_LOGADO_ID = <?= (int) ($_SESSION['sess_usuario']['id'] ?? 0) ?>;
</script>
<script src="view/ferramentas/javascript.js"></script>
