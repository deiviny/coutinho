<?php
$pageTitle = 'Relatórios';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-chart-bar mr-2"></i>Relatórios</h4>
</div>

<!-- Abas -->
<ul class="nav nav-tabs mb-3" id="tabsRelatorio">
    <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#tabEstoque"><i class="fas fa-boxes mr-1"></i>Estoque</a></li>
    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabMovimentacoes"><i class="fas fa-exchange-alt mr-1"></i>Movimentações</a></li>
    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabFerramentas"><i class="fas fa-tools mr-1"></i>Ferramentas em Uso</a></li>
    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabCustoPedido"><i class="fas fa-clipboard-list mr-1"></i>Custo por Pedido</a></li>
    <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#tabMatManutencao"><i class="fas fa-wrench mr-1"></i>Materiais Manutenção</a></li>
</ul>

<div class="tab-content">

    <!-- ===================== ESTOQUE ATUAL ===================== -->
    <div class="tab-pane fade show active" id="tabEstoque">
        <div class="card shadow-sm mb-3">
            <div class="card-body py-2">
                <form id="formFiltroEstoque" class="form-inline flex-wrap" style="gap:8px;">
                    <select class="form-control form-control-sm" id="estCategoria" style="min-width:160px;">
                        <option value="">Todas as categorias</option>
                    </select>
                    <select class="form-control form-control-sm" id="estSituacao">
                        <option value="">Todas as situações</option>
                        <option value="zerado">Zerado</option>
                        <option value="baixo">Abaixo do mínimo</option>
                        <option value="ok">Normal</option>
                    </select>
                    <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i> Filtrar</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimparEstoque"><i class="fas fa-times mr-1"></i> Limpar</button>
                </form>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table id="tabelaEstoque" class="table table-hover table-sm mb-0" style="width:100%">
                    <thead class="thead-light">
                        <tr>
                            <th>Código</th>
                            <th>Produto</th>
                            <th>Categoria</th>
                            <th>Unidade</th>
                            <th class="text-right">Qtd Atual</th>
                            <th class="text-right">Estoque Mín.</th>
                            <th class="text-right">Custo Unit.</th>
                            <th class="text-right">Valor em Estoque</th>
                            <th class="text-center">Situação</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot>
                        <tr class="font-weight-bold">
                            <td colspan="7" class="text-right">Total em Estoque:</td>
                            <td class="text-right" id="totalEstoque">—</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- ===================== MOVIMENTAÇÕES ===================== -->
    <div class="tab-pane fade" id="tabMovimentacoes">
        <div class="card shadow-sm mb-3">
            <div class="card-body py-2">
                <form id="formFiltroMovs" class="form-inline flex-wrap" style="gap:8px;">
                    <input type="date" class="form-control form-control-sm" id="movDataInicio">
                    <span class="text-muted">até</span>
                    <input type="date" class="form-control form-control-sm" id="movDataFim">
                    <select class="form-control form-control-sm" id="movTipo">
                        <option value="">Todos os tipos</option>
                        <option value="entrada">Entrada</option>
                        <option value="saida">Saída</option>
                        <option value="devolucao">Devolução</option>
                        <option value="ajuste">Ajuste</option>
                    </select>
                    <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i> Filtrar</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimparMovs"><i class="fas fa-times mr-1"></i> Limpar</button>
                </form>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table id="tabelaMovs" class="table table-hover table-sm mb-0" style="width:100%">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Tipo</th>
                            <th>Finalidade</th>
                            <th>Executor</th>
                            <th>Registrado por</th>
                            <th class="text-center">Itens</th>
                            <th class="text-right">Custo Total</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ===================== FERRAMENTAS EM USO ===================== -->
    <div class="tab-pane fade" id="tabFerramentas">
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table id="tabelaFerremUso" class="table table-hover table-sm mb-0" style="width:100%">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Ferramenta</th>
                            <th>Patrimônio</th>
                            <th>Categoria</th>
                            <th>Com quem</th>
                            <th>Data Retirada</th>
                            <th>Previsão Dev.</th>
                            <th class="text-center">Dias Fora</th>
                            <th class="text-center">Situação</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ===================== CUSTO POR PEDIDO ===================== -->
    <div class="tab-pane fade" id="tabCustoPedido">
        <div class="card shadow-sm mb-3">
            <div class="card-body py-2">
                <form id="formFiltroCusto" class="form-inline flex-wrap" style="gap:8px;">
                    <input type="date" class="form-control form-control-sm" id="custoDataInicio">
                    <span class="text-muted">até</span>
                    <input type="date" class="form-control form-control-sm" id="custoDataFim">
                    <select class="form-control form-control-sm" id="custoStatus">
                        <option value="">Todos os status</option>
                        <option value="aguardando_aprovacao">Aguardando aprovação</option>
                        <option value="projeto">Projeto</option>
                        <option value="producao">Produção</option>
                        <option value="separacao">Separação</option>
                        <option value="instalacao">Instalação</option>
                        <option value="finalizado">Finalizado</option>
                    </select>
                    <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i> Filtrar</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimparCusto"><i class="fas fa-times mr-1"></i> Limpar</button>
                </form>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table id="tabelaCusto" class="table table-hover table-sm mb-0" style="width:100%">
                    <thead class="thead-light">
                        <tr>
                            <th>Pedido</th>
                            <th>Cliente</th>
                            <th>Status</th>
                            <th class="text-right">Valor Orçado</th>
                            <th class="text-right">Custo Materiais</th>
                            <th class="text-right">Custo Manutenção</th>
                            <th class="text-right">Margem</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot>
                        <tr class="font-weight-bold">
                            <td colspan="3" class="text-right">Totais:</td>
                            <td class="text-right" id="totalOrcado">—</td>
                            <td class="text-right" id="totalMateriais">—</td>
                            <td class="text-right" id="totalManutencao">—</td>
                            <td class="text-right" id="totalMargem">—</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- ===================== MATERIAIS MANUTENÇÃO ===================== -->
    <div class="tab-pane fade" id="tabMatManutencao">
        <div class="card shadow-sm mb-3">
            <div class="card-body py-2">
                <form id="formFiltroMat" class="form-inline flex-wrap" style="gap:8px;">
                    <input type="date" class="form-control form-control-sm" id="matDataInicio">
                    <span class="text-muted">até</span>
                    <input type="date" class="form-control form-control-sm" id="matDataFim">
                    <select class="form-control form-control-sm" id="matStatus">
                        <option value="">Todos os status</option>
                        <option value="aberta">Aberta</option>
                        <option value="em_execucao">Em execução</option>
                        <option value="encerrada">Encerrada</option>
                    </select>
                    <button type="submit" class="btn btn-secondary btn-sm"><i class="fas fa-search mr-1"></i> Filtrar</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimparMat"><i class="fas fa-times mr-1"></i> Limpar</button>
                </form>
            </div>
        </div>
        <div class="card shadow-sm">
            <div class="card-body p-0">
                <table id="tabelaMat" class="table table-hover table-sm mb-0" style="width:100%">
                    <thead class="thead-light">
                        <tr>
                            <th>O.S.</th>
                            <th>Cliente</th>
                            <th>Status O.S.</th>
                            <th>Material</th>
                            <th class="text-center">Qtd</th>
                            <th class="text-right">Custo Unit.</th>
                            <th class="text-right">Total</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot>
                        <tr class="font-weight-bold">
                            <td colspan="6" class="text-right">Total Gasto:</td>
                            <td class="text-right" id="totalMat">—</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

</div><!-- /.tab-content -->

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script src="view/relatorios/javascript.js"></script>
