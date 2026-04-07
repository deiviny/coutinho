<?php
namespace Model;

class Orcamentos extends Conect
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

        $sql = "SELECT o.id, o.descricao, o.status, o.valor_total, o.criado_em,
                       c.nome AS cliente_nome,
                       u.nome AS usuario_nome
                FROM orcamentos o
                JOIN clientes c ON c.id = o.id_cliente
                JOIN usuarios u ON u.id = o.id_usuario
                WHERE o.id_empresa = ? AND o.excluido = 'n'";

        $params = [$idEmpresa];

        if (!empty($filtros['filtro_cliente'])) {
            $sql .= " AND c.nome LIKE ?";
            $params[] = '%' . $filtros['filtro_cliente'] . '%';
        }

        if (!empty($filtros['filtro_status'])) {
            $sql .= " AND o.status = ?";
            $params[] = $filtros['filtro_status'];
        }

        $sql .= " ORDER BY o.criado_em DESC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function get(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT o.*, c.nome AS cliente_nome, u.nome AS usuario_nome
             FROM orcamentos o
             JOIN clientes c ON c.id = o.id_cliente
             JOIN usuarios u ON u.id = o.id_usuario
             WHERE o.id = ? AND o.id_empresa = ? AND o.excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $orc = $stmt->fetch();

        if (!$orc) {
            throw new \Exception("Orçamento não encontrado");
        }

        $stmt2 = $this->_conexao->prepare(
            "SELECT oi.*, um.sigla AS unidade_sigla
             FROM orcamento_itens oi
             LEFT JOIN unidades_medida um ON um.id = oi.id_unidade
             WHERE oi.id_orcamento = ? ORDER BY oi.id"
        );
        $stmt2->execute([$id]);
        $orc['itens'] = $stmt2->fetchAll();

        return $orc;
    }

    public function insert(array $dados): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $idUsuario = $this->sess_usuario['id'];

        $itens = $dados['itens'] ?? [];
        $valorItens = array_sum(array_column($itens, 'valor_total'));
        $valorTotal = $valorItens
            + (float) ($dados['mao_de_obra'] ?? 0)
            + (float) ($dados['transporte']  ?? 0)
            - (float) ($dados['desconto']    ?? 0);

        $this->_conexao->beginTransaction();
        try {
            $stmt = $this->_conexao->prepare(
                "INSERT INTO orcamentos
                 (id_empresa, id_cliente, id_usuario, descricao, mao_de_obra, transporte, desconto, valor_total, prazo_dias, validade_dias, status, observacoes, condicoes_pagamento)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'em_elaboracao', ?, ?)"
            );
            $stmt->execute([
                $idEmpresa,
                (int) $dados['id_cliente'],
                $idUsuario,
                trim($dados['descricao']),
                (float) ($dados['mao_de_obra']   ?? 0),
                (float) ($dados['transporte']    ?? 0),
                (float) ($dados['desconto']      ?? 0),
                $valorTotal,
                $dados['prazo_dias']          ?: null,
                $dados['validade_dias']        ?: null,
                $dados['observacoes']          ?: null,
                $dados['condicoes_pagamento']  ?: null,
            ]);

            $idOrc = (int) $this->_conexao->lastInsertId();
            $this->_salvarItens($idOrc, $itens);

            $this->_conexao->commit();
            return $idOrc;
        } catch (\Exception $e) {
            $this->_conexao->rollBack();
            throw $e;
        }
    }

    public function update(array $dados): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $id = (int) $dados['id'];

        $this->_verificaPosse($id, $idEmpresa);

        $itens = $dados['itens'] ?? [];
        $valorItens = array_sum(array_column($itens, 'valor_total'));
        $valorTotal = $valorItens
            + (float) ($dados['mao_de_obra'] ?? 0)
            + (float) ($dados['transporte']  ?? 0)
            - (float) ($dados['desconto']    ?? 0);

        $this->_conexao->beginTransaction();
        try {
            $stmt = $this->_conexao->prepare(
                "UPDATE orcamentos
                 SET id_cliente=?, descricao=?, mao_de_obra=?, transporte=?, desconto=?, valor_total=?,
                     prazo_dias=?, validade_dias=?, status=?, observacoes=?, condicoes_pagamento=?
                 WHERE id=? AND id_empresa=?"
            );
            $stmt->execute([
                (int) $dados['id_cliente'],
                trim($dados['descricao']),
                (float) ($dados['mao_de_obra']   ?? 0),
                (float) ($dados['transporte']    ?? 0),
                (float) ($dados['desconto']      ?? 0),
                $valorTotal,
                $dados['prazo_dias']            ?: null,
                $dados['validade_dias']          ?: null,
                $dados['status']                ?? 'em_elaboracao',
                $dados['observacoes']            ?: null,
                $dados['condicoes_pagamento']    ?: null,
                $id, $idEmpresa,
            ]);

            $this->_conexao->prepare("DELETE FROM orcamento_itens WHERE id_orcamento = ?")->execute([$id]);
            $this->_salvarItens($id, $itens);

            $this->_conexao->commit();
        } catch (\Exception $e) {
            $this->_conexao->rollBack();
            throw $e;
        }
    }

    public function atualizarStatus(int $id, string $status): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE orcamentos SET status=? WHERE id=? AND id_empresa=?"
        );
        $stmt->execute([$status, $id, $idEmpresa]);
    }

    public function delete(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $this->_conexao->prepare(
            "UPDATE orcamentos SET excluido='s' WHERE id=? AND id_empresa=?"
        )->execute([$id, $idEmpresa]);
    }

    public function converterEmPedido(int $id): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $idUsuario = $this->sess_usuario['id'];

        $orc = $this->get($id);

        if ($orc['status'] !== 'aprovado') {
            throw new \Exception("Apenas orçamentos aprovados podem ser convertidos em pedido");
        }

        // Gera número do pedido
        $stmt = $this->_conexao->prepare(
            "SELECT COUNT(*) FROM pedidos WHERE id_empresa = ?"
        );
        $stmt->execute([$idEmpresa]);
        $seq    = (int) $stmt->fetchColumn() + 1;
        $numero = 'PED-' . str_pad($seq, 5, '0', STR_PAD_LEFT);

        $stmt2 = $this->_conexao->prepare(
            "INSERT INTO pedidos (id_empresa, numero, id_cliente, id_orcamento, id_responsavel, valor_total, status)
             VALUES (?, ?, ?, ?, ?, ?, 'aguardando_aprovacao')"
        );
        $stmt2->execute([
            $idEmpresa,
            $numero,
            $orc['id_cliente'],
            $id,
            $idUsuario,
            $orc['valor_total'],
        ]);

        return (int) $this->_conexao->lastInsertId();
    }

    private function _salvarItens(int $idOrc, array $itens): void
    {
        $stmt = $this->_conexao->prepare(
            "INSERT INTO orcamento_itens (id_orcamento, descricao, quantidade, id_unidade, valor_unitario, valor_total)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        foreach ($itens as $item) {
            if (empty($item['descricao'])) continue;
            $qtd        = (float) ($item['quantidade']    ?? 1);
            $valorUnit  = (float) ($item['valor_unitario'] ?? 0);
            $valorTotal = (float) ($item['valor_total']    ?? ($qtd * $valorUnit));
            $stmt->execute([
                $idOrc,
                trim($item['descricao']),
                $qtd,
                $item['id_unidade'] ?: null,
                $valorUnit,
                $valorTotal,
            ]);
        }
    }

    private function _verificaPosse(int $id, int $idEmpresa): void
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id FROM orcamentos WHERE id=? AND id_empresa=? AND excluido='n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        if (!$stmt->fetch()) throw new \Exception("Orçamento não encontrado");
    }
}
