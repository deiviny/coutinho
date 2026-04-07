<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

define('SERVER', $_ENV['SERVER']);
define('PORTA',  $_ENV['PORTA']  ?? '3306');
define('USER',   $_ENV['USER']);
define('PASS',   $_ENV['PASS']);
define('BANCO',  $_ENV['BANCO']);
define('CACHE_HTML_ATIVO', ($_ENV['CACHE_HTML_ATIVO'] ?? 'false') === 'true');
