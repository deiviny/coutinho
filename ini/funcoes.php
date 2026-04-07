<?php

/**
 * Retorna o id_empresa com base no host atual (multi-tenant).
 */
function dicionario(): int
{
    $dicionario = json_decode(file_get_contents(__DIR__ . '/dicionario.json'), true);
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $dicionario[$host] ?? 1;
}

/**
 * Remove tudo que não for dígito de uma string.
 */
function soNumero(string $valor): string
{
    return preg_replace('/\D/', '', $valor);
}

/**
 * Formata valor monetário para exibição (ex: 1500.50 → "1.500,50").
 */
function formataMoeda(float $valor): string
{
    return number_format($valor, 2, ',', '.');
}

/**
 * Formata data do banco (YYYY-MM-DD) para exibição (DD/MM/YYYY).
 */
function formataData(string $data): string
{
    if (empty($data) || $data === '0000-00-00') {
        return '';
    }
    return date('d/m/Y', strtotime($data));
}

/**
 * Converte data do formulário (DD/MM/YYYY) para o banco (YYYY-MM-DD).
 */
function dataParaBanco(string $data): string
{
    if (empty($data)) {
        return '';
    }
    $partes = explode('/', $data);
    if (count($partes) !== 3) {
        return $data;
    }
    return $partes[2] . '-' . $partes[1] . '-' . $partes[0];
}
