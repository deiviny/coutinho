<?php
$pageTitle = 'Configurações';
require_once __DIR__ . '/../layout/header.php';
$perfil = $_SESSION['sess_usuario']['perfil'] ?? '';
$isAdmin = $perfil === 'administrador';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="fas fa-cog mr-2"></i>Configurações</h4>
    <?php if (!$isAdmin): ?>
        <span class="badge badge-warning">Somente leitura — apenas administradores podem editar</span>
    <?php endif; ?>
</div>

<!-- Tabs -->
<ul class="nav nav-tabs mb-0" id="tabsConfig" role="tablist">
    <li class="nav-item">
        <a class="nav-link active" data-toggle="tab" href="#tabEmpresa">
            <i class="fas fa-building mr-1"></i> Empresa
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-toggle="tab" href="#tabContas">
            <i class="fas fa-university mr-1"></i> Contas Bancárias
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link" data-toggle="tab" href="#tabTokens">
            <i class="fas fa-key mr-1"></i> Tokens de API
        </a>
    </li>
</ul>

<div class="tab-content border border-top-0 rounded-bottom bg-white p-4 shadow-sm">

    <!-- ===== ABA EMPRESA ===== -->
    <div class="tab-pane fade show active" id="tabEmpresa">
        <div class="row">

            <!-- Logo -->
            <div class="col-md-3 text-center mb-4">
                <div class="mb-2">
                    <img id="previewLogo" src="" alt="Logo da empresa"
                         class="img-fluid rounded border"
                         style="max-height:140px;max-width:100%;display:none;">
                    <div id="semLogo" class="border rounded d-flex align-items-center justify-content-center bg-light"
                         style="height:140px;">
                        <span class="text-muted small"><i class="fas fa-image fa-2x d-block mb-1"></i>Sem logo</span>
                    </div>
                </div>
                <?php if ($isAdmin): ?>
                <div class="mt-2">
                    <label class="btn btn-outline-primary btn-sm mb-1" style="cursor:pointer;">
                        <i class="fas fa-upload mr-1"></i> Enviar logo
                        <input type="file" id="inputLogo" accept="image/jpeg,image/png,image/webp,image/svg+xml" style="display:none;">
                    </label>
                    <button class="btn btn-outline-danger btn-sm" id="btnRemoverLogo">
                        <i class="fas fa-trash mr-1"></i> Remover
                    </button>
                    <div class="text-muted" style="font-size:.75rem;">JPG, PNG, WEBP ou SVG — máx. 2MB</div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Dados -->
            <div class="col-md-9">
                <form id="formEmpresa">
                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label>Razão Social / Nome <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="empNome" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>CNPJ</label>
                            <input type="text" class="form-control" id="empCnpj" placeholder="00.000.000/0001-00" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Telefone</label>
                            <input type="text" class="form-control" id="empTelefone" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Celular / WhatsApp</label>
                            <input type="text" class="form-control" id="empCelular" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>E-mail</label>
                            <input type="email" class="form-control" id="empEmail" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Site</label>
                        <input type="text" class="form-control" id="empSite" placeholder="https://..." <?= !$isAdmin ? 'readonly' : '' ?>>
                    </div>
                    <hr class="my-2">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Logradouro</label>
                            <input type="text" class="form-control" id="empLogradouro" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Número</label>
                            <input type="text" class="form-control" id="empNumero" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Complemento</label>
                            <input type="text" class="form-control" id="empComplemento" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3 form-group">
                            <label>Bairro</label>
                            <input type="text" class="form-control" id="empBairro" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Cidade</label>
                            <input type="text" class="form-control" id="empCidade" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-2 form-group">
                            <label>UF</label>
                            <input type="text" class="form-control" id="empEstado" maxlength="2" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>CEP</label>
                            <input type="text" class="form-control" id="empCep" placeholder="00000-000" <?= !$isAdmin ? 'readonly' : '' ?>>
                        </div>
                    </div>
                    <?php if ($isAdmin): ?>
                    <button type="button" class="btn btn-primary" id="btnSalvarEmpresa">
                        <i class="fas fa-save mr-1"></i> Salvar dados da empresa
                    </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- ===== ABA CONTAS BANCÁRIAS ===== -->
    <div class="tab-pane fade" id="tabContas">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0 text-muted">Contas cadastradas</h6>
            <?php if ($isAdmin): ?>
            <button class="btn btn-primary btn-sm" id="btnNovaConta">
                <i class="fas fa-plus mr-1"></i> Nova Conta
            </button>
            <?php endif; ?>
        </div>
        <div id="listaContas"></div>
    </div>

    <!-- ===== ABA TOKENS DE API ===== -->
    <div class="tab-pane fade" id="tabTokens">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="mb-0 text-muted">Integrações configuradas</h6>
            <?php if ($isAdmin): ?>
            <button class="btn btn-primary btn-sm" id="btnNovoToken">
                <i class="fas fa-plus mr-1"></i> Novo Token
            </button>
            <?php endif; ?>
        </div>
        <div id="listaTokens"></div>
    </div>

</div>

<!-- Modal Conta Bancária -->
<div class="modal fade" id="modalConta" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloConta">Nova Conta Bancária</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="contaId">
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label>Banco <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="contaBanco" placeholder="Ex: Banco do Brasil, Nubank...">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Agência</label>
                        <input type="text" class="form-control" id="contaAgencia" placeholder="0001">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Conta</label>
                        <input type="text" class="form-control" id="contaConta" placeholder="00000-0">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Tipo</label>
                        <select class="form-control" id="contaTipo">
                            <option value="corrente">Corrente</option>
                            <option value="poupanca">Poupança</option>
                            <option value="pagamento">Pagamento</option>
                        </select>
                    </div>
                    <div class="col-md-5 form-group">
                        <label>Titular</label>
                        <input type="text" class="form-control" id="contaTitular">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>CPF / CNPJ</label>
                        <input type="text" class="form-control" id="contaCpfCnpj">
                    </div>
                </div>
                <hr>
                <h6 class="text-muted mb-3"><i class="fas fa-qrcode mr-1"></i>PIX</h6>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Tipo de chave</label>
                        <select class="form-control" id="contaPixTipo">
                            <option value="">— Sem PIX —</option>
                            <option value="cpf">CPF</option>
                            <option value="cnpj">CNPJ</option>
                            <option value="email">E-mail</option>
                            <option value="telefone">Telefone</option>
                            <option value="aleatoria">Chave aleatória</option>
                        </select>
                    </div>
                    <div class="col-md-8 form-group">
                        <label>Chave PIX</label>
                        <input type="text" class="form-control" id="contaPixChave" placeholder="Informe a chave">
                    </div>
                </div>
                <div class="form-check mt-1">
                    <input type="checkbox" class="form-check-input" id="contaPrincipal">
                    <label class="form-check-label" for="contaPrincipal">Conta principal</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnSalvarConta">
                    <i class="fas fa-save mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Token de API -->
<div class="modal fade" id="modalToken" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloToken">Novo Token de API</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="tokenId">
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label>Serviço <span class="text-danger">*</span></label>
                        <select class="form-control" id="tokenServico">
                            <option value="asaas">Asaas (cobrança)</option>
                            <option value="zapsign">ZapSign (assinatura)</option>
                            <option value="whatsapp">WhatsApp Business</option>
                            <option value="sms">SMS</option>
                            <option value="correios">Correios</option>
                            <option value="outro">Outro</option>
                        </select>
                    </div>
                    <div class="col-md-7 form-group">
                        <label>Nome / Descrição <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="tokenNome" placeholder="Ex: Asaas Produção">
                    </div>
                </div>
                <div class="form-group">
                    <label>Token / Chave de API <span class="text-danger" id="labelTokenObrig">*</span></label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="tokenValor" autocomplete="new-password">
                        <div class="input-group-append">
                            <button type="button" class="btn btn-outline-secondary" id="btnMostrarToken" title="Mostrar/ocultar token">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <small class="text-muted" id="dicaToken"></small>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Ambiente</label>
                        <select class="form-control" id="tokenAmbiente">
                            <option value="producao">Produção</option>
                            <option value="sandbox">Sandbox / Homologação</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Status</label>
                        <select class="form-control" id="tokenAtivo">
                            <option value="s">Ativo</option>
                            <option value="n">Inativo</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="btnSalvarToken">
                    <i class="fas fa-save mr-1"></i> Salvar
                </button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
<script>
var IS_ADMIN = <?= $isAdmin ? 'true' : 'false' ?>;
</script>
<script src="view/configuracoes/javascript.js"></script>
