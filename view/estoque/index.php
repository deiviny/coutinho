<?php
$pageTitle = 'Estoque';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-boxes mr-2"></i>Estoque</h4>
    <div>
        <button class="btn btn-success btn-sm mr-1" id="btnMovimentacao">
            <i class="fas fa-exchange-alt mr-1"></i> Nova Movimentação
        </button>
        <button class="btn btn-primary btn-sm" id="btnNovoProduto">
            <i class="fas fa-plus mr-1"></i> Novo Produto
        </button>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-3" id="tabsEstoque">
    <li class="nav-item">
        <a class="nav-link active" href="#" data-tab="produtos">
            <i class="fas fa-box mr-1"></i> Produtos
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="#" data-tab="movimentacoes">
            <i class="fas fa-history mr-1"></i> Movimentações
        </a>
    </li>
</ul>

<!-- Tab Produtos -->
<div id="tabProdutos">
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <form id="formFiltros" class="form-inline flex-wrap" style="gap:8px;">
                <input type="text" class="form-control form-control-sm" id="filtroNome" placeholder="Buscar produto..." style="min-width:200px;">
                <select class="form-control form-control-sm" id="filtroCategoria" style="min-width:150px;">
                    <option value="">Todas as categorias</option>
                </select>
                <div class="form-check ml-2">
                    <input type="checkbox" class="form-check-input" id="filtroAbaixoMinimo">
                    <label class="form-check-label text-danger small" for="filtroAbaixoMinimo">Abaixo do mínimo</label>
                </div>
                <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i> Filtrar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimparFiltros"><i class="fas fa-times mr-1"></i> Limpar</button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table id="tabelaProdutos" class="table table-hover table-sm mb-0" style="width:100%">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Código</th>
                        <th>Produto</th>
                        <th>Categoria</th>
                        <th>Saldo Atual</th>
                        <th>Mínimo</th>
                        <th>Un. Controle</th>
                        <th>Custo Unit.</th>
                        <th class="no-export text-center">Ações</th>
                    </tr>
                </thead>
                <tbody id="corpoProdutos"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tab Movimentações -->
<div id="tabMovimentacoes" style="display:none;">
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table id="tabelaMovimentacoes" class="table table-hover table-sm mb-0" style="width:100%">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Tipo</th>
                        <th>Finalidade</th>
                        <th>Itens</th>
                        <th>Custo Total</th>
                        <th>Responsável</th>
                        <th>Data/Hora</th>
                        <th class="no-export text-center">Ver</th>
                    </tr>
                </thead>
                <tbody id="corpoMovimentacoes"></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Produto -->
<div class="modal fade" id="modalProduto" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloProduto">Novo Produto</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="formProduto">
                    <input type="hidden" id="produtoId">
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label>Nome <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="produtoNome" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Código</label>
                            <input type="text" class="form-control" id="produtoCodigo">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Categoria</label>
                            <div class="input-group">
                                <select class="form-control" id="produtoCategoria"></select>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-outline-secondary" id="btnNovaCategoria" title="Nova categoria">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Descrição</label>
                            <input type="text" class="form-control" id="produtoDescricao">
                        </div>
                    </div>
                    <hr>
                    <h6 class="text-muted mb-3">Unidades e Conversão</h6>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Unidade de Controle <span class="text-danger">*</span>
                                <i class="fas fa-info-circle text-info" title="Unidade usada internamente (ex: un, m²)"></i>
                            </label>
                            <select class="form-control" id="produtoUnidadeControle"></select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Unidade de Compra <span class="text-danger">*</span>
                                <i class="fas fa-info-circle text-info" title="Unidade da embalagem (ex: caixa, rolo)"></i>
                            </label>
                            <select class="form-control" id="produtoUnidadeCompra"></select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Fator de Conversão <span class="text-danger">*</span>
                                <i class="fas fa-info-circle text-info" title="Quantas unidades de controle tem 1 unidade de compra"></i>
                            </label>
                            <input type="number" class="form-control" id="produtoFatorConversao" value="1" min="0.0001" step="0.0001">
                            <small class="text-muted" id="dicaConversao">1 compra = 1 controle</small>
                        </div>
                    </div>
                    <hr>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Estoque Mínimo</label>
                            <input type="number" class="form-control" id="produtoEstoqueMinimo" value="0" min="0" step="0.01">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Custo Unitário (R$)</label>
                            <input type="text" class="form-control input-money" id="produtoCustoUnitario" value="0,00">
                        </div>
                        <div class="col-md-4 form-group" id="grpQtdInicial">
                            <label>Quantidade Inicial</label>
                            <input type="number" class="form-control" id="produtoQtdInicial" value="0" min="0" step="0.01">
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnSalvarProduto">
                    <i class="fas fa-save mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Movimentação -->
<div class="modal fade" id="modalMovimentacao" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nova Movimentação</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="formMovimentacao">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Tipo <span class="text-danger">*</span></label>
                            <select class="form-control" id="movTipo">
                                <option value="entrada">Entrada</option>
                                <option value="saida">Saída</option>
                                <option value="devolucao">Devolução</option>
                                <option value="ajuste">Ajuste</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group" id="grpFinalidade">
                            <label>Finalidade <span class="text-danger">*</span></label>
                            <select class="form-control" id="movFinalidade">
                                <option value="producao">Produção</option>
                                <option value="instalacao">Instalação</option>
                                <option value="manutencao">Manutenção</option>
                                <option value="assistencia">Assistência Técnica</option>
                                <option value="perda">Perda / Avaria</option>
                                <option value="uso_interno">Uso Interno</option>
                                <option value="compra">Compra</option>
                                <option value="devolucao">Devolução ao Fornecedor</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Observação</label>
                            <input type="text" class="form-control" id="movObservacao">
                        </div>
                    </div>

                    <!-- Responsável pela movimentação (apenas admin/estoque podem alterar) -->
                    <div class="row" id="grpUsuarioExec">
                        <div class="col-md-6 form-group">
                            <label>
                                Responsável pela movimentação
                                <span class="badge badge-info ml-1" id="badgeUsuarioExec"></span>
                            </label>
                            <select class="form-control" id="movUsuarioExec"></select>
                            <small class="text-muted">Quem executou fisicamente a movimentação</small>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Registrado por</label>
                            <input type="text" class="form-control" id="movUsuarioReg" readonly>
                            <small class="text-muted">Usuário logado no sistema</small>
                        </div>
                    </div>

                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Itens</strong>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnAddItemMov">
                            <i class="fas fa-plus mr-1"></i> Adicionar item
                        </button>
                    </div>
                    <div id="listaItensMov"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" id="btnSalvarMov">
                    <i class="fas fa-save mr-1"></i> Registrar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detalhe Movimentação -->
<div class="modal fade" id="modalDetalheMov" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalhe da Movimentação</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="conteudoDetalheMov"></div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script>
var PERFIL_USUARIO = <?= json_encode($_SESSION['sess_usuario']['perfil'] ?? '') ?>;
var ID_USUARIO_LOGADO = <?= (int) ($_SESSION['sess_usuario']['id'] ?? 0) ?>;
</script>
<script src="view/estoque/javascript.js"></script>
