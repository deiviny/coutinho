<?php
namespace Model;

class Login extends Conect
{
    private $_conexao;

    public function __construct()
    {
        $this->_conexao = $this->conecta();
    }

    /**
     * Autentica usuário pelo e-mail e senha.
     *
     * @param string $email
     * @param string $senha
     * @return array|false Dados do usuário ou false se inválido
     */
    public function autenticar(string $email, string $senha)
    {
        $sql = "SELECT u.id, u.nome, u.email, u.senha, u.cargo, u.perfil, u.id_empresa, u.status
                FROM usuarios u
                WHERE u.email = ?
                  AND u.status = 'ativo'
                  AND u.excluido = 'n'
                LIMIT 1";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            return false;
        }

        if (!password_verify($senha, $usuario['senha'])) {
            return false;
        }

        // Não retornar a senha na sessão
        unset($usuario['senha']);

        return $usuario;
    }
}
