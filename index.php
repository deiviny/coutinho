<?php
session_start();

require_once __DIR__ . '/model/Init.php';
require_once __DIR__ . '/ini/funcoes.php';

// Redireciona para login se não autenticado
if (!isset($_SESSION['sess_usuario'])) {
    header('Location: /view/login/index.php');
    exit;
}

$tela = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['tela'] ?? 'inicio');
$viewPath = __DIR__ . "/view/{$tela}/index.php";

if (!file_exists($viewPath)) {
    $tela = 'inicio';
    $viewPath = __DIR__ . "/view/inicio/index.php";
}

// Cache HTML (desativado por padrão em desenvolvimento)
if (CACHE_HTML_ATIVO) {
    $userId    = $_SESSION['sess_usuario']['id'];
    $cacheKey  = md5($tela . '_' . $userId);
    $cacheFile = __DIR__ . "/cache/{$cacheKey}.html";

    if (file_exists($cacheFile) && !isset($_GET['nocache'])) {
        if ((time() - filemtime($cacheFile)) < 300) {
            readfile($cacheFile);
            exit;
        }
    }

    ob_start();
    require $viewPath;
    $html = ob_get_clean();

    file_put_contents($cacheFile, $html);
    echo $html;
    exit;
}

require $viewPath;
