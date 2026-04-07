<?php
$pageTitle = 'Pedidos';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-clipboard-list mr-2"></i>Pedidos</h4>
</div>

<!-- Cards por etapa -->
<div class="row mb-3" id="cardsEtapas"></div>

<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form id="formFiltros" class="form-inline flex-wrap" style="gap:8px;">
            <input type="text" class="form-control form-control-sm" id="filtroCliente" placeholder="Cliente..." style="min-width:180px;">
            <select class="form-control form-control-sm" id="filtroStatus">
                <option value="">Todos os status</option>
                <option value="aguardando_aprovacao">Aguardando aprovação</option>
                <option value="projeto">Projeto</option>
                <option value="producao">Produção</option>
                <option value="separacao">Separação</option>
                <option value="instalacao">Instalação</option>
                <option value="finalizado">Finalizado</option>
                <option value="cancelado">Cancelado</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i> Filtrar</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpar"><i class="fas fa-times mr-1"></i> Limpar</button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <table id="tabelaPedidos" class="table table-hover table-sm mb-0" style="width:100%">
            <thead class="thead-light">
                <tr>
                    <th>Número</th>
                    <th>Cliente</th>
                    <th>Status</th>
                    <th>Responsável</th>
                    <th>Valor Total</th>
                    <th>Previsão</th>
                    <th>Data</th>
                    <th class="no-export text-center">Ações</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- Modal Detalhe / Edição -->
<div class="modal fade" id="modalPedido" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloPedido">Pedido</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="corpoPedido"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
                <button type="button" class="btn btn-danger mr-auto" id="btnCancelarPedido">
                    <i class="fas fa-ban mr-1"></i> Cancelar Pedido
                </button>
                <button type="button" class="btn btn-success" id="btnAvancarPedido">
                    <i class="fas fa-arrow-right mr-1"></i> Avançar Etapa
                </button>
                <button type="button" class="btn btn-primary" id="btnSalvarPedido">
                    <i class="fas fa-save mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.etapa-card { border-left: 4px solid; cursor: pointer; transition: transform .1s; }
.etapa-card:hover { transform: translateY(-2px); }
</style>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script src="view/pedidos/javascript.js"></script>
