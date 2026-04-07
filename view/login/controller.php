<?php
session_start();

include_once $_SERVER['DOCUMENT_ROOT'] . '/model/Init.php';
include_once $_SERVER['DOCUMENT_ROOT'] . '/vendor/autoload.php';

use Model\Login;

try {
    $acao   = $_REQUEST['acao'] ?? '';
    $output = [];

    switch ($acao) {
        case 'entrar':
            $email = trim($_POST['email'] ?? '');
            $senha = $_POST['senha'] ?? '';

            if (empty($email) || empty($senha)) {
                http_response_code(422);
                echo json_encode(['error' => 'E-mail e senha são obrigatórios']);
                exit;
            }

            $loginModel = new Login();
            $usuario    = $loginModel->autenticar($email, $senha);

            if (!$usuario) {
                http_response_code(401);
                echo json_encode(['error' => 'E-mail ou senha inválidos']);
                exit;
            }

            $_SESSION['sess_usuario'] = $usuario;
            $_SESSION['dir']          = $_SERVER['DOCUMENT_ROOT'];

            $output['redirect'] = '/index.php?tela=inicio';
            break;

        case 'sair':
            session_destroy();
            $output['redirect'] = '/view/login/index.php';
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => "Ação não reconhecida: $acao"]);
            exit;
    }

    echo json_encode($output);
} catch (Exception $e) {
    error_log("Erro no controller Login: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
