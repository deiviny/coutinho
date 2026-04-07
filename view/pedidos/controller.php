<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\Pedidos;
use Model\Usuarios;
use Model\Permissoes;

try {
    $output = [];
    $_REQ = $GLOBALS['_JSON_BODY'] ?? $_REQUEST; $acao = $_REQ['acao'] ?? '';
    $obj    = new Pedidos($_SESSION['sess_usuario']);

    switch ($acao) {
        case 'listing':
            $output['lista'] = $obj->listing($_REQUEST);
            break;

        case 'get':
            $output['pedido'] = $obj->get((int) $_REQ['id']);
            break;

        case 'update':
            $dados = $_REQ;
            $obj->update($dados);
            $output['mensagem'] = 'Pedido atualizado com sucesso';
            break;

        case 'avancar':
            Permissoes::exige($_SESSION['sess_usuario'], 'pedidos.avancar');
            $proximo = $obj->avancarEtapa((int) $_REQ['id']);
            $output['status']   = $proximo;
            $output['mensagem'] = 'Pedido avançado para: ' . $proximo;
            break;

        case 'status':
            Permissoes::exige($_SESSION['sess_usuario'], 'pedidos.avancar');
            $obj->atualizarStatus((int) $_REQ['id'], $_REQ['status']);
            $output['mensagem'] = 'Status atualizado';
            break;

        case 'cancelar':
            Permissoes::exige($_SESSION['sess_usuario'], 'pedidos.cancelar');
            $obj->cancelar((int) $_REQ['id']);
            $output['mensagem'] = 'Pedido cancelado';
            break;

        case 'usuarios':
            $usr = new Usuarios($_SESSION['sess_usuario']);
            $output['lista'] = $usr->listing([]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => "Ação não reconhecida: $acao"]);
            exit;
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Pedidos: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
