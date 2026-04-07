<?php
namespace Model;

class Ferramentas extends Conect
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

        $sql = "SELECT f.*,
                       (SELECT u.nome FROM movimentacoes_ferramentas mf
                        JOIN usuarios u ON u.id = mf.id_usuario
                        WHERE mf.id_ferramenta = f.id AND mf.tipo = 'retirada'
                        ORDER BY mf.criado_em DESC LIMIT 1) AS responsavel_atual,
                       (SELECT mf.criado_em FROM movimentacoes_ferramentas mf
                        WHERE mf.id_ferramenta = f.id AND mf.tipo = 'retirada'
                        ORDER BY mf.criado_em DESC LIMIT 1) AS data_retirada,
                       (SELECT mf.previsao_devolucao FROM movimentacoes_ferramentas mf
                        WHERE mf.id_ferramenta = f.id AND mf.tipo = 'retirada'
                        ORDER BY mf.criado_em DESC LIMIT 1) AS previsao_devolucao_atual
                FROM ferramentas f
                WHERE f.id_empresa = ? AND f.excluido = 'n'";

        $params = [$idEmpresa];

        if (!empty($filtros['filtro_nome'])) {
            $sql .= " AND f.nome LIKE ?";
            $params[] = '%' . $filtros['filtro_nome'] . '%';
        }

        if (!empty($filtros['filtro_status'])) {
            $sql .= " AND f.status = ?";
            $params[] = $filtros['filtro_status'];
        }

        $sql .= " ORDER BY f.nome ASC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function get(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT * FROM ferramentas WHERE id = ? AND id_empresa = ? AND excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $ferramenta = $stmt->fetch();

        if (!$ferramenta) {
            throw new \Exception("Ferramenta não encontrada");
        }

        $ferramenta['historico'] = $this->historico($id);

        return $ferramenta;
    }

    public function insert(array $dados): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "INSERT INTO ferramentas (id_empresa, nome, patrimonio, categoria, marca, modelo, estado, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $idEmpresa,
            trim($dados['nome']),
            $dados['patrimonio'] ?: null,
            $dados['categoria']  ?: null,
            $dados['marca']      ?: null,
            $dados['modelo']     ?: null,
            $dados['estado']     ?? 'bom',
            'disponivel',
        ]);

        return (int) $this->_conexao->lastInsertId();
    }

    public function update(array $dados): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $id = (int) $dados['id'];

        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE ferramentas SET nome=?, patrimonio=?, categoria=?, marca=?, modelo=?, estado=?
             WHERE id=? AND id_empresa=?"
        );
        $stmt->execute([
            trim($dados['nome']),
            $dados['patrimonio'] ?: null,
            $dados['categoria']  ?: null,
            $dados['marca']      ?: null,
            $dados['modelo']     ?: null,
            $dados['estado']     ?? 'bom',
            $id, $idEmpresa,
        ]);
    }

    public function delete(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "SELECT id FROM movimentacoes_ferramentas WHERE id_ferramenta = ? AND tipo = 'retirada'
             AND id NOT IN (SELECT id FROM movimentacoes_ferramentas WHERE id_ferramenta = ? AND tipo = 'devolucao')"
        );
        $stmt->execute([$id, $id]);

        $this->_conexao->prepare(
            "UPDATE ferramentas SET excluido = 's' WHERE id = ? AND id_empresa = ?"
        )->execute([$id, $idEmpresa]);
    }

    public function historico(int $idFerramenta): array
    {
        $stmt = $this->_conexao->prepare(
            "SELECT mf.*,
                    ue.nome  AS usuario_executor_nome,
                    ur.nome  AS usuario_registro_nome
             FROM movimentacoes_ferramentas mf
             JOIN usuarios ue ON ue.id = mf.id_usuario
             LEFT JOIN usuarios ur ON ur.id = mf.id_usuario_registro
             WHERE mf.id_ferramenta = ?
             ORDER BY mf.criado_em DESC"
        );
        $stmt->execute([$idFerramenta]);
        return $stmt->fetchAll();
    }

    public function retirar(array $dados): void
    {
        $idEmpresa  = $this->sess_usuario['id_empresa'];
        $idRegistro = $this->sess_usuario['id'];          // quem está no sistema
        $id = (int) $dados['id_ferramenta'];

        // quem realmente pegou — se não informado, é o próprio usuário logado
        $idExecutor = !empty($dados['id_usuario']) ? (int) $dados['id_usuario'] : $idRegistro;

        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare("SELECT status FROM ferramentas WHERE id = ?");
        $stmt->execute([$id]);
        $ferramenta = $stmt->fetch();

        if ($ferramenta['status'] !== 'disponivel') {
            throw new \Exception("Ferramenta não está disponível para retirada");
        }

        $this->_conexao->beginTransaction();
        try {
            $this->_conexao->prepare(
                "UPDATE ferramentas SET status = 'em_uso' WHERE id = ?"
            )->execute([$id]);

            $this->_conexao->prepare(
                "INSERT INTO movimentacoes_ferramentas
                 (id_empresa, id_ferramenta, tipo, id_usuario, id_usuario_registro, id_pedido, previsao_devolucao, observacao)
                 VALUES (?, ?, 'retirada', ?, ?, ?, ?, ?)"
            )->execute([
                $idEmpresa,
                $id,
                $idExecutor,
                $idRegistro,
                $dados['id_pedido']          ?: null,
                $dados['previsao_devolucao'] ?: null,
                $dados['observacao']         ?: null,
            ]);

            $this->_conexao->commit();
        } catch (\Exception $e) {
            $this->_conexao->rollBack();
            throw $e;
        }
    }

    public function devolver(array $dados): void
    {
        $idEmpresa  = $this->sess_usuario['id_empresa'];
        $idRegistro = $this->sess_usuario['id'];
        $id = (int) $dados['id_ferramenta'];

        $idExecutor = !empty($dados['id_usuario']) ? (int) $dados['id_usuario'] : $idRegistro;

        $this->_verificaPosse($id, $idEmpresa);

        $this->_conexao->beginTransaction();
        try {
            $novoStatus = !empty($dados['registro_dano']) ? 'manutencao' : 'disponivel';

            $this->_conexao->prepare(
                "UPDATE ferramentas SET status = ? WHERE id = ?"
            )->execute([$novoStatus, $id]);

            $this->_conexao->prepare(
                "INSERT INTO movimentacoes_ferramentas
                 (id_empresa, id_ferramenta, tipo, id_usuario, id_usuario_registro, registro_dano, observacao)
                 VALUES (?, ?, 'devolucao', ?, ?, ?, ?)"
            )->execute([
                $idEmpresa,
                $id,
                $idExecutor,
                $idRegistro,
                $dados['registro_dano'] ?: null,
                $dados['observacao']    ?: null,
            ]);

            $this->_conexao->commit();
        } catch (\Exception $e) {
            $this->_conexao->rollBack();
            throw $e;
        }
    }

    private function _verificaPosse(int $id, int $idEmpresa): void
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id FROM ferramentas WHERE id = ? AND id_empresa = ? AND excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        if (!$stmt->fetch()) {
            throw new \Exception("Ferramenta não encontrada");
        }
    }
}
