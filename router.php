<?php
session_start();

if (!isset($_SESSION['sess_usuario'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autenticado']);
    exit;
}

$controller  = $_REQUEST['controller'] ?? '';
$GLOBALS['_JSON_BODY'] = null;

// Quando a requisição é JSON (contentType: application/json),
// $_REQUEST não é populado — lê controller e body do JSON
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== false) {
    $rawBody = file_get_contents('php://input');
    $jsonBody = json_decode($rawBody, true);

    if (is_array($jsonBody)) {
        $GLOBALS['_JSON_BODY'] = $jsonBody;         // disponível nos controllers
        if (empty($controller)) {
            $controller = $jsonBody['controller'] ?? '';
        }
    }
}

// Bloqueia path traversal
$controller = str_replace(['../', '..\\', '..'], '', $controller);

if (empty($controller) || !preg_match('#^view/[a-zA-Z0-9_/]+/controller[a-zA-Z0-9_]*\.php$#', $controller)) {
    http_response_code(400);
    echo json_encode(['error' => 'Controller inválido']);
    exit;
}

$caminho = __DIR__ . '/' . $controller;

if (!file_exists($caminho)) {
    http_response_code(404);
    echo json_encode(['error' => 'Controller não encontrado']);
    exit;
}

require_once $caminho;
