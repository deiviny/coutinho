<?php
$pageTitle = 'Compras';
$tela = 'compras';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-shopping-cart mr-2"></i>Compras</h4>
    <div id="acoesOC">
        <button class="btn btn-primary btn-sm" id="btnNovaOC">
            <i class="fas fa-plus mr-1"></i> Nova Ordem de Compra
        </button>
    </div>
    <div id="acoesForn" style="display:none;">
        <button class="btn btn-primary btn-sm" id="btnNovoFornecedor">
            <i class="fas fa-plus mr-1"></i> Novo Fornecedor
        </button>
    </div>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-3" id="tabsCompras">
    <li class="nav-item">
        <a class="nav-link active" href="#" data-tab="oc">
            <i class="fas fa-file-invoice mr-1"></i> Ordens de Compra
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" href="#" data-tab="fornecedores">
            <i class="fas fa-truck mr-1"></i> Fornecedores
        </a>
    </li>
</ul>

<!-- Tab: Ordens de Compra -->
<div id="tabOC">
    <!-- Filtros -->
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <form id="formFiltrosOC" class="form-inline flex-wrap" style="gap:8px;">
                <select class="form-control form-control-sm" id="filtroFornecedor" style="min-width:200px;">
                    <option value="">Todos os fornecedores</option>
                </select>
                <select class="form-control form-control-sm" id="filtroStatusOC">
                    <option value="">Todos os status</option>
                    <option value="rascunho">Rascunho</option>
                    <option value="enviada">Enviada</option>
                    <option value="parcial">Parcial</option>
                    <option value="recebida">Recebida</option>
                    <option value="cancelada">Cancelada</option>
                </select>
                <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i>Filtrar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimparOC"><i class="fas fa-times mr-1"></i>Limpar</button>
            </form>
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table id="tabelaOC" class="table table-hover table-sm mb-0" style="width:100%">
                <thead class="thead-light">
                    <tr>
                        <th>Número</th>
                        <th>Fornecedor</th>
                        <th>Status</th>
                        <th>Itens</th>
                        <th>Total</th>
                        <th>Emissão</th>
                        <th>Previsão</th>
                        <th class="no-export text-center">Ações</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tab: Fornecedores -->
<div id="tabFornecedores" style="display:none;">
    <div class="card shadow-sm mb-3">
        <div class="card-body py-2">
            <form id="formFiltrosForn" class="form-inline" style="gap:8px;">
                <input type="text" class="form-control form-control-sm" id="filtroNomeForn" placeholder="Buscar fornecedor..." style="min-width:220px;">
                <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i>Filtrar</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimparForn"><i class="fas fa-times mr-1"></i>Limpar</button>
            </form>
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table id="tabelaForn" class="table table-hover table-sm mb-0" style="width:100%">
                <thead class="thead-light">
                    <tr>
                        <th>#</th>
                        <th>Nome</th>
                        <th>CNPJ</th>
                        <th>Telefone</th>
                        <th>Contato</th>
                        <th>Ordens</th>
                        <th class="no-export text-center">Ações</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<!-- ===== MODAL: Nova / Editar OC ===== -->
<div class="modal fade" id="modalOC" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloOC">Nova Ordem de Compra</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ocId">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Fornecedor <span class="text-danger">*</span></label>
                        <select class="form-control" id="ocFornecedor"></select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Data de Emissão</label>
                        <input type="date" class="form-control" id="ocEmissao">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Previsão de Entrega</label>
                        <input type="date" class="form-control" id="ocPrevisao">
                    </div>
                </div>
                <div class="form-group">
                    <label>Observações</label>
                    <textarea class="form-control" id="ocObservacoes" rows="2"></textarea>
                </div>

                <!-- Itens -->
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <strong>Itens da Ordem</strong>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnAddItemOC">
                        <i class="fas fa-plus mr-1"></i> Adicionar item
                    </button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th style="min-width:200px;">Produto / Descrição</th>
                                <th style="width:100px;">Qtd</th>
                                <th style="width:130px;">Vlr Unitário</th>
                                <th style="width:120px;">Total</th>
                                <th style="width:40px;"></th>
                            </tr>
                        </thead>
                        <tbody id="corpoItensOC"></tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" class="text-right font-weight-bold">Total da Ordem:</td>
                                <td class="font-weight-bold text-success" id="ocTotal">R$ 0,00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnSalvarOC">
                    <i class="fas fa-save mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ===== MODAL: Receber OC ===== -->
<div class="modal fade" id="modalReceber" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloReceber">Registrar Recebimento</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="receberId">
                <p class="text-muted small mb-3">Informe as quantidades recebidas. Deixe 0 para itens não recebidos nesta entrega.</p>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th>Produto / Descrição</th>
                                <th class="text-center">Pedido</th>
                                <th class="text-center">Já Recebido</th>
                                <th class="text-center">Pendente</th>
                                <th style="width:120px;">Receber Agora</th>
                            </tr>
                        </thead>
                        <tbody id="corpoReceber"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success" id="btnConfirmarRecebimento">
                    <i class="fas fa-check mr-1"></i> Confirmar Recebimento
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ===== MODAL: Fornecedor ===== -->
<div class="modal fade" id="modalFornecedor" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloFornecedor">Novo Fornecedor</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="fornecedorId">
                <div class="form-group">
                    <label>Nome / Razão Social <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="fornNome">
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>CNPJ</label>
                        <input type="text" class="form-control" id="fornCnpj" placeholder="00.000.000/0001-00">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Telefone</label>
                        <input type="text" class="form-control" id="fornTelefone" placeholder="(11) 99999-9999">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>E-mail</label>
                        <input type="email" class="form-control" id="fornEmail">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Nome do Contato</label>
                        <input type="text" class="form-control" id="fornContato">
                    </div>
                </div>
                <div class="form-group">
                    <label>Observações</label>
                    <textarea class="form-control" id="fornObservacoes" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnSalvarFornecedor">
                    <i class="fas fa-save mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
var produtosCompra = [];
</script>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script src="view/compras/javascript.js"></script>
