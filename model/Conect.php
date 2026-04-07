<?php
namespace Model;

class Conect
{
    protected $sess_usuario;

    protected function conecta(): \PDO
    {
        try {
            $dsn = "mysql:host=" . SERVER . ";port=" . PORTA . ";dbname=" . BANCO . ";charset=utf8mb4";

            $pdo = new \PDO($dsn, USER, PASS, [
                \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES   => false,
            ]);

            return $pdo;
        } catch (\PDOException $e) {
            error_log("Erro de conexão PDO: " . $e->getMessage());
            throw new \Exception("Erro ao conectar ao banco de dados");
        }
    }
}
