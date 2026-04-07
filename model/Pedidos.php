<?php
namespace Model;

class Pedidos extends Conect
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

        $sql = "SELECT p.id, p.numero, p.status, p.valor_total, p.data_previsao, p.criado_em,
                       c.nome AS cliente_nome,
                       u.nome AS responsavel_nome
                FROM pedidos p
                JOIN clientes c ON c.id = p.id_cliente
                JOIN usuarios u ON u.id = p.id_responsavel
                WHERE p.id_empresa = ? AND p.excluido = 'n'";

        $params = [$idEmpresa];

        if (!empty($filtros['filtro_cliente'])) {
            $sql .= " AND c.nome LIKE ?";
            $params[] = '%' . $filtros['filtro_cliente'] . '%';
        }

        if (!empty($filtros['filtro_status'])) {
            $sql .= " AND p.status = ?";
            $params[] = $filtros['filtro_status'];
        }

        $sql .= " ORDER BY p.criado_em DESC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function get(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT p.*, c.nome AS cliente_nome, u.nome AS responsavel_nome,
                    o.descricao AS orcamento_descricao
             FROM pedidos p
             JOIN clientes c ON c.id = p.id_cliente
             JOIN usuarios u ON u.id = p.id_responsavel
             LEFT JOIN orcamentos o ON o.id = p.id_orcamento
             WHERE p.id = ? AND p.id_empresa = ? AND p.excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $pedido = $stmt->fetch();

        if (!$pedido) {
            throw new \Exception("Pedido não encontrado");
        }

        return $pedido;
    }

    public function avancarEtapa(int $id): string
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $pedido = $this->get($id);

        $fluxo = [
            'aguardando_aprovacao' => 'projeto',
            'projeto'              => 'producao',
            'producao'             => 'separacao',
            'separacao'            => 'instalacao',
            'instalacao'           => 'finalizado',
        ];

        $atual = $pedido['status'];
        if (!isset($fluxo[$atual])) {
            throw new \Exception("Pedido já está na etapa final ou cancelado");
        }

        $proximo = $fluxo[$atual];

        $stmt = $this->_conexao->prepare(
            "UPDATE pedidos SET status=? WHERE id=? AND id_empresa=?"
        );
        $stmt->execute([$proximo, $id, $idEmpresa]);

        return $proximo;
    }

    public function atualizarStatus(int $id, string $status): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE pedidos SET status=? WHERE id=? AND id_empresa=?"
        );
        $stmt->execute([$status, $id, $idEmpresa]);
    }

    public function update(array $dados): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $id = (int) $dados['id'];

        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE pedidos SET id_responsavel=?, data_previsao=?, data_instalacao=?, observacoes=?
             WHERE id=? AND id_empresa=?"
        );
        $stmt->execute([
            (int) $dados['id_responsavel'],
            $dados['data_previsao']   ?: null,
            $dados['data_instalacao'] ?: null,
            $dados['observacoes']     ?: null,
            $id, $idEmpresa,
        ]);
    }

    public function cancelar(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $this->_conexao->prepare(
            "UPDATE pedidos SET status='cancelado' WHERE id=? AND id_empresa=?"
        )->execute([$id, $idEmpresa]);
    }

    private function _verificaPosse(int $id, int $idEmpresa): void
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id FROM pedidos WHERE id=? AND id_empresa=? AND excluido='n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        if (!$stmt->fetch()) throw new \Exception("Pedido não encontrado");
    }
}
