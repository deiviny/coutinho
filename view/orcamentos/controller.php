<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\Orcamentos;
use Model\Clientes;
use Model\Configuracoes;
use Model\Permissoes;

try {
    $output = [];
    $_REQ = $GLOBALS['_JSON_BODY'] ?? $_REQUEST; $acao = $_REQ['acao'] ?? '';
    $obj    = new Orcamentos($_SESSION['sess_usuario']);

    switch ($acao) {
        case 'listing':
            $output['lista'] = $obj->listing($_REQUEST);
            break;

        case 'get':
            $output['orcamento'] = $obj->get((int) $_REQ['id']);
            break;

        case 'insert':
            Permissoes::exige($_SESSION['sess_usuario'], 'orcamentos.criar_editar');
            $dados = $_REQ;
            $output['id']       = $obj->insert($dados);
            $output['mensagem'] = 'Orçamento criado com sucesso';
            break;

        case 'update':
            Permissoes::exige($_SESSION['sess_usuario'], 'orcamentos.criar_editar');
            $dados = $_REQ;
            $obj->update($dados);
            $output['mensagem'] = 'Orçamento atualizado com sucesso';
            break;

        case 'status':
            Permissoes::exige($_SESSION['sess_usuario'], 'orcamentos.aprovar');
            $obj->atualizarStatus((int) $_REQ['id'], $_REQ['status']);
            $output['mensagem'] = 'Status atualizado';
            break;

        case 'delete':
            Permissoes::exige($_SESSION['sess_usuario'], 'orcamentos.excluir');
            $obj->delete((int) $_REQ['id']);
            $output['mensagem'] = 'Orçamento excluído com sucesso';
            break;

        case 'converter_pedido':
            Permissoes::exige($_SESSION['sess_usuario'], 'orcamentos.converter');
            $idPedido = $obj->converterEmPedido((int) $_REQ['id']);
            $output['id_pedido'] = $idPedido;
            $output['mensagem']  = 'Pedido criado com sucesso!';
            break;

        case 'gerar_pdf':
            require_once $_SESSION['dir'] . '/view/orcamentos/pdf.php';
            gerarOrcamentoPdf((int) $_REQ['id'], $_SESSION['sess_usuario']);
            exit;

        case 'clientes':
            $cli = new Clientes($_SESSION['sess_usuario']);
            $output['lista'] = $cli->listing([]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => "Ação não reconhecida: $acao"]);
            exit;
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Orcamentos: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
