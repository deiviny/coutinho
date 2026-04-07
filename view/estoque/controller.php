<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\Estoque;
use Model\Usuarios;
use Model\Permissoes;

try {
    $output = [];
    $_REQ = $GLOBALS['_JSON_BODY'] ?? $_REQUEST; $acao = $_REQ['acao'] ?? '';
    $obj    = new Estoque($_SESSION['sess_usuario']);

    switch ($acao) {
        case 'listing':
            $output['lista'] = $obj->listingProdutos($_REQUEST);
            break;

        case 'get':
            $output['produto'] = $obj->getProduto((int) $_REQ['id']);
            break;

        case 'insert':
            $dados = $_REQ;
            $output['id']       = $obj->insertProduto($dados);
            $output['mensagem'] = 'Produto cadastrado com sucesso';
            break;

        case 'update':
            $dados = $_REQ;
            $obj->updateProduto($dados);
            $output['mensagem'] = 'Produto atualizado com sucesso';
            break;

        case 'delete':
            $obj->deleteProduto((int) $_REQ['id']);
            $output['mensagem'] = 'Produto excluído com sucesso';
            break;

        case 'categorias':
            $output['lista'] = $obj->listingCategorias();
            break;

        case 'unidades':
            $output['lista'] = $obj->listingUnidades();
            break;

        case 'inserir_categoria':
            $output['id']       = $obj->inserirCategoria($_REQ['nome']);
            $output['mensagem'] = 'Categoria criada com sucesso';
            break;

        case 'listing_movimentacoes':
            $output['lista'] = $obj->listingMovimentacoes($_REQUEST);
            break;

        case 'get_movimentacao':
            $output['movimentacao'] = $obj->getMovimentacao((int) $_REQ['id']);
            break;

        case 'registrar_movimentacao':
            Permissoes::exige($_SESSION['sess_usuario'], 'estoque.movimentar');
            $dados = $_REQ;
            $output['id']       = $obj->registrarMovimentacao($dados);
            $output['mensagem'] = 'Movimentação registrada com sucesso';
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
    error_log("Erro no controller Estoque: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
