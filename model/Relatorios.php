<?php
namespace Model;

class Relatorios extends Conect
{
    private $_conexao;

    public function __construct(array $sess_usuario)
    {
        $this->sess_usuario = $sess_usuario;
        $this->_conexao = $this->conecta();
    }

    // ----------------------------------------------------------------
    // ESTOQUE ATUAL
    // ----------------------------------------------------------------
    public function estoqueAtual(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT p.id, p.codigo, p.nome,
                       cat.nome          AS categoria,
                       uc.sigla          AS unidade_controle,
                       p.quantidade_atual,
                       p.estoque_minimo,
                       p.custo_unitario,
                       (p.quantidade_atual * p.custo_unitario) AS valor_total_estoque,
                       CASE
                           WHEN p.quantidade_atual <= 0             THEN 'zerado'
                           WHEN p.quantidade_atual < p.estoque_minimo THEN 'baixo'
                           ELSE 'ok'
                       END AS situacao
                FROM produtos p
                LEFT JOIN categorias       cat ON cat.id = p.id_categoria
                LEFT JOIN unidades_medida  uc  ON uc.id  = p.id_unidade_controle
                WHERE p.id_empresa = ? AND p.excluido = 'n'";

        $params = [$idEmpresa];

        if (!empty($filtros['filtro_categoria'])) {
            $sql .= " AND p.id_categoria = ?";
            $params[] = (int) $filtros['filtro_categoria'];
        }

        if (!empty($filtros['filtro_situacao'])) {
            switch ($filtros['filtro_situacao']) {
                case 'baixo':
                    $sql .= " AND p.quantidade_atual > 0 AND p.quantidade_atual < p.estoque_minimo";
                    break;
                case 'zerado':
                    $sql .= " AND p.quantidade_atual <= 0";
                    break;
                case 'ok':
                    $sql .= " AND p.quantidade_atual >= p.estoque_minimo";
                    break;
            }
        }

        $sql .= " ORDER BY situacao ASC, p.nome ASC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // MOVIMENTAÇÕES DE ESTOQUE
    // ----------------------------------------------------------------
    public function movimentacoes(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT me.id, me.tipo, me.finalidade, me.criado_em,
                       ue.nome AS usuario_executor,
                       ur.nome AS usuario_registro,
                       COUNT(mei.id)              AS qtd_itens,
                       SUM(mei.custo_total)        AS custo_total
                FROM movimentacoes_estoque me
                LEFT JOIN usuarios ue  ON ue.id = me.id_usuario
                LEFT JOIN usuarios ur  ON ur.id = me.id_usuario_registro
                LEFT JOIN movimentacoes_estoque_itens mei ON mei.id_movimentacao = me.id
                WHERE me.id_empresa = ?";

        $params = [$idEmpresa];

        if (!empty($filtros['data_inicio'])) {
            $sql .= " AND DATE(me.criado_em) >= ?";
            $params[] = $filtros['data_inicio'];
        }

        if (!empty($filtros['data_fim'])) {
            $sql .= " AND DATE(me.criado_em) <= ?";
            $params[] = $filtros['data_fim'];
        }

        if (!empty($filtros['filtro_tipo'])) {
            $sql .= " AND me.tipo = ?";
            $params[] = $filtros['filtro_tipo'];
        }

        $sql .= " GROUP BY me.id ORDER BY me.criado_em DESC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // FERRAMENTAS NÃO DEVOLVIDAS
    // ----------------------------------------------------------------
    public function ferramentasEmUso(): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT f.id, f.nome, f.patrimonio, f.categoria,
                    u.nome          AS responsavel,
                    mf.criado_em    AS data_retirada,
                    mf.previsao_devolucao,
                    DATEDIFF(CURDATE(), mf.criado_em)           AS dias_fora,
                    CASE
                        WHEN mf.previsao_devolucao IS NOT NULL
                             AND mf.previsao_devolucao < CURDATE() THEN 'atrasada'
                        ELSE 'no_prazo'
                    END AS situacao
             FROM ferramentas f
             JOIN movimentacoes_ferramentas mf ON mf.id = (
                 SELECT id FROM movimentacoes_ferramentas
                 WHERE id_ferramenta = f.id ORDER BY criado_em DESC LIMIT 1
             )
             JOIN usuarios u ON u.id = mf.id_usuario
             WHERE f.id_empresa = ? AND f.status = 'em_uso' AND f.excluido = 'n'
             ORDER BY mf.previsao_devolucao ASC, mf.criado_em ASC"
        );
        $stmt->execute([$idEmpresa]);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // CUSTO POR PEDIDO
    // ----------------------------------------------------------------
    public function custoPorPedido(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT p.id, p.numero, p.status, p.valor_total AS valor_orcado, p.criado_em,
                       c.nome AS cliente_nome,
                       COALESCE(SUM(mei.custo_total), 0) AS custo_materiais,
                       COALESCE(om_custo.custo_manutencao, 0) AS custo_manutencao,
                       (p.valor_total - COALESCE(SUM(mei.custo_total), 0) - COALESCE(om_custo.custo_manutencao, 0)) AS margem
                FROM pedidos p
                JOIN clientes c ON c.id = p.id_cliente
                LEFT JOIN movimentacoes_estoque me ON me.id_pedido = p.id
                LEFT JOIN movimentacoes_estoque_itens mei ON mei.id_movimentacao = me.id
                LEFT JOIN (
                    SELECT id_pedido, SUM(custo_total) AS custo_manutencao
                    FROM ordens_manutencao
                    WHERE id_pedido IS NOT NULL AND excluido = 'n'
                    GROUP BY id_pedido
                ) om_custo ON om_custo.id_pedido = p.id
                WHERE p.id_empresa = ?";

        $params = [$idEmpresa];

        if (!empty($filtros['filtro_status'])) {
            $sql .= " AND p.status = ?";
            $params[] = $filtros['filtro_status'];
        }

        if (!empty($filtros['data_inicio'])) {
            $sql .= " AND DATE(p.criado_em) >= ?";
            $params[] = $filtros['data_inicio'];
        }

        if (!empty($filtros['data_fim'])) {
            $sql .= " AND DATE(p.criado_em) <= ?";
            $params[] = $filtros['data_fim'];
        }

        $sql .= " GROUP BY p.id ORDER BY p.criado_em DESC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // MATERIAIS EM MANUTENÇÃO
    // ----------------------------------------------------------------
    public function materiaisManutencao(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT om.id AS id_ordem, om.status AS status_ordem, om.criado_em,
                       c.nome  AS cliente_nome,
                       u.nome  AS responsavel_nome,
                       omi.descricao, omi.quantidade, omi.custo_unitario, omi.custo_total,
                       um.sigla AS unidade_sigla
                FROM ordens_manutencao_itens omi
                JOIN ordens_manutencao om ON om.id = omi.id_ordem
                JOIN clientes  c ON c.id = om.id_cliente
                JOIN usuarios  u ON u.id = om.id_responsavel
                LEFT JOIN unidades_medida um ON um.id = omi.id_unidade
                WHERE om.id_empresa = ? AND om.excluido = 'n'";

        $params = [$idEmpresa];

        if (!empty($filtros['data_inicio'])) {
            $sql .= " AND DATE(om.criado_em) >= ?";
            $params[] = $filtros['data_inicio'];
        }

        if (!empty($filtros['data_fim'])) {
            $sql .= " AND DATE(om.criado_em) <= ?";
            $params[] = $filtros['data_fim'];
        }

        if (!empty($filtros['filtro_status'])) {
            $sql .= " AND om.status = ?";
            $params[] = $filtros['filtro_status'];
        }

        $sql .= " ORDER BY om.criado_em DESC, om.id, omi.id";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // AUXILIARES
    // ----------------------------------------------------------------
    public function categorias(): array
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id, nome FROM categorias WHERE id_empresa = ? ORDER BY nome"
        );
        $stmt->execute([$this->sess_usuario['id_empresa']]);
        return $stmt->fetchAll();
    }
}
