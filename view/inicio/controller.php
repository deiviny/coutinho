<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\Dashboard;

try {
    $output = [];
    $acao   = $_REQUEST['acao'] ?? '';
    $obj    = new Dashboard($_SESSION['sess_usuario']);

    switch ($acao) {
        case 'resumo':
            $output = $obj->resumo();
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => "Ação não reconhecida: $acao"]);
            exit;
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Dashboard: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
