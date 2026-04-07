<?php
namespace Model;

class Clientes extends Conect
{
    private $_conexao;

    public function __construct(array $sess_usuario)
    {
        $this->sess_usuario = $sess_usuario;
        $this->_conexao = $this->conecta();
    }

    // ----------------------------------------------------------------
    // LISTING
    // ----------------------------------------------------------------

    public function listing(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT c.id, c.nome, c.tipo, c.cpf_cnpj, c.email, c.whatsapp,
                       c.criado_em,
                       (SELECT COUNT(*) FROM pedidos p
                        WHERE p.id_cliente = c.id AND p.excluido = 'n') AS total_pedidos
                FROM clientes c
                WHERE c.id_empresa = ?
                  AND c.excluido = 'n'";

        $params = [$idEmpresa];

        if (!empty($filtros['filtro_nome'])) {
            $sql .= " AND c.nome LIKE ?";
            $params[] = '%' . $filtros['filtro_nome'] . '%';
        }

        if (!empty($filtros['filtro_tipo'])) {
            $sql .= " AND c.tipo = ?";
            $params[] = $filtros['filtro_tipo'];
        }

        $sql .= " ORDER BY c.nome ASC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // GET (com telefones e endereços)
    // ----------------------------------------------------------------

    public function get(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT * FROM clientes WHERE id = ? AND id_empresa = ? AND excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $cliente = $stmt->fetch();

        if (!$cliente) {
            throw new \Exception("Cliente não encontrado");
        }

        $cliente['telefones'] = $this->_getTelefones($id);
        $cliente['enderecos'] = $this->_getEnderecos($id);

        return $cliente;
    }

    // ----------------------------------------------------------------
    // INSERT
    // ----------------------------------------------------------------

    public function insert(array $dados): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $this->_conexao->beginTransaction();
        try {
            $stmt = $this->_conexao->prepare(
                "INSERT INTO clientes (id_empresa, nome, tipo, cpf_cnpj, email, whatsapp, observacoes)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $idEmpresa,
                trim($dados['nome']),
                $dados['tipo']     ?? 'pf',
                $dados['cpf_cnpj'] ?? null,
                $dados['email']    ?? null,
                $dados['whatsapp'] ?? null,
                $dados['observacoes'] ?? null,
            ]);

            $idCliente = (int) $this->_conexao->lastInsertId();

            $this->_salvarTelefones($idCliente, $dados['telefones'] ?? []);
            $this->_salvarEnderecos($idCliente, $dados['enderecos'] ?? []);

            $this->_conexao->commit();
            return $idCliente;
        } catch (\Exception $e) {
            $this->_conexao->rollBack();
            throw $e;
        }
    }

    // ----------------------------------------------------------------
    // UPDATE
    // ----------------------------------------------------------------

    public function update(array $dados): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $id = (int) $dados['id'];

        $this->_verificaPosse($id, $idEmpresa);

        $this->_conexao->beginTransaction();
        try {
            $stmt = $this->_conexao->prepare(
                "UPDATE clientes
                 SET nome = ?, tipo = ?, cpf_cnpj = ?, email = ?, whatsapp = ?, observacoes = ?
                 WHERE id = ? AND id_empresa = ?"
            );
            $stmt->execute([
                trim($dados['nome']),
                $dados['tipo']        ?? 'pf',
                $dados['cpf_cnpj']    ?? null,
                $dados['email']       ?? null,
                $dados['whatsapp']    ?? null,
                $dados['observacoes'] ?? null,
                $id,
                $idEmpresa,
            ]);

            // Recriar telefones e endereços
            $this->_conexao->prepare("DELETE FROM clientes_telefones WHERE id_cliente = ?")->execute([$id]);
            $this->_conexao->prepare("DELETE FROM clientes_enderecos WHERE id_cliente = ?")->execute([$id]);

            $this->_salvarTelefones($id, $dados['telefones'] ?? []);
            $this->_salvarEnderecos($id, $dados['enderecos'] ?? []);

            $this->_conexao->commit();
        } catch (\Exception $e) {
            $this->_conexao->rollBack();
            throw $e;
        }
    }

    // ----------------------------------------------------------------
    // DELETE (soft)
    // ----------------------------------------------------------------

    public function delete(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE clientes SET excluido = 's' WHERE id = ? AND id_empresa = ?"
        );
        $stmt->execute([$id, $idEmpresa]);
    }

    // ----------------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------------

    private function _getTelefones(int $idCliente): array
    {
        $stmt = $this->_conexao->prepare(
            "SELECT * FROM clientes_telefones WHERE id_cliente = ? ORDER BY id"
        );
        $stmt->execute([$idCliente]);
        return $stmt->fetchAll();
    }

    private function _getEnderecos(int $idCliente): array
    {
        $stmt = $this->_conexao->prepare(
            "SELECT * FROM clientes_enderecos WHERE id_cliente = ? ORDER BY principal DESC, id"
        );
        $stmt->execute([$idCliente]);
        return $stmt->fetchAll();
    }

    private function _salvarTelefones(int $idCliente, array $telefones): void
    {
        $stmt = $this->_conexao->prepare(
            "INSERT INTO clientes_telefones (id_cliente, numero, tipo) VALUES (?, ?, ?)"
        );
        foreach ($telefones as $tel) {
            $numero = trim($tel['numero'] ?? '');
            if ($numero === '') {
                continue;
            }
            $stmt->execute([$idCliente, $numero, $tel['tipo'] ?? 'celular']);
        }
    }

    private function _salvarEnderecos(int $idCliente, array $enderecos): void
    {
        $stmt = $this->_conexao->prepare(
            "INSERT INTO clientes_enderecos
             (id_cliente, logradouro, numero, complemento, bairro, cidade, estado, cep, principal)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($enderecos as $i => $end) {
            $logradouro = trim($end['logradouro'] ?? '');
            if ($logradouro === '') {
                continue;
            }
            $stmt->execute([
                $idCliente,
                $logradouro,
                $end['numero']      ?? null,
                $end['complemento'] ?? null,
                $end['bairro']      ?? null,
                $end['cidade']      ?? null,
                $end['estado']      ?? null,
                $end['cep']         ?? null,
                $i === 0 ? 's' : 'n',
            ]);
        }
    }

    private function _verificaPosse(int $id, int $idEmpresa): void
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id FROM clientes WHERE id = ? AND id_empresa = ? AND excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        if (!$stmt->fetch()) {
            throw new \Exception("Cliente não encontrado");
        }
    }
}
