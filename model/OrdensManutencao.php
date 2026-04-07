<?php
namespace Model;

class OrdensManutencao extends Conect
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

        $sql = "SELECT om.id, om.status, om.custo_total, om.data_agendada, om.criado_em,
                       c.nome  AS cliente_nome,
                       u.nome  AS responsavel_nome,
                       p.numero AS pedido_numero,
                       LEFT(om.motivo, 80) AS motivo_resumo
                FROM ordens_manutencao om
                JOIN clientes  c ON c.id = om.id_cliente
                JOIN usuarios  u ON u.id = om.id_responsavel
                LEFT JOIN pedidos p ON p.id = om.id_pedido
                WHERE om.id_empresa = ? AND om.excluido = 'n'";

        $params = [$idEmpresa];

        if (!empty($filtros['filtro_cliente'])) {
            $sql .= " AND c.nome LIKE ?";
            $params[] = '%' . $filtros['filtro_cliente'] . '%';
        }

        if (!empty($filtros['filtro_status'])) {
            $sql .= " AND om.status = ?";
            $params[] = $filtros['filtro_status'];
        }

        $sql .= " ORDER BY om.criado_em DESC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function get(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT om.*,
                    c.nome   AS cliente_nome,
                    u.nome   AS responsavel_nome,
                    p.numero AS pedido_numero
             FROM ordens_manutencao om
             JOIN clientes  c ON c.id = om.id_cliente
             JOIN usuarios  u ON u.id = om.id_responsavel
             LEFT JOIN pedidos p ON p.id = om.id_pedido
             WHERE om.id = ? AND om.id_empresa = ? AND om.excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $om = $stmt->fetch();

        if (!$om) throw new \Exception("Ordem de manutenção não encontrada");

        $stmt2 = $this->_conexao->prepare(
            "SELECT omi.*, um.sigla AS unidade_sigla, pr.nome AS produto_nome
             FROM ordens_manutencao_itens omi
             LEFT JOIN unidades_medida um ON um.id = omi.id_unidade
             LEFT JOIN produtos pr ON pr.id = omi.id_produto
             WHERE omi.id_ordem = ?
             ORDER BY omi.id"
        );
        $stmt2->execute([$id]);
        $om['itens'] = $stmt2->fetchAll();

        return $om;
    }

    public function insert(array $dados): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $itens      = $dados['itens'] ?? [];
        $custoTotal = array_sum(array_column($itens, 'custo_total'));

        $this->_conexao->beginTransaction();
        try {
            $stmt = $this->_conexao->prepare(
                "INSERT INTO ordens_manutencao
                 (id_empresa, id_cliente, id_pedido, id_responsavel, motivo, status, custo_total, data_agendada, observacoes)
                 VALUES (?, ?, ?, ?, ?, 'aberta', ?, ?, ?)"
            );
            $stmt->execute([
                $idEmpresa,
                (int) $dados['id_cliente'],
                $dados['id_pedido']    ?: null,
                (int) $dados['id_responsavel'],
                trim($dados['motivo']),
                $custoTotal,
                $dados['data_agendada'] ?: null,
                $dados['observacoes']   ?: null,
            ]);

            $idOrdem = (int) $this->_conexao->lastInsertId();
            $this->_salvarItens($idOrdem, $itens);

            $this->_conexao->commit();
            return $idOrdem;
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

        $itens      = $dados['itens'] ?? [];
        $custoTotal = array_sum(array_column($itens, 'custo_total'));

        $this->_conexao->beginTransaction();
        try {
            $stmt = $this->_conexao->prepare(
                "UPDATE ordens_manutencao
                 SET id_cliente=?, id_pedido=?, id_responsavel=?, motivo=?, status=?,
                     custo_total=?, data_agendada=?, data_execucao=?, observacoes=?
                 WHERE id=? AND id_empresa=?"
            );
            $stmt->execute([
                (int) $dados['id_cliente'],
                $dados['id_pedido']      ?: null,
                (int) $dados['id_responsavel'],
                trim($dados['motivo']),
                $dados['status']         ?? 'aberta',
                $custoTotal,
                $dados['data_agendada']  ?: null,
                $dados['data_execucao']  ?: null,
                $dados['observacoes']    ?: null,
                $id, $idEmpresa,
            ]);

            $this->_conexao->prepare(
                "DELETE FROM ordens_manutencao_itens WHERE id_ordem = ?"
            )->execute([$id]);

            $this->_salvarItens($id, $itens);

            $this->_conexao->commit();
        } catch (\Exception $e) {
            $this->_conexao->rollBack();
            throw $e;
        }
    }

    public function encerrar(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $this->_conexao->prepare(
            "UPDATE ordens_manutencao
             SET status='encerrada', data_execucao=IFNULL(data_execucao, CURDATE())
             WHERE id=? AND id_empresa=?"
        )->execute([$id, $idEmpresa]);
    }

    public function delete(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $this->_conexao->prepare(
            "UPDATE ordens_manutencao SET excluido='s' WHERE id=? AND id_empresa=?"
        )->execute([$id, $idEmpresa]);
    }

    private function _salvarItens(int $idOrdem, array $itens): void
    {
        $stmt = $this->_conexao->prepare(
            "INSERT INTO ordens_manutencao_itens
             (id_ordem, id_produto, descricao, quantidade, id_unidade, custo_unitario, custo_total)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($itens as $item) {
            if (empty($item['descricao'])) continue;
            $qtd        = (float) ($item['quantidade']     ?? 1);
            $custoUnit  = (float) ($item['custo_unitario'] ?? 0);
            $custoTotal = (float) ($item['custo_total']    ?? ($qtd * $custoUnit));
            $stmt->execute([
                $idOrdem,
                $item['id_produto'] ?: null,
                trim($item['descricao']),
                $qtd,
                $item['id_unidade'] ?: null,
                $custoUnit,
                $custoTotal,
            ]);
        }
    }

    private function _verificaPosse(int $id, int $idEmpresa): void
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id FROM ordens_manutencao WHERE id=? AND id_empresa=? AND excluido='n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        if (!$stmt->fetch()) throw new \Exception("Ordem de manutenção não encontrada");
    }
}
