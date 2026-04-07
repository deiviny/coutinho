<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\Ferramentas;
use Model\Usuarios;
use Model\Permissoes;

try {
    $output = [];
    $_REQ = $GLOBALS['_JSON_BODY'] ?? $_REQUEST; $acao = $_REQ['acao'] ?? '';
    $obj    = new Ferramentas($_SESSION['sess_usuario']);

    switch ($acao) {
        case 'listing':
            $output['lista'] = $obj->listing($_REQUEST);
            break;

        case 'get':
            $output['ferramenta'] = $obj->get((int) $_REQ['id']);
            break;

        case 'insert':
            $dados = $_REQ;
            $output['id']       = $obj->insert($dados);
            $output['mensagem'] = 'Ferramenta cadastrada com sucesso';
            break;

        case 'update':
            $dados = $_REQ;
            $obj->update($dados);
            $output['mensagem'] = 'Ferramenta atualizada com sucesso';
            break;

        case 'delete':
            $obj->delete((int) $_REQ['id']);
            $output['mensagem'] = 'Ferramenta excluída com sucesso';
            break;

        case 'retirar':
            Permissoes::exige($_SESSION['sess_usuario'], 'ferramentas.mov');
            $dados = $_REQ;
            $obj->retirar($dados);
            $output['mensagem'] = 'Retirada registrada com sucesso';
            break;

        case 'devolver':
            Permissoes::exige($_SESSION['sess_usuario'], 'ferramentas.mov');
            $dados = $_REQ;
            $obj->devolver($dados);
            $output['mensagem'] = 'Devolução registrada com sucesso';
            break;

        case 'historico':
            $output['lista'] = $obj->historico((int) $_REQ['id']);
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
    error_log("Erro no controller Ferramentas: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
