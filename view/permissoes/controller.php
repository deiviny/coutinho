<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\Permissoes;

try {
    $output = [];
    $_REQ = $GLOBALS['_JSON_BODY'] ?? $_REQUEST;
    $acao = $_REQ['acao'] ?? '';

    // Somente administrador acessa este módulo
    if (($_SESSION['sess_usuario']['perfil'] ?? '') !== 'administrador') {
        http_response_code(403);
        echo json_encode(['error' => 'Acesso restrito a administradores']);
        exit;
    }

    $obj = new Permissoes($_SESSION['sess_usuario']);

    switch ($acao) {
        case 'get_matriz':
            $output['matriz']  = $obj->getMatriz();
            $output['chaves']  = Permissoes::CHAVES;
            $output['perfis']  = Permissoes::PERFIS;
            break;

        case 'salvar':
            $obj->salvar($_REQ['permissoes'] ?? []);
            $output['mensagem'] = 'Permissões salvas com sucesso';
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => "Ação não reconhecida: $acao"]);
            exit;
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Permissões: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
