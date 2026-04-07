<?php
$pageTitle = 'Manutenção';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-wrench mr-2"></i>Ordens de Manutenção</h4>
    <button class="btn btn-primary btn-sm" id="btnNovaOrdem">
        <i class="fas fa-plus mr-1"></i> Nova Ordem
    </button>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form id="formFiltros" class="form-inline flex-wrap" style="gap:8px;">
            <input type="text" class="form-control form-control-sm" id="filtroCliente" placeholder="Cliente..." style="min-width:180px;">
            <select class="form-control form-control-sm" id="filtroStatus">
                <option value="">Todos os status</option>
                <option value="aberta">Aberta</option>
                <option value="em_execucao">Em execução</option>
                <option value="encerrada">Encerrada</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i> Filtrar</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimpar"><i class="fas fa-times mr-1"></i> Limpar</button>
        </form>
    </div>
</div>

<!-- Tabela -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <table id="tabelaOrdens" class="table table-hover table-sm mb-0" style="width:100%">
            <thead class="thead-light">
                <tr>
                    <th>#</th>
                    <th>Cliente</th>
                    <th>Motivo</th>
                    <th>Status</th>
                    <th>Responsável</th>
                    <th>Pedido</th>
                    <th>Custo</th>
                    <th>Agendado</th>
                    <th>Abertura</th>
                    <th class="no-export text-center">Ações</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- Modal Ordem -->
<div class="modal fade" id="modalOrdem" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloOrdem">Nova Ordem de Manutenção</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="formOrdem">
                    <input type="hidden" id="omId">
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Cliente <span class="text-danger">*</span></label>
                            <select class="form-control" id="omCliente"></select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Responsável <span class="text-danger">*</span></label>
                            <select class="form-control" id="omResponsavel"></select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Pedido de Origem (opcional)</label>
                            <select class="form-control" id="omPedido">
                                <option value="">— Nenhum —</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label>Motivo / Descrição <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="omMotivo" rows="2" required></textarea>
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Status</label>
                            <select class="form-control" id="omStatus">
                                <option value="aberta">Aberta</option>
                                <option value="em_execucao">Em execução</option>
                                <option value="encerrada">Encerrada</option>
                            </select>
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Data Agendada</label>
                            <input type="date" class="form-control" id="omDataAgendada">
                        </div>
                    </div>

                    <!-- Itens / Materiais -->
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>Materiais Utilizados</strong>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnAddItemOM">
                            <i class="fas fa-plus mr-1"></i> Adicionar item
                        </button>
                    </div>
                    <table class="table table-sm table-bordered" id="tabelaItensOM">
                        <thead class="thead-light">
                            <tr>
                                <th>Descrição</th>
                                <th style="width:80px;">Qtd</th>
                                <th style="width:130px;">Custo Unit. (R$)</th>
                                <th style="width:120px;">Total (R$)</th>
                                <th style="width:40px;"></th>
                            </tr>
                        </thead>
                        <tbody id="corpoItensOM"></tbody>
                    </table>

                    <div class="row justify-content-end">
                        <div class="col-md-3">
                            <table class="table table-sm">
                                <tr class="font-weight-bold">
                                    <td>Custo Total</td>
                                    <td><span id="omCustoTotal" class="text-danger">R$ 0,00</span></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Data de Execução</label>
                            <input type="date" class="form-control" id="omDataExecucao">
                        </div>
                        <div class="col-md-8 form-group">
                            <label>Observações</label>
                            <textarea class="form-control" id="omObservacoes" rows="2"></textarea>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-success d-none" id="btnEncerrarOrdem">
                    <i class="fas fa-check-circle mr-1"></i> Encerrar Ordem
                </button>
                <button type="button" class="btn btn-outline-danger d-none" id="btnPdfOrdem">
                    <i class="fas fa-file-pdf mr-1"></i> PDF
                </button>
                <button type="button" class="btn btn-primary" id="btnSalvarOrdem">
                    <i class="fas fa-save mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script src="view/manutencao/javascript.js"></script>
