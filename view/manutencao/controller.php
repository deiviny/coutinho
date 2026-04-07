<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\OrdensManutencao;
use Model\Clientes;
use Model\Usuarios;
use Model\Pedidos;
use Model\Configuracoes;
use Model\Permissoes;

try {
    $output = [];
    $_REQ = $GLOBALS['_JSON_BODY'] ?? $_REQUEST; $acao = $_REQ['acao'] ?? '';
    $obj = new OrdensManutencao($_SESSION['sess_usuario']);

    switch ($acao) {
        case 'listing':
            $output['lista'] = $obj->listing($_REQUEST);
            break;

        case 'get':
            $output['ordem'] = $obj->get((int) $_REQ['id']);
            break;

        case 'insert':
            Permissoes::exige($_SESSION['sess_usuario'], 'manutencao.criar_editar');
            $output['id']       = $obj->insert($_REQ);
            $output['mensagem'] = 'Ordem de manutenção aberta com sucesso';
            break;

        case 'update':
            Permissoes::exige($_SESSION['sess_usuario'], 'manutencao.criar_editar');
            $obj->update($_REQ);
            $output['mensagem'] = 'Ordem atualizada com sucesso';
            break;

        case 'encerrar':
            Permissoes::exige($_SESSION['sess_usuario'], 'manutencao.encerrar');
            $obj->encerrar((int) $_REQ['id']);
            $output['mensagem'] = 'Ordem encerrada com sucesso';
            break;

        case 'delete':
            Permissoes::exige($_SESSION['sess_usuario'], 'manutencao.criar_editar');
            $obj->delete((int) $_REQ['id']);
            $output['mensagem'] = 'Ordem excluída com sucesso';
            break;

        case 'gerar_pdf':
            require_once $_SESSION['dir'] . '/view/manutencao/pdf.php';
            gerarManutencaoPdf((int) $_REQ['id'], $_SESSION['sess_usuario']);
            exit;

        case 'clientes':
            $cli = new Clientes($_SESSION['sess_usuario']);
            $output['lista'] = $cli->listing([]);
            break;

        case 'usuarios':
            $usr = new Usuarios($_SESSION['sess_usuario']);
            $output['lista'] = $usr->listing([]);
            break;

        case 'pedidos':
            $ped = new Pedidos($_SESSION['sess_usuario']);
            $output['lista'] = $ped->listing([]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => "Ação não reconhecida: $acao"]);
            exit;
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Manutenção: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
