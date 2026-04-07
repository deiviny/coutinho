<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\Compras;
use Model\Permissoes;

try {
    $output = [];
    $_REQ = $GLOBALS['_JSON_BODY'] ?? $_REQUEST; $acao = $_REQ['acao'] ?? '';
    $obj = new Compras($_SESSION['sess_usuario']);

    switch ($acao) {

        // -- Ordens de Compra --
        case 'listing':
            $output['lista'] = $obj->listing($_REQUEST);
            break;

        case 'get':
            $output['ordem'] = $obj->get((int) $_REQ['id']);
            break;

        case 'insert':
            Permissoes::exige($_SESSION['sess_usuario'], 'compras.criar_editar');
            $output['id']       = $obj->insert($_REQ);
            $output['mensagem'] = 'Ordem de compra criada com sucesso';
            break;

        case 'update':
            Permissoes::exige($_SESSION['sess_usuario'], 'compras.criar_editar');
            $obj->update($_REQ);
            $output['mensagem'] = 'Ordem atualizada com sucesso';
            break;

        case 'enviar':
            Permissoes::exige($_SESSION['sess_usuario'], 'compras.criar_editar');
            $obj->enviar((int) $_REQ['id']);
            $output['mensagem'] = 'Ordem enviada ao fornecedor';
            break;

        case 'receber':
            Permissoes::exige($_SESSION['sess_usuario'], 'compras.receber');
            $obj->receber($_REQ);
            $output['mensagem'] = 'Recebimento registrado e estoque atualizado';
            break;

        case 'cancelar':
            Permissoes::exige($_SESSION['sess_usuario'], 'compras.criar_editar');
            $obj->cancelar((int) $_REQ['id']);
            $output['mensagem'] = 'Ordem cancelada';
            break;

        case 'delete':
            Permissoes::exige($_SESSION['sess_usuario'], 'compras.criar_editar');
            $obj->delete((int) $_REQ['id']);
            $output['mensagem'] = 'Ordem excluída com sucesso';
            break;

        // -- Fornecedores --
        case 'listing_fornecedores':
            $output['lista'] = $obj->listingFornecedores($_REQUEST);
            break;

        case 'get_fornecedor':
            $output['fornecedor'] = $obj->getFornecedor((int) $_REQ['id']);
            break;

        case 'insert_fornecedor':
            Permissoes::exige($_SESSION['sess_usuario'], 'compras.criar_editar');
            $output['id']       = $obj->insertFornecedor($_REQ);
            $output['mensagem'] = 'Fornecedor cadastrado com sucesso';
            break;

        case 'update_fornecedor':
            Permissoes::exige($_SESSION['sess_usuario'], 'compras.criar_editar');
            $obj->updateFornecedor($_REQ);
            $output['mensagem'] = 'Fornecedor atualizado com sucesso';
            break;

        case 'delete_fornecedor':
            Permissoes::exige($_SESSION['sess_usuario'], 'compras.criar_editar');
            $obj->deleteFornecedor((int) $_REQ['id']);
            $output['mensagem'] = 'Fornecedor excluído com sucesso';
            break;

        // -- Auxiliares --
        case 'produtos':
            $output['lista'] = $obj->listingProdutos();
            break;

        case 'fornecedores_select':
            $output['lista'] = $obj->listingFornecedores([]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => "Ação não reconhecida: $acao"]);
            exit;
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Compras: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
