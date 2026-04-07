<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../layout/header.php';
?>

<h4 class="mb-4"><i class="fas fa-tachometer-alt mr-2"></i>Dashboard</h4>

<!-- Cards -->
<div class="row">
    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card border-left-primary shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-xs text-muted font-weight-bold text-uppercase mb-1">Pedidos em Andamento</div>
                <div class="h4 mb-0 font-weight-bold text-dark" id="qtdPedidos">—</div>
                <a href="index.php?tela=pedidos" class="text-xs text-primary">Ver pedidos →</a>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card border-left-warning shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-xs text-muted font-weight-bold text-uppercase mb-1">Orçamentos Pendentes</div>
                <div class="h4 mb-0 font-weight-bold text-dark" id="qtdOrcamentos">—</div>
                <a href="index.php?tela=orcamentos" class="text-xs text-warning">Ver orçamentos →</a>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card border-left-danger shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-xs text-muted font-weight-bold text-uppercase mb-1">Estoque Crítico</div>
                <div class="h4 mb-0 font-weight-bold text-dark">
                    <span id="qtdEstoqueZerado" class="text-danger">—</span>
                    <small class="text-muted font-weight-normal"> / </small>
                    <span id="qtdEstoqueBaixo" class="text-warning">—</span>
                </div>
                <span class="text-xs text-muted">zerado / abaixo mín.</span>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card border-left-info shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-xs text-muted font-weight-bold text-uppercase mb-1">Ferramentas em Uso</div>
                <div class="h4 mb-0 font-weight-bold text-dark" id="qtdFerramentas">—</div>
                <span id="lblFerrAtrasadas" class="text-xs text-danger d-none"><i class="fas fa-exclamation-circle"></i> <span id="qtdFerrAtrasadas"></span> atrasada(s)</span>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card border-left-secondary shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-xs text-muted font-weight-bold text-uppercase mb-1">Manutenções Abertas</div>
                <div class="h4 mb-0 font-weight-bold text-dark" id="qtdManutencoes">—</div>
                <a href="index.php?tela=manutencao" class="text-xs text-secondary">Ver manutenções →</a>
            </div>
        </div>
    </div>
    <div class="col-md-2 col-sm-4 mb-3">
        <div class="card border-left-success shadow-sm h-100">
            <div class="card-body py-3">
                <div class="text-xs text-muted font-weight-bold text-uppercase mb-1">Relatórios</div>
                <div class="h4 mb-0 font-weight-bold text-dark"><i class="fas fa-chart-bar text-success"></i></div>
                <a href="index.php?tela=relatorios" class="text-xs text-success">Acessar →</a>
            </div>
        </div>
    </div>
</div>

<!-- Gráficos -->
<div class="row mt-2">
    <div class="col-md-7 mb-3">
        <div class="card shadow-sm">
            <div class="card-header bg-white font-weight-bold d-flex justify-content-between align-items-center">
                <span><i class="fas fa-chart-bar mr-1 text-primary"></i> Pedidos por Etapa</span>
            </div>
            <div class="card-body">
                <canvas id="graficoPedidos" height="90"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-5 mb-3">
        <div class="card shadow-sm">
            <div class="card-header bg-white font-weight-bold">
                <i class="fas fa-chart-pie mr-1 text-warning"></i> Orçamentos por Status
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="graficoOrcamentos" height="160"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 mb-3">
        <div class="card shadow-sm">
            <div class="card-header bg-white font-weight-bold">
                <i class="fas fa-chart-line mr-1 text-success"></i> Movimentações de Estoque — últimos 30 dias
            </div>
            <div class="card-body">
                <canvas id="graficoMovs" height="60"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Alertas e listas -->
<div class="row">

    <!-- Estoque crítico -->
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white font-weight-bold text-danger">
                <i class="fas fa-exclamation-triangle mr-1"></i> Estoque Crítico
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0" id="tblAlertasEstoque">
                    <thead class="thead-light">
                        <tr><th>Produto</th><th class="text-right">Qtd</th><th class="text-right">Mín.</th><th></th></tr>
                    </thead>
                    <tbody></tbody>
                </table>
                <p id="semAlertasEstoque" class="text-center text-muted py-3 small d-none">Nenhum item crítico</p>
            </div>
        </div>
    </div>

    <!-- Ferramentas atrasadas -->
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white font-weight-bold text-warning">
                <i class="fas fa-tools mr-1"></i> Ferramentas com Devolução Atrasada
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0" id="tblAlertasFerramentas">
                    <thead class="thead-light">
                        <tr><th>Ferramenta</th><th>Com quem</th><th class="text-center">Atraso</th></tr>
                    </thead>
                    <tbody></tbody>
                </table>
                <p id="semAlertasFerramentas" class="text-center text-muted py-3 small d-none">Nenhuma ferramenta atrasada</p>
            </div>
        </div>
    </div>

    <!-- Pedidos atrasados -->
    <div class="col-md-4 mb-3">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white font-weight-bold text-danger">
                <i class="fas fa-clipboard-list mr-1"></i> Pedidos com Prazo Vencido
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0" id="tblPedidosAtrasados">
                    <thead class="thead-light">
                        <tr><th>Pedido</th><th>Cliente</th><th class="text-center">Atraso</th></tr>
                    </thead>
                    <tbody></tbody>
                </table>
                <p id="semPedidosAtrasados" class="text-center text-muted py-3 small d-none">Nenhum pedido atrasado</p>
            </div>
        </div>
    </div>

</div>

<!-- Últimos orçamentos -->
<div class="row">
    <div class="col-md-12 mb-3">
        <div class="card shadow-sm">
            <div class="card-header bg-white font-weight-bold">
                <i class="fas fa-file-invoice-dollar mr-1 text-warning"></i> Últimos Orçamentos
            </div>
            <div class="card-body p-0">
                <table class="table table-sm table-hover mb-0" id="tblUltimosOrc">
                    <thead class="thead-light">
                        <tr><th>#</th><th>Cliente</th><th>Descrição</th><th>Status</th><th class="text-right">Valor</th><th>Data</th></tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
.border-left-primary   { border-left: 4px solid #4e73df !important; }
.border-left-warning   { border-left: 4px solid #f6c23e !important; }
.border-left-danger    { border-left: 4px solid #e74a3b !important; }
.border-left-info      { border-left: 4px solid #36b9cc !important; }
.border-left-secondary { border-left: 4px solid #858796 !important; }
.border-left-success   { border-left: 4px solid #1cc88a !important; }
.text-xs { font-size: .75rem; }
</style>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script src="view/inicio/javascript.js"></script>
