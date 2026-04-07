<?php
$pageTitle = 'Orçamentos';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-file-invoice-dollar mr-2"></i>Orçamentos</h4>
    <button class="btn btn-primary btn-sm" id="btnNovoOrcamento">
        <i class="fas fa-plus mr-1"></i> Novo Orçamento
    </button>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form id="formFiltros" class="form-inline flex-wrap" style="gap:8px;">
            <input type="text" class="form-control form-control-sm" id="filtroCliente" placeholder="Cliente..." style="min-width:180px;">
            <select class="form-control form-control-sm" id="filtroStatus">
                <option value="">Todos os status</option>
                <option value="em_elaboracao">Em elaboração</option>
                <option value="enviado">Enviado</option>
                <option value="aprovado">Aprovado</option>
                <option value="recusado">Recusado</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i> Filtrar</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpar"><i class="fas fa-times mr-1"></i> Limpar</button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <table id="tabelaOrcamentos" class="table table-hover table-sm mb-0" style="width:100%">
            <thead class="thead-light">
                <tr>
                    <th>#</th>
                    <th>Cliente</th>
                    <th>Descrição</th>
                    <th>Valor Total</th>
                    <th>Status</th>
                    <th>Responsável</th>
                    <th>Data</th>
                    <th class="no-export text-center">Ações</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- Modal Orçamento -->
<div class="modal fade" id="modalOrcamento" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloOrcamento">Novo Orçamento</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="formOrcamento">
                    <input type="hidden" id="orcId">
                    <div class="row">
                        <div class="col-md-5 form-group">
                            <label>Cliente <span class="text-danger">*</span></label>
                            <select class="form-control" id="orcCliente"></select>
                        </div>
                        <div class="col-md-5 form-group">
                            <label>Descrição do Projeto <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="orcDescricao" required>
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Status</label>
                            <select class="form-control" id="orcStatus">
                                <option value="em_elaboracao">Em elaboração</option>
                                <option value="enviado">Enviado</option>
                                <option value="aprovado">Aprovado</option>
                                <option value="recusado">Recusado</option>
                            </select>
                        </div>
                    </div>

                    <!-- Itens -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Itens do Orçamento</strong>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnAddItemOrc">
                            <i class="fas fa-plus mr-1"></i> Adicionar item
                        </button>
                    </div>
                    <table class="table table-sm table-bordered" id="tabelaItensOrc">
                        <thead class="thead-light">
                            <tr>
                                <th>Descrição</th>
                                <th style="width:80px;">Qtd</th>
                                <th style="width:120px;">Valor Unit. (R$)</th>
                                <th style="width:120px;">Total (R$)</th>
                                <th style="width:40px;"></th>
                            </tr>
                        </thead>
                        <tbody id="corpoItensOrc"></tbody>
                    </table>

                    <div class="row justify-content-end">
                        <div class="col-md-4">
                            <table class="table table-sm">
                                <tr><td>Mão de obra</td><td><input type="text" class="form-control form-control-sm input-money" id="orcMaoDeObra" value="0,00"></td></tr>
                                <tr><td>Transporte</td><td><input type="text" class="form-control form-control-sm input-money" id="orcTransporte" value="0,00"></td></tr>
                                <tr><td>Desconto</td><td><input type="text" class="form-control form-control-sm input-money" id="orcDesconto" value="0,00"></td></tr>
                                <tr class="font-weight-bold"><td>Total</td><td><span id="orcTotal" class="text-success">R$ 0,00</span></td></tr>
                            </table>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>Prazo de Execução (dias)</label>
                            <input type="number" class="form-control" id="orcPrazo" min="0">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Validade do Orçamento (dias)</label>
                            <input type="number" class="form-control" id="orcValidade" min="0">
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Observações</label>
                            <textarea class="form-control" id="orcObservacoes" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 form-group">
                            <label>Condições de Pagamento</label>
                            <textarea class="form-control" id="orcCondicoesPagamento" rows="2" placeholder="Ex: 50% na aprovação, 50% na entrega"></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-outline-danger d-none" id="btnPdfOrc">
                    <i class="fas fa-file-pdf mr-1"></i> PDF
                </button>
                <button type="button" class="btn btn-primary" id="btnSalvarOrc">
                    <i class="fas fa-save mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script src="view/orcamentos/javascript.js"></script>
