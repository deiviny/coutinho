<?php
$pageTitle = 'Clientes';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-users mr-2"></i>Clientes</h4>
    <button class="btn btn-primary btn-sm" id="btnNovoCliente">
        <i class="fas fa-plus mr-1"></i> Novo Cliente
    </button>
</div>

<!-- Filtros -->
<div class="card shadow-sm mb-3">
    <div class="card-body py-2">
        <form id="formFiltros" class="form-inline flex-wrap" style="gap:8px;">
            <input type="text" class="form-control form-control-sm" id="filtroNome"
                   placeholder="Buscar por nome..." style="min-width:220px;">
            <select class="form-control form-control-sm" id="filtroTipo">
                <option value="">Todos os tipos</option>
                <option value="pf">Pessoa Física</option>
                <option value="pj">Pessoa Jurídica</option>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">
                <i class="fas fa-search mr-1"></i> Filtrar
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnLimparFiltros">
                <i class="fas fa-times mr-1"></i> Limpar
            </button>
        </form>
    </div>
</div>

<!-- Tabela -->
<div class="card shadow-sm">
    <div class="card-body p-0">
        <table id="tabelaClientes" class="table table-hover table-sm mb-0" style="width:100%">
            <thead class="thead-light">
                <tr>
                    <th>#</th>
                    <th>Nome</th>
                    <th>Tipo</th>
                    <th>CPF / CNPJ</th>
                    <th>WhatsApp</th>
                    <th>E-mail</th>
                    <th>Pedidos</th>
                    <th class="no-export text-center">Ações</th>
                </tr>
            </thead>
            <tbody id="corpoClientes"></tbody>
        </table>
    </div>
</div>

<!-- Modal Cadastro / Edição -->
<div class="modal fade" id="modalCliente" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloModal">Novo Cliente</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="formCliente">
                    <input type="hidden" id="clienteId">

                    <!-- Dados principais -->
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label>Nome / Razão Social <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="clienteNome" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Tipo</label>
                            <select class="form-control" id="clienteTipo">
                                <option value="pf">Pessoa Física</option>
                                <option value="pj">Pessoa Jurídica</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>CPF / CNPJ</label>
                            <input type="text" class="form-control" id="clienteCpfCnpj">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>WhatsApp</label>
                            <input type="text" class="form-control" id="clienteWhatsapp" placeholder="(11) 99999-9999">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>E-mail</label>
                            <input type="email" class="form-control" id="clienteEmail">
                        </div>
                    </div>

                    <!-- Telefones -->
                    <div class="form-group">
                        <label>Telefones</label>
                        <div id="listaTelefones"></div>
                        <button type="button" class="btn btn-outline-secondary btn-sm mt-1" id="btnAddTelefone">
                            <i class="fas fa-plus mr-1"></i> Adicionar telefone
                        </button>
                    </div>

                    <!-- Endereços -->
                    <div class="form-group">
                        <label>Endereços</label>
                        <div id="listaEnderecos"></div>
                        <button type="button" class="btn btn-outline-secondary btn-sm mt-1" id="btnAddEndereco">
                            <i class="fas fa-plus mr-1"></i> Adicionar endereço
                        </button>
                    </div>

                    <div class="form-group">
                        <label>Observações</label>
                        <textarea class="form-control" id="clienteObservacoes" rows="2"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnSalvarCliente">
                    <i class="fas fa-save mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Histórico -->
<div class="modal fade" id="modalHistorico" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloHistorico">Histórico do Cliente</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <!-- Tabs -->
                <ul class="nav nav-tabs mb-3" id="tabsHistorico">
                    <li class="nav-item">
                        <a class="nav-link active" href="#" data-htab="pedidos">
                            <i class="fas fa-clipboard-list mr-1"></i> Pedidos
                            <span class="badge badge-secondary ml-1" id="badgePedidos">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-htab="orcamentos">
                            <i class="fas fa-file-alt mr-1"></i> Orçamentos
                            <span class="badge badge-secondary ml-1" id="badgeOrcamentos">0</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#" data-htab="anexos">
                            <i class="fas fa-paperclip mr-1"></i> Anexos
                            <span class="badge badge-secondary ml-1" id="badgeAnexos">0</span>
                        </a>
                    </li>
                </ul>

                <!-- Pedidos -->
                <div id="htabPedidos">
                    <table class="table table-sm table-hover" id="tabelaHistPedidos" style="width:100%">
                        <thead class="thead-light">
                            <tr>
                                <th>Nº</th>
                                <th>Status</th>
                                <th>Responsável</th>
                                <th>Valor</th>
                                <th>Previsão</th>
                                <th>Instalação</th>
                                <th>Criado em</th>
                            </tr>
                        </thead>
                        <tbody id="corpoHistPedidos"></tbody>
                    </table>
                </div>

                <!-- Orçamentos -->
                <div id="htabOrcamentos" style="display:none;">
                    <table class="table table-sm table-hover" id="tabelaHistOrcamentos" style="width:100%">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Descrição</th>
                                <th>Status</th>
                                <th>Valor</th>
                                <th>Criado por</th>
                                <th>Criado em</th>
                            </tr>
                        </thead>
                        <tbody id="corpoHistOrcamentos"></tbody>
                    </table>
                </div>

                <!-- Anexos -->
                <div id="htabAnexos" style="display:none;">
                    <div class="mb-3">
                        <label class="btn btn-outline-primary btn-sm mb-0">
                            <i class="fas fa-upload mr-1"></i> Enviar arquivo
                            <input type="file" id="inputAnexo" style="display:none;"
                                   accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.txt">
                        </label>
                        <small class="text-muted ml-2">Máx. 10 MB — JPG, PNG, PDF, Word, Excel, TXT</small>
                        <span id="uploadStatus" class="ml-2"></span>
                    </div>
                    <table class="table table-sm table-hover">
                        <thead class="thead-light">
                            <tr>
                                <th>Arquivo</th>
                                <th>Tipo</th>
                                <th>Tamanho</th>
                                <th>Enviado por</th>
                                <th>Data</th>
                                <th class="text-center" style="width:80px;">Ações</th>
                            </tr>
                        </thead>
                        <tbody id="corpoAnexos"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script src="view/clientes/javascript.js"></script>
