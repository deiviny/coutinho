<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

include_once $_SESSION['dir'] . '/model/Init.php';
include_once $_SESSION['dir'] . '/vendor/autoload.php';

use Model\Relatorios;

try {
    $output = [];
    $_REQ = $GLOBALS['_JSON_BODY'] ?? $_REQUEST;
    $acao = $_REQ['acao'] ?? '';
    $obj  = new Relatorios($_SESSION['sess_usuario']);

    switch ($acao) {
        case 'estoque_atual':
            $output['lista'] = $obj->estoqueAtual($_REQ);
            break;

        case 'movimentacoes':
            $output['lista'] = $obj->movimentacoes($_REQ);
            break;

        case 'ferramentas_em_uso':
            $output['lista'] = $obj->ferramentasEmUso();
            break;

        case 'custo_pedido':
            $output['lista'] = $obj->custoPorPedido($_REQ);
            break;

        case 'materiais_manutencao':
            $output['lista'] = $obj->materiaisManutencao($_REQ);
            break;

        case 'categorias':
            $output['lista'] = $obj->categorias();
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => "Ação não reconhecida: $acao"]);
            exit;
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Relatórios: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
