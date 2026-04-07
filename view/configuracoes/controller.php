<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\Configuracoes;

try {
    $output = [];
    $_REQ = $GLOBALS['_JSON_BODY'] ?? $_REQUEST; $acao = $_REQ['acao'] ?? '';
    $obj    = new Configuracoes($_SESSION['sess_usuario']);

    switch ($acao) {

        // --- Empresa ---
        case 'get_empresa':
            $output['empresa'] = $obj->getEmpresa();
            break;

        case 'update_empresa':
            $dados = $_REQ;
            $obj->updateEmpresa($dados);
            $output['mensagem'] = 'Dados da empresa atualizados com sucesso';
            break;

        case 'upload_logo':
            if (empty($_FILES['logo'])) {
                throw new \Exception("Nenhum arquivo enviado");
            }
            $caminho = $obj->uploadLogo($_FILES['logo']);
            $output['caminho']  = $caminho;
            $output['mensagem'] = 'Logo atualizada com sucesso';
            break;

        case 'remover_logo':
            $obj->removerLogo();
            $output['mensagem'] = 'Logo removida';
            break;

        // --- Contas bancárias ---
        case 'listing_contas':
            $output['lista'] = $obj->listingContas();
            break;

        case 'get_conta':
            $output['conta'] = $obj->getConta((int) $_REQ['id']);
            break;

        case 'insert_conta':
            $dados = $_REQ;
            $output['id']       = $obj->insertConta($dados);
            $output['mensagem'] = 'Conta cadastrada com sucesso';
            break;

        case 'update_conta':
            $dados = $_REQ;
            $obj->updateConta($dados);
            $output['mensagem'] = 'Conta atualizada com sucesso';
            break;

        case 'delete_conta':
            $obj->deleteConta((int) $_REQ['id']);
            $output['mensagem'] = 'Conta removida';
            break;

        // --- Tokens de API ---
        case 'listing_tokens':
            $output['lista'] = $obj->listingTokens();
            break;

        case 'get_token':
            $output['token'] = $obj->getToken((int) $_REQ['id']);
            break;

        case 'insert_token':
            $dados = $_REQ;
            $output['id']       = $obj->insertToken($dados);
            $output['mensagem'] = 'Token cadastrado com sucesso';
            break;

        case 'update_token':
            $dados = $_REQ;
            $obj->updateToken($dados);
            $output['mensagem'] = 'Token atualizado com sucesso';
            break;

        case 'delete_token':
            $obj->deleteToken((int) $_REQ['id']);
            $output['mensagem'] = 'Token removido';
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => "Ação não reconhecida: $acao"]);
            exit;
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Configuracoes: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
