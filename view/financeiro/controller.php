<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\Financeiro;
use Model\Permissoes;

try {
    $output = [];
    $_REQ = $GLOBALS['_JSON_BODY'] ?? $_REQUEST; $acao = $_REQ['acao'] ?? '';
    $obj = new Financeiro($_SESSION['sess_usuario']);

    switch ($acao) {

        case 'resumo':
            $output = $obj->resumo();
            break;

        case 'listing':
            $output['lista'] = $obj->listing($_REQUEST);
            break;

        case 'get':
            $output['lancamento'] = $obj->get((int) $_REQ['id']);
            break;

        case 'insert':
            Permissoes::exige($_SESSION['sess_usuario'], 'financeiro.lancar');
            $output['id']       = $obj->insert($_REQ);
            $output['mensagem'] = 'Lançamento criado com sucesso';
            break;

        case 'update':
            Permissoes::exige($_SESSION['sess_usuario'], 'financeiro.lancar');
            $obj->update($_REQ);
            $output['mensagem'] = 'Lançamento atualizado com sucesso';
            break;

        case 'baixar':
            Permissoes::exige($_SESSION['sess_usuario'], 'financeiro.baixar');
            $obj->baixar((int) $_REQ['id'], $_REQ['data_pagamento'] ?? '');
            $output['mensagem'] = 'Lançamento baixado com sucesso';
            break;

        case 'cancelar':
            Permissoes::exige($_SESSION['sess_usuario'], 'financeiro.lancar');
            $obj->cancelar((int) $_REQ['id']);
            $output['mensagem'] = 'Lançamento cancelado';
            break;

        case 'delete':
            Permissoes::exige($_SESSION['sess_usuario'], 'financeiro.lancar');
            $obj->delete((int) $_REQ['id']);
            $output['mensagem'] = 'Lançamento excluído';
            break;

        case 'fluxo':
            $output['dados'] = $obj->fluxo($_REQUEST);
            break;

        case 'categorias':
            $output['lista'] = $obj->categorias($_REQ['tipo'] ?? '');
            break;

        case 'inserir_categoria':
            Permissoes::exige($_SESSION['sess_usuario'], 'financeiro.lancar');
            $output['id']       = $obj->inserirCategoria($_REQ['nome'], $_REQ['tipo'] ?? 'ambos');
            $output['mensagem'] = 'Categoria criada';
            break;

        case 'clientes':
            $output['lista'] = $obj->listingClientes();
            break;

        case 'fornecedores':
            $output['lista'] = $obj->listingFornecedores();
            break;

        case 'pedidos':
            $output['lista'] = $obj->listingPedidos();
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => "Ação não reconhecida: $acao"]);
            exit;
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Financeiro: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
