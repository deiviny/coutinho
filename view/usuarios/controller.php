<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\Usuarios;
use Model\Permissoes;

try {
    $output = [];
    $_REQ = $GLOBALS['_JSON_BODY'] ?? $_REQUEST; $acao = $_REQ['acao'] ?? '';
    $obj    = new Usuarios($_SESSION['sess_usuario']);

    switch ($acao) {
        case 'listing':
            $output['lista'] = $obj->listing($_REQUEST);
            break;

        case 'get':
            $output['usuario'] = $obj->get((int) $_REQ['id']);
            break;

        case 'insert':
            Permissoes::exige($_SESSION['sess_usuario'], 'usuarios.crud');
            $dados = $_REQ;
            $output['id']       = $obj->insert($dados);
            $output['mensagem'] = 'Usuário cadastrado com sucesso';
            break;

        case 'update':
            Permissoes::exige($_SESSION['sess_usuario'], 'usuarios.crud');
            $dados = $_REQ;
            $obj->update($dados);
            $output['mensagem'] = 'Usuário atualizado com sucesso';
            break;

        case 'delete':
            Permissoes::exige($_SESSION['sess_usuario'], 'usuarios.crud');
            $obj->delete((int) $_REQ['id']);
            $output['mensagem'] = 'Usuário excluído com sucesso';
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => "Ação não reconhecida: $acao"]);
            exit;
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Usuarios: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
