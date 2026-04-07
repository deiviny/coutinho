# 🏗️ Arquitetura Técnica do Sistema SOLUS

**Documentação Técnica para IA e Desenvolvedores**  
**Versão:** 1.0  
**Data:** 30 de janeiro de 2026

---

## 🎯 Visão Geral Técnica

O **SOLUS** é um sistema web de gestão agrícola desenvolvido em **PHP** com arquitetura **MVC customizada não-convencional**, otimizado para atender escritórios de projetos rurais, empresas de ATER e consultorias agropecuárias.

### Stack Tecnológico

#### Backend
- **PHP  (PSR-12 code style)
- **MySQL  (MariaDB compatível)
- **PDO** (PHP Data Objects) para acesso ao banco
- **Composer** para gerenciamento de dependências
- **Dotenv** (.env) para configurações sensíveis

#### Frontend
- **Bootstrap 4.6** (framework CSS responsivo)
- **jQuery 3.6+** (manipulação DOM e AJAX)
- **Chart.js 4.4.0** (gráficos e dashboards)
- **DataTables 1.13.7** (tabelas avançadas)
- **Leaflet.js 1.9.4** (mapas interativos)
- **Leaflet.draw** (desenho de polígonos)
- **Font Awesome 5** (ícones)

#### Bibliotecas PHP (Composer)
```json
{
  "phpmailer/phpmailer": "6.1.*",      // Envio de e-mails
  "dompdf/dompdf": "^1.0",             // Geração de PDFs
  "phpoffice/phpspreadsheet": "^1.28", // Excel (.xlsx)
  "phpoffice/phpword": "^1.1",         // Word (.docx)
  "vlucas/phpdotenv": "^5.5.0",        // Variáveis de ambiente
  "guzzlehttp/guzzle": "^7.8",         // HTTP client
  "aws/aws-sdk-php": "^3.348",         // AWS S3 (storage)
  "piggly/php-pix": "3.0.0"            // PIX pagamentos
}
```

#### Infraestrutura
- **Docker** (MySQL 5.7 + PHP com Xdebug)
- **Apache/Nginx** (servidor web)
- **Git** (versionamento)
- **GitHub** (repositório remoto)

---

## 📂 Arquitetura MVC Customizada

### Estrutura NÃO-CONVENCIONAL (Importante!)

Diferente do MVC tradicional, o SOLUS possui estrutura própria:

```
/
├── index.php              # Entry point único do sistema
├── router.php             # Roteador de requisições AJAX
├── .env                   # Configurações sensíveis (DB, APIs)
├── composer.json          # Dependências PHP
├── model/                 # Models (PSR-4 autoload)
│   ├── Init.php           # Configuração inicial (DB, constantes)
│   ├── Conect.php         # Classe base (conexão PDO)
│   ├── Clientes.php       # Model de clientes
│   ├── Glebas.php         # Model de glebas
│   └── ...
├── view/                  # Views organizadas por módulo
│   ├── clientes/
│   │   ├── index.php      # View HTML
│   │   ├── controller.php # ⚠️ Controller DENTRO da view!
│   │   ├── javascript.js  # Scripts específicos
│   │   └── ...
│   ├── servicos/
│   ├── financeiro/
│   └── ...
├── migrations/            # SQL puro (YYYY_MM_DD_HHMMSS_nome.sql)
├── ini/
│   ├── funcoes.php        # Funções globais (dicionario(), soNumero())
│   └── dicionario.json    # Mapeamento host → empresa (multi-tenant)
├── api/
│   └── index.php          # REST API endpoint
├── cache/                 # Cache HTML (por usuário)
├── uploads/               # Arquivos enviados
├── temp/                  # Arquivos temporários
├── docs/                  # Documentação
└── vendor/                # Dependências Composer
```

### ⚠️ Diferença CRÍTICA do MVC Tradicional

**MVC Tradicional:**
```
/controllers/ClienteController.php
/models/Cliente.php
/views/cliente/index.php
```

**SOLUS (Não-Convencional):**
```
/model/Clientes.php                    # Model (namespace Model)
/view/clientes/controller.php          # Controller DENTRO da view!
/view/clientes/index.php               # View HTML
/view/clientes/javascript.js           # JavaScript específico
```

**Por quê?**
- Organização por **módulo funcional** (não por camada)
- Facilita manutenção (tudo do módulo na mesma pasta)
- Historicamente cresceu assim e funciona bem

---

## 🔄 Fluxo de Requisições

### 1. Frontend → Backend (AJAX)

**Exemplo: Listar clientes**

#### JavaScript (view/clientes/javascript.js)
```javascript
function listarClientes() {
    $.ajax({
        url: 'router.php',
        type: 'POST',
        dataType: 'json',
        data: {
            acao: 'listing',
            controller: 'view/clientes/controller.php',  // ⚠️ Caminho completo
            filtro_nome: $('#filtroNome').val()
        }
    }).done(function(res) {
        renderizarTabela(res.lista);
        alertTop('success', 'Clientes carregados com sucesso!');
    }).fail(function(xhr) {
        console.error('Erro:', xhr.responseText);
        alertTop('error', 'Erro ao carregar clientes');
    });
}
```

#### Router (router.php)
```php
<?php
session_start();
$controller = $_REQUEST['controller'] ?? '';

if (file_exists($controller)) {
    require_once $controller;
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Controller não encontrado']);
}
```

#### Controller (view/clientes/controller.php)
```php
<?php
use Model\Clientes;

session_start();
try {
    $output = [];
    include_once $_SESSION['dir'] . '/model/Init.php';
    include_once $_SESSION['dir'] . '/vendor/autoload.php';

    $acao = $_REQUEST['acao'] ?? '';
    $obj = new Clientes($_SESSION['sess_usuario']);

    switch ($acao) {
        case "listing":
            $output['lista'] = $obj->listing($_REQUEST);
            break;
        
        case "insert":
            $output['id'] = $obj->insert($_REQUEST);
            break;
        
        case "update":
            $obj->update($_REQUEST);
            $output['mensagem'] = 'Atualizado com sucesso';
            break;
        
        case "delete":
            $obj->delete($_REQUEST['id']);
            $output['mensagem'] = 'Excluído com sucesso';
            break;
        
        default:
            $output['erro'] = "Ação não reconhecida: $acao";
            error_log("Controller Clientes: ação inválida '$acao'");
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Clientes: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
```

#### Model (model/Clientes.php)
```php
<?php
namespace Model;

class Clientes extends Conect {
    private $_conexao;
    
    public function __construct($sess_usuario) {
        $this->sess_usuario = $sess_usuario;
        $this->_conexao = $this->conecta();
    }
    
    /**
     * Lista clientes com filtros
     * @param array $filtros Filtros opcionais
     * @return array Lista de clientes
     * @throws \Exception
     */
    public function listing($filtros = []) {
        // ⚠️ Multi-tenant OBRIGATÓRIO
        $idEmpresa = $this->sess_usuario['id_empresa'];
        
        $sql = "SELECT * FROM clientes 
                WHERE id_empresa = ? 
                AND excluido = 'n'";
        
        $params = [$idEmpresa];
        
        // Filtro opcional por nome
        if (!empty($filtros['filtro_nome'])) {
            $sql .= " AND nome LIKE ?";
            $params[] = '%' . $filtros['filtro_nome'] . '%';
        }
        
        $sql .= " ORDER BY nome ASC";
        
        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}
```

---

## 🔐 Segurança Multi-Tenant

### Conceito

O sistema é **multi-tenant**, ou seja, múltiplas empresas usam a mesma instalação, mas **dados são isolados** por `id_empresa`.

### Implementação

#### 1. Identificação da Empresa (ini/dicionario.json)
```json
{
  "localhost": 1,
  "cliente1.solus.com.br": 2,
  "cliente2.solus.com.br": 3,
  "app.projetoagro.com.br": 4
}
```

#### 2. Session com Dados do Usuário
```php
$_SESSION['sess_usuario'] = [
    'id' => 123,
    'nome' => 'João Silva',
    'email' => 'joao@email.com',
    'id_empresa' => 2,              // ⚠️ ID da empresa do usuário
    'franqueadora' => 'N',
    'franquias' => []
];
```

#### 3. Filtro Multi-Tenant em TODAS as Queries

**❌ ERRADO - Vulnerabilidade GRAVE:**
```php
$sql = "SELECT * FROM clientes WHERE id = ?";
$stmt->execute([$id]);
// ⚠️ Permite acessar clientes de QUALQUER empresa!
```

**✅ CORRETO - Multi-Tenant Seguro:**
```php
$idEmpresa = $this->sess_usuario['id_empresa'];

$sql = "SELECT * FROM clientes 
        WHERE id = ? 
        AND id_empresa = ?";  // ⚠️ Isolamento garantido

$stmt->execute([$id, $idEmpresa]);
```

#### 4. Inserção com id_empresa

```php
public function insert($dados) {
    $idEmpresa = $this->sess_usuario['id_empresa'];
    
    $sql = "INSERT INTO clientes (nome, cpf_cnpj, id_empresa) 
            VALUES (?, ?, ?)";
    
    $stmt->execute([
        $dados['nome'],
        $dados['cpf_cnpj'],
        $idEmpresa  // ⚠️ Sempre salvar com id_empresa
    ]);
}
```

### Sistema de Franquias

Franqueadoras podem ver dados de todas as franquias:

```php
if ($this->sess_usuario['franqueadora'] == 'S') {
    $franquias = $this->sess_usuario['franquias']; // [1, 2, 3, 4]
    
    $sql = "SELECT * FROM clientes 
            WHERE id_franquia IN (" . implode(',', $franquias) . ")";
} else {
    // Franqueada vê apenas seus dados
    $sql = "SELECT * FROM clientes WHERE id_empresa = ?";
}
```

---

## 💾 Banco de Dados

### Conexão (model/Init.php + .env)

**.env (na raiz):**
```env
SERVER=localhost
PORTA=3306
USER=root
PASS=senha_secreta
BANCO=ponta055_rh
CACHE_HTML_ATIVO=true
```

**model/Init.php:**
```php
<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

define('SERVER', $_ENV['SERVER']);
define('USER', $_ENV['USER']);
define('PASS', $_ENV['PASS']);
define('BANCO', $_ENV['BANCO']);
```

**model/Conect.php (Classe Base):**
```php
<?php
namespace Model;

class Conect {
    protected $sess_usuario;
    
    protected function conecta() {
        try {
            $dsn = "mysql:host=" . SERVER . ";dbname=" . BANCO . ";charset=utf8mb4";
            
            $pdo = new \PDO($dsn, USER, PASS, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false
            ]);
            
            return $pdo;
        } catch (\PDOException $e) {
            error_log("Erro de conexão: " . $e->getMessage());
            throw new \Exception("Erro ao conectar ao banco de dados");
        }
    }
}
```

### Migrations

O sistema usa **migrations SQL puras** (não ORM):

**Nomenclatura:**
```
migrations/YYYY_MM_DD_HHMMSS_nome_descritivo.sql
```

**Exemplo: migrations/2026_01_30_140000_add_safra_to_glebas.sql**
```sql
-- Adiciona campo safra na tabela glebas
ALTER TABLE glebas 
ADD COLUMN safra VARCHAR(9) NULL DEFAULT NULL 
COMMENT 'Safra agrícola no formato AAAA/AAAA';
```

**Execução:**
```
http://localhost:8080/cron/migrations/migrate
```

**Regras:**
- ✅ **SEMPRE** criar novas migrations
- ❌ **NUNCA** modificar migrations já executadas
- ✅ Usar `IF NOT EXISTS` para evitar erros
- ✅ Adicionar comentários SQL explicativos

---

## 🗺️ Sistema de Mapas (Leaflet.js)

### Estrutura

**Bibliotecas:**
```html
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css" />

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>
```

### Inicialização do Mapa

```javascript
// Criar mapa centrado no Brasil
var mapa = L.map('mapContainer').setView([-15.7801, -47.9292], 4);

// Adicionar camada de tiles (OpenStreetMap)
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap contributors',
    maxZoom: 19
}).addTo(mapa);

// Camada para desenhos
var drawnItems = new L.FeatureGroup();
mapa.addLayer(drawnItems);

// Controle de desenho
var drawControl = new L.Control.Draw({
    edit: {
        featureGroup: drawnItems
    },
    draw: {
        polygon: {
            shapeOptions: {
                color: '#28a745',
                fillColor: '#28a745',
                fillOpacity: 0.3
            }
        },
        polyline: false,
        circle: false,
        rectangle: false,
        marker: false,
        circlemarker: false
    }
});
mapa.addControl(drawControl);

// Evento ao criar polígono
mapa.on(L.Draw.Event.CREATED, function (e) {
    var layer = e.layer;
    drawnItems.addLayer(layer);
    
    // Calcular área (GeometryUtil)
    var area = L.GeometryUtil.geodesicArea(layer.getLatLngs()[0]);
    var areaHa = (area / 10000).toFixed(2);
    
    // Extrair coordenadas
    var coords = layer.getLatLngs()[0];
    var coordsArray = coords.map(c => [c.lat, c.lng]);
    
    // Salvar no formulário
    $('#coordenadas').val(JSON.stringify(coordsArray));
    $('#area').val(areaHa);
});
```

### Integração SICAR

**Backend (view/clientes/controllerFazendas.php):**
```php
case "getGeometriaSicar":
    $fazendaModel = new Fazendas($_SESSION['sess_usuario']);
    $dados = $fazendaModel->getReturnSicar($_REQUEST['id_fazenda']);
    
    if (!empty($dados['coordenadas'])) {
        $output['coordenadas'] = json_decode($dados['coordenadas'], true);
        $output['area'] = $dados['area'];
    } else {
        $output['erro'] = 'Geometria SICAR não encontrada';
    }
    break;
```

**Frontend (JavaScript):**
```javascript
function carregarGeometriaPropriedade(idFazenda) {
    $.ajax({
        url: 'router.php',
        data: {
            acao: 'getGeometriaSicar',
            controller: 'view/clientes/controllerFazendas.php',
            id_fazenda: idFazenda
        }
    }).done(function(res) {
        if (res.coordenadas) {
            // Desenhar polígono azul tracejado
            var polygonPropriedade = L.polygon(res.coordenadas, {
                color: '#007bff',
                weight: 2,
                fillOpacity: 0.1,
                dashArray: '5, 10'
            }).addTo(mapa);
            
            // Ajustar zoom
            mapa.fitBounds(polygonPropriedade.getBounds());
        }
    });
}
```

---

## 📊 Sistema de Cache HTML

### Como Funciona

Para melhorar **performance**, o sistema armazena versões prontas (HTML) de telas frequentes.

**Ativação (.env):**
```env
CACHE_HTML_ATIVO=true
```

**Geração (index.php):**
```php
$tela = $_GET['tela'] ?? 'inicio';
$userId = $_SESSION['sess_usuario']['id'];
$cacheKey = md5($tela . '_' . $userId);
$cacheFile = "cache/{$cacheKey}.html";

if (file_exists($cacheFile) && !isset($_GET['nocache'])) {
    $cacheTime = filemtime($cacheFile);
    $now = time();
    
    // Cache válido por 5 minutos
    if (($now - $cacheTime) < 300) {
        readfile($cacheFile);
        exit;
    }
}

// Gerar conteúdo normal
ob_start();
require "view/{$tela}/index.php";
$html = ob_get_contents();
ob_end_clean();

// Salvar cache
file_put_contents($cacheFile, $html);
echo $html;
```

**Bypass (Desenvolvedor):**
```
index.php?tela=clientes&nocache=1
```

**Invalidação (após UPDATE):**
```php
// Em controller após salvar dados
$cacheFile = "cache/" . md5($_GET['tela'] . '_' . $_SESSION['sess_usuario']['id']) . ".html";
if (file_exists($cacheFile)) {
    unlink($cacheFile);
}
```

---

## 🔔 Integração WhatsApp Business

### Estrutura

**Model:** `model/WhatsappServicos.php`

**Sessões:** Uma por usuário (`session{id_usuario}`)

### Envio de Mensagem

```php
use Model\WhatsappServicos;

$whatsapp = new WhatsappServicos($_SESSION['sess_usuario']);

$resultado = $whatsapp->enviarMensagem([
    'sessionName' => 'session' . $_SESSION['sess_usuario']['id'],
    'telefone' => '5511999999999',  // Formato: DDI + DDD + número
    'mensagem' => 'Olá! Seu boleto vence amanhã. Valor: R$ 2.500,00'
]);
```

### Templates de Mensagens

**model/CriarMsgs.php:**
```php
<?php
namespace Model;

class CriarMsgs {
    public static function boasVindas($nomeCliente) {
        return "Olá {$nomeCliente}! Seja bem-vindo à ProjetoAgro. " .
               "Estamos prontos para atender você!";
    }
    
    public static function alertaBoleto($valor, $vencimento) {
        $valorFormatado = 'R$ ' . number_format($valor, 2, ',', '.');
        $dataFormatada = date('d/m/Y', strtotime($vencimento));
        
        return "🔔 Lembrete de Vencimento\n\n" .
               "Valor: {$valorFormatado}\n" .
               "Vencimento: {$dataFormatada}\n\n" .
               "Evite multa e juros, pague em dia!";
    }
    
    public static function aniversario($nomeCliente) {
        return "🎉 Feliz Aniversário, {$nomeCliente}!\n\n" .
               "A equipe ProjetoAgro deseja um dia especial! 🎂";
    }
}
```

### Mensagens Automáticas (Cron)

**python/cron2/main.py (executado via cron):**
```python
# A cada 6h verificar vencimentos
# Enviar alertas 7 dias antes, no dia, e 3 dias após
```

---

## 📄 Geração de Documentos

### PDF (DOMPDF)

```php
use Dompdf\Dompdf;

// Template HTML
$html = file_get_contents('view/clientes/pdf/proposta.html');

// Substituir placeholders
$html = str_replace('{{nome_cliente}}', $cliente['nome'], $html);
$html = str_replace('{{valor}}', number_format($valor, 2, ',', '.'), $html);

// Gerar PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Download
$dompdf->stream('proposta_cliente.pdf');
```

### Excel (PhpSpreadsheet)

```php
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Cabeçalhos
$sheet->setCellValue('A1', 'Nome');
$sheet->setCellValue('B1', 'CPF/CNPJ');
$sheet->setCellValue('C1', 'Telefone');

// Dados
$row = 2;
foreach ($clientes as $cliente) {
    $sheet->setCellValue('A' . $row, $cliente['nome']);
    $sheet->setCellValue('B' . $row, $cliente['cpf_cnpj']);
    $sheet->setCellValue('C' . $row, $cliente['telefone']);
    $row++;
}

// Salvar
$writer = new Xlsx($spreadsheet);
$writer->save('temp/clientes.xlsx');
```

### Word (PhpWord)

```php
use PhpOffice\PhpWord\TemplateProcessor;

// Carregar template
$template = new TemplateProcessor('modelos_doc/contrato.docx');

// Substituir variáveis
$template->setValue('nome_cliente', $cliente['nome']);
$template->setValue('cpf', $cliente['cpf']);
$template->setValue('valor', number_format($valor, 2, ',', '.'));
$template->setValue('data', date('d/m/Y'));

// Salvar
$template->saveAs('temp/contrato_' . $idCliente . '.docx');
```

---

## 📊 DataTables (Tabelas Avançadas)

### Configuração Básica

**HTML:**
```html
<table id="tabelaClientes" class="table table-striped">
    <thead>
        <tr>
            <th>Nome</th>
            <th>CPF/CNPJ</th>
            <th>Telefone</th>
            <th class="no-export">Ações</th>
        </tr>
    </thead>
    <tbody id="corpoTabela">
        <!-- Preenchido via JavaScript -->
    </tbody>
</table>
```

**JavaScript:**
```javascript
var tabela = $('#tabelaClientes').DataTable({
    language: {
        url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/pt-BR.json'
    },
    order: [[0, 'asc']],  // Ordenar por primeira coluna
    pageLength: 25,       // 25 registros por página
    lengthMenu: [10, 25, 50, 100, -1],  // Opções de paginação
    dom: 'Blfrtip',       // Layout com botões
    buttons: [
        {
            extend: 'excelHtml5',
            text: '<i class="fa fa-file-excel"></i> Excel',
            className: 'btn btn-success btn-sm',
            exportOptions: {
                columns: ':not(.no-export)'  // Excluir coluna "Ações"
            }
        },
        {
            extend: 'pdfHtml5',
            text: '<i class="fa fa-file-pdf"></i> PDF',
            className: 'btn btn-danger btn-sm',
            orientation: 'landscape',
            pageSize: 'A4',
            exportOptions: {
                columns: ':not(.no-export)'
            }
        },
        {
            extend: 'print',
            text: '<i class="fa fa-print"></i> Imprimir',
            className: 'btn btn-primary btn-sm'
        }
    ]
});
```

---

## 🔄 API REST

**Endpoint:** `api/index.php`

### Estrutura de URL

```
/api/{modelo}/{acao}/{id}
```

### Autenticação (JWT)

**Header:**
```
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...
```

**Validação:**
```php
function validarToken() {
    $headers = apache_request_headers();
    
    if (!isset($headers['Authorization'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Token não fornecido']);
        exit;
    }
    
    $token = explode(" ", $headers['Authorization'])[1];
    return Login::checkAuth($token);
}
```

### Exemplo de Requisição

**POST /api/clientes/insert**
```json
{
  "nome": "João da Silva",
  "cpf_cnpj": "12345678900",
  "telefone": "11999999999",
  "email": "joao@email.com"
}
```

**Response:**
```json
{
  "status": "success",
  "message": "Cliente cadastrado com sucesso",
  "id": 1234
}
```

---

## 🎨 Padrões de Código

### PHP (PSR-12)

```php
<?php
namespace Model;

/**
 * Model de Glebas
 * 
 * Gerencia subdivisões de propriedades rurais
 */
class Glebas extends Conect {
    private $_conexao;
    
    public function __construct($sess_usuario) {
        $this->sess_usuario = $sess_usuario;
        $this->_conexao = $this->conecta();
    }
    
    /**
     * Insere nova gleba
     * 
     * @param array $dados Dados do formulário
     * @return int ID da gleba inserida
     * @throws \Exception
     */
    public function insert($dados) {
        // Código...
    }
}
```

**Regras:**
- Classes: `PascalCase`
- Métodos: `camelCase`
- Propriedades privadas: `_underscorePrefixCamelCase`
- Constantes: `UPPER_SNAKE_CASE`
- Indentação: 4 espaços

### JavaScript

```javascript
/**
 * Carrega lista de glebas
 * @param {Object} filtros - Filtros opcionais
 */
function carregarGlebas(filtros = {}) {
    $.ajax({
        url: 'router.php',
        type: 'POST',
        dataType: 'json',
        data: {
            acao: 'listing',
            controller: 'view/clientes/controllerGlebas.php',
            ...filtros
        }
    }).done(function(res) {
        renderizarTabelaGlebas(res.lista);
    }).fail(function(xhr) {
        console.error('Erro ao carregar glebas:', xhr.responseText);
        alertTop('error', 'Erro ao carregar glebas');
    });
}
```

**Regras:**
- Funções: `camelCase`
- Constantes: `UPPER_SNAKE_CASE`
- jQuery objects: prefixo `$` → `$elemento`
- Indentação: 4 espaços

---

## 🐛 Logs e Debugging

### Error Logging (PHP)

```php
try {
    $obj->insert($dados);
} catch (\Exception $e) {
    error_log("Erro em glebas/insert: " . $e->getMessage());
    error_log("Trace: " . $e->getTraceAsString());
    
    http_response_code(500);
    die(json_encode(['error' => $e->getMessage()]));
}
```

### Console Logging (JavaScript)

```javascript
console.log('=== DADOS RECEBIDOS ===');
console.log('Lista de glebas:', res.lista);
console.log('Total:', res.lista.length);
```

### Logs de Sistema

**model/LogsAcesso.php** - Tracking de acessos  
**model/LogsRequisicoes.php** - Performance de requisições

---

## 📋 Checklist para Desenvolvedores

Ao criar nova funcionalidade:

- [ ] Criar migration SQL (se alterar banco)
- [ ] Criar/atualizar Model em `model/`
- [ ] Criar Controller em `view/{modulo}/controller.php`
- [ ] Criar View em `view/{modulo}/index.php`
- [ ] Criar JavaScript em `view/{modulo}/javascript.js`
- [ ] Adicionar rota em `index.php` (se nova tela)
- [ ] Garantir multi-tenant em TODAS as queries
- [ ] Usar prepared statements (NUNCA concatenar SQL)
- [ ] Adicionar try-catch em controllers
- [ ] Logs de erro com `error_log()`
- [ ] Validar dados no backend (não confiar no frontend)
- [ ] Testar com dados de múltiplas empresas
- [ ] Documentar código complexo
- [ ] Seguir PSR-12 (PHP) e padrões de código
- [ ] Criar documentação em `docs_branch/`
- [ ] Commitar com mensagem padrão: `Card: [solus-XXX] Message: ...`

---

**Este documento é essencial para entender a arquitetura técnica do SOLUS.**  
**Consulte sempre antes de modificar o código!**
