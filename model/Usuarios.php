<?php
namespace Model;

class Usuarios extends Conect
{
    private $_conexao;

    public function __construct(array $sess_usuario)
    {
        $this->sess_usuario = $sess_usuario;
        $this->_conexao = $this->conecta();
    }

    public function listing(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT id, nome, cpf, email, telefone, cargo, perfil, status
                FROM usuarios
                WHERE id_empresa = ? AND excluido = 'n'";

        $params = [$idEmpresa];

        if (!empty($filtros['filtro_nome'])) {
            $sql .= " AND nome LIKE ?";
            $params[] = '%' . $filtros['filtro_nome'] . '%';
        }

        if (!empty($filtros['filtro_perfil'])) {
            $sql .= " AND perfil = ?";
            $params[] = $filtros['filtro_perfil'];
        }

        $sql .= " ORDER BY nome ASC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function get(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT id, nome, cpf, email, telefone, cargo, perfil, status
             FROM usuarios WHERE id = ? AND id_empresa = ? AND excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            throw new \Exception("Usuário não encontrado");
        }

        return $usuario;
    }

    public function insert(array $dados): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        if (empty($dados['senha'])) {
            throw new \Exception("Senha é obrigatória");
        }

        $this->_verificarEmailUnico($dados['email'], $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "INSERT INTO usuarios (id_empresa, nome, cpf, email, senha, telefone, cargo, perfil, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $idEmpresa,
            trim($dados['nome']),
            $dados['cpf']      ?? null,
            trim($dados['email']),
            password_hash($dados['senha'], PASSWORD_BCRYPT),
            $dados['telefone'] ?? null,
            $dados['cargo']    ?? null,
            $dados['perfil']   ?? 'vendedor',
            $dados['status']   ?? 'ativo',
        ]);

        return (int) $this->_conexao->lastInsertId();
    }

    public function update(array $dados): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $id = (int) $dados['id'];

        $this->_verificaPosse($id, $idEmpresa);
        $this->_verificarEmailUnico($dados['email'], $idEmpresa, $id);

        if (!empty($dados['senha'])) {
            $stmt = $this->_conexao->prepare(
                "UPDATE usuarios SET nome=?, cpf=?, email=?, senha=?, telefone=?, cargo=?, perfil=?, status=?
                 WHERE id=? AND id_empresa=?"
            );
            $stmt->execute([
                trim($dados['nome']),
                $dados['cpf']      ?? null,
                trim($dados['email']),
                password_hash($dados['senha'], PASSWORD_BCRYPT),
                $dados['telefone'] ?? null,
                $dados['cargo']    ?? null,
                $dados['perfil']   ?? 'vendedor',
                $dados['status']   ?? 'ativo',
                $id,
                $idEmpresa,
            ]);
        } else {
            $stmt = $this->_conexao->prepare(
                "UPDATE usuarios SET nome=?, cpf=?, email=?, telefone=?, cargo=?, perfil=?, status=?
                 WHERE id=? AND id_empresa=?"
            );
            $stmt->execute([
                trim($dados['nome']),
                $dados['cpf']      ?? null,
                trim($dados['email']),
                $dados['telefone'] ?? null,
                $dados['cargo']    ?? null,
                $dados['perfil']   ?? 'vendedor',
                $dados['status']   ?? 'ativo',
                $id,
                $idEmpresa,
            ]);
        }
    }

    public function delete(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        // Não permite excluir o próprio usuário logado
        if ($id === (int) $this->sess_usuario['id']) {
            throw new \Exception("Você não pode excluir seu próprio usuário");
        }

        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE usuarios SET excluido = 's' WHERE id = ? AND id_empresa = ?"
        );
        $stmt->execute([$id, $idEmpresa]);
    }

    private function _verificarEmailUnico(string $email, int $idEmpresa, int $excluirId = 0): void
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id FROM usuarios WHERE email = ? AND id_empresa = ? AND excluido = 'n' AND id != ?"
        );
        $stmt->execute([$email, $idEmpresa, $excluirId]);
        if ($stmt->fetch()) {
            throw new \Exception("Este e-mail já está cadastrado");
        }
    }

    private function _verificaPosse(int $id, int $idEmpresa): void
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id FROM usuarios WHERE id = ? AND id_empresa = ? AND excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        if (!$stmt->fetch()) {
            throw new \Exception("Usuário não encontrado");
        }
    }
}
