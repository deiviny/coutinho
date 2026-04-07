<?php
$pageTitle = 'Financeiro';
$tela = 'financeiro';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-dollar-sign mr-2"></i>Financeiro</h4>
    <button class="btn btn-primary btn-sm" id="btnNovoLancamento">
        <i class="fas fa-plus mr-1"></i> Novo Lançamento
    </button>
</div>

<!-- Cards de resumo -->
<div class="row mb-3" id="cardsResumo">
    <div class="col-md-2 mb-2">
        <div class="card border-left-danger shadow-sm h-100">
            <div class="card-body py-2 px-3">
                <div class="small text-muted">A Pagar</div>
                <div class="h6 mb-0 font-weight-bold text-danger" id="cardAPagar">—</div>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-2">
        <div class="card border-left-warning shadow-sm h-100">
            <div class="card-body py-2 px-3">
                <div class="small text-muted">Vencidos (Pagar)</div>
                <div class="h6 mb-0 font-weight-bold text-warning" id="cardVencidosPagar">—</div>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-2">
        <div class="card border-left-success shadow-sm h-100">
            <div class="card-body py-2 px-3">
                <div class="small text-muted">A Receber</div>
                <div class="h6 mb-0 font-weight-bold text-success" id="cardAReceber">—</div>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-2">
        <div class="card border-left-info shadow-sm h-100">
            <div class="card-body py-2 px-3">
                <div class="small text-muted">Recebido no Mês</div>
                <div class="h6 mb-0 font-weight-bold text-info" id="cardRecebidoMes">—</div>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-2">
        <div class="card border-left-secondary shadow-sm h-100">
            <div class="card-body py-2 px-3">
                <div class="small text-muted">Pago no Mês</div>
                <div class="h6 mb-0 font-weight-bold text-secondary" id="cardPagoMes">—</div>
            </div>
        </div>
    </div>
    <div class="col-md-2 mb-2">
        <div class="card shadow-sm h-100" id="cardSaldoWrap">
            <div class="card-body py-2 px-3">
                <div class="small text-muted">Saldo Projetado</div>
                <div class="h6 mb-0 font-weight-bold" id="cardSaldo">—</div>
            </div>
        </div>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-3" id="tabsFinanceiro">
    <li class="nav-item"><a class="nav-link active" href="#" data-ftab="pagar"><i class="fas fa-arrow-circle-up mr-1 text-danger"></i>A Pagar</a></li>
    <li class="nav-item"><a class="nav-link" href="#" data-ftab="receber"><i class="fas fa-arrow-circle-down mr-1 text-success"></i>A Receber</a></li>
    <li class="nav-item"><a class="nav-link" href="#" data-ftab="fluxo"><i class="fas fa-chart-bar mr-1 text-primary"></i>Fluxo de Caixa</a></li>
</ul>

<!-- Tab A Pagar -->
<div id="ftabPagar">
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <form id="formFiltrosPagar" class="form-inline flex-wrap" style="gap:8px;">
                <select class="form-control form-control-sm" id="filtroStatusPagar">
                    <option value="">Todos os status</option>
                    <option value="pendente" selected>Pendente</option>
                    <option value="pago">Pago</option>
                    <option value="cancelado">Cancelado</option>
                </select>
                <select class="form-control form-control-sm" id="filtroCategoriaPagar" style="min-width:160px;">
                    <option value="">Todas as categorias</option>
                </select>
                <input type="date" class="form-control form-control-sm" id="filtroDepagar" placeholder="De">
                <input type="date" class="form-control form-control-sm" id="filtroAtepagar" placeholder="Até">
                <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i>Filtrar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimparPagar"><i class="fas fa-times mr-1"></i>Limpar</button>
            </form>
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table id="tabelaPagar" class="table table-hover table-sm mb-0" style="width:100%">
                <thead class="thead-light">
                    <tr>
                        <th>Descrição</th>
                        <th>Categoria</th>
                        <th>Fornecedor</th>
                        <th>Valor</th>
                        <th>Vencimento</th>
                        <th>Pagamento</th>
                        <th>Status</th>
                        <th class="no-export text-center">Ações</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tab A Receber -->
<div id="ftabReceber" style="display:none;">
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <form id="formFiltrosReceber" class="form-inline flex-wrap" style="gap:8px;">
                <select class="form-control form-control-sm" id="filtroStatusReceber">
                    <option value="">Todos os status</option>
                    <option value="pendente" selected>Pendente</option>
                    <option value="pago">Recebido</option>
                    <option value="cancelado">Cancelado</option>
                </select>
                <select class="form-control form-control-sm" id="filtroCategoriaReceber" style="min-width:160px;">
                    <option value="">Todas as categorias</option>
                </select>
                <input type="date" class="form-control form-control-sm" id="filtroDereceber">
                <input type="date" class="form-control form-control-sm" id="filtroAtereceber">
                <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i>Filtrar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimparReceber"><i class="fas fa-times mr-1"></i>Limpar</button>
            </form>
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table id="tabelaReceber" class="table table-hover table-sm mb-0" style="width:100%">
                <thead class="thead-light">
                    <tr>
                        <th>Descrição</th>
                        <th>Categoria</th>
                        <th>Cliente</th>
                        <th>Pedido</th>
                        <th>Valor</th>
                        <th>Vencimento</th>
                        <th>Recebimento</th>
                        <th>Status</th>
                        <th class="no-export text-center">Ações</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tab Fluxo de Caixa -->
<div id="ftabFluxo" style="display:none;">
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2 d-flex align-items-center" style="gap:12px;">
            <label class="mb-0 font-weight-bold">Ano:</label>
            <select class="form-control form-control-sm" id="filtroAnoFluxo" style="width:100px;"></select>
            <button type="button" class="btn btn-secondary btn-sm" id="btnCarregarFluxo"><i class="fas fa-sync mr-1"></i>Atualizar</button>
        </div>
    </div>
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <canvas id="graficoFluxo" height="90"></canvas>
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Mês</th>
                        <th class="text-right text-success">Entradas</th>
                        <th class="text-right text-danger">Saídas</th>
                        <th class="text-right">Resultado</th>
                        <th class="text-right">Saldo Acumulado</th>
                    </tr>
                </thead>
                <tbody id="corpoFluxo"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- ===== MODAL: Novo / Editar Lançamento ===== -->
<div class="modal fade" id="modalLancamento" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloLancamento">Novo Lançamento</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="lancId">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Tipo <span class="text-danger">*</span></label>
                        <select class="form-control" id="lancTipo">
                            <option value="pagar">A Pagar</option>
                            <option value="receber">A Receber</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Categoria</label>
                        <div class="input-group input-group-sm">
                            <select class="form-control" id="lancCategoria"></select>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-outline-secondary" id="btnNovaCategoria" title="Nova categoria"><i class="fas fa-plus"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Descrição <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="lancDescricao">
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Valor <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <div class="input-group-prepend"><span class="input-group-text">R$</span></div>
                            <input type="text" class="form-control input-money" id="lancValor" value="0,00">
                        </div>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Vencimento <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="lancVencimento">
                    </div>
                    <div class="col-md-4 form-group" id="grpLancRef">
                        <label>Vinculo</label>
                        <select class="form-control" id="lancVinculo">
                            <option value="">Sem vínculo</option>
                            <option value="cliente">Cliente</option>
                            <option value="fornecedor">Fornecedor</option>
                            <option value="pedido">Pedido</option>
                        </select>
                    </div>
                </div>
                <div id="grpVinculoCliente" style="display:none;" class="form-group">
                    <label>Cliente</label>
                    <select class="form-control" id="lancCliente"><option value="">— Selecione —</option></select>
                </div>
                <div id="grpVinculoFornecedor" style="display:none;" class="form-group">
                    <label>Fornecedor</label>
                    <select class="form-control" id="lancFornecedor"><option value="">— Selecione —</option></select>
                </div>
                <div id="grpVinculoPedido" style="display:none;" class="form-group">
                    <label>Pedido</label>
                    <select class="form-control" id="lancPedido"><option value="">— Selecione —</option></select>
                </div>
                <div class="form-group">
                    <label>Observações</label>
                    <textarea class="form-control" id="lancObservacoes" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnSalvarLanc">
                    <i class="fas fa-save mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ===== MODAL: Baixar ===== -->
<div class="modal fade" id="modalBaixar" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloBaixar">Confirmar Baixa</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="baixarId">
                <p id="textoBaixar" class="mb-3"></p>
                <div class="form-group mb-0">
                    <label>Data do Pagamento</label>
                    <input type="date" class="form-control" id="baixarData">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" id="btnConfirmarBaixa">
                    <i class="fas fa-check mr-1"></i> Confirmar
                </button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script src="view/financeiro/javascript.js"></script>
