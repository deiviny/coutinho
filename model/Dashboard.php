<?php
namespace Model;

class Dashboard extends Conect
{
    private $_conexao;

    public function __construct(array $sess_usuario)
    {
        $this->sess_usuario = $sess_usuario;
        $this->_conexao = $this->conecta();
    }

    public function resumo(): array
    {
        $id = $this->sess_usuario['id_empresa'];

        return [
            'pedidos_andamento'      => $this->_count("SELECT COUNT(*) FROM pedidos WHERE id_empresa=? AND status NOT IN ('finalizado','cancelado') AND excluido='n'", $id),
            'orcamentos_pendentes'   => $this->_count("SELECT COUNT(*) FROM orcamentos WHERE id_empresa=? AND status IN ('em_elaboracao','enviado') AND excluido='n'", $id),
            'estoque_baixo'          => $this->_count("SELECT COUNT(*) FROM produtos WHERE id_empresa=? AND quantidade_atual < estoque_minimo AND excluido='n'", $id),
            'estoque_zerado'         => $this->_count("SELECT COUNT(*) FROM produtos WHERE id_empresa=? AND quantidade_atual <= 0 AND excluido='n'", $id),
            'ferramentas_em_uso'     => $this->_count("SELECT COUNT(*) FROM ferramentas WHERE id_empresa=? AND status='em_uso' AND excluido='n'", $id),
            'ferramentas_atrasadas'  => $this->_ferramentasAtrasadas($id),
            'manutencoes_abertas'    => $this->_count("SELECT COUNT(*) FROM ordens_manutencao WHERE id_empresa=? AND status IN ('aberta','em_execucao') AND excluido='n'", $id),
            'pedidos_por_etapa'      => $this->_pedidosPorEtapa($id),
            'orcamentos_status'      => $this->_orcamentosStatus($id),
            'movimentacoes_30dias'   => $this->_movimentacoes30Dias($id),
            'alertas_estoque'        => $this->_alertasEstoque($id),
            'alertas_ferramentas'    => $this->_alertasFerramentas($id),
            'pedidos_atrasados'      => $this->_pedidosAtrasados($id),
            'ultimos_orcamentos'     => $this->_ultimosOrcamentos($id),
        ];
    }

    // ----------------------------------------------------------------

    private function _count(string $sql, int $idEmpresa): int
    {
        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute([$idEmpresa]);
        return (int) $stmt->fetchColumn();
    }

    private function _ferramentasAtrasadas(int $id): int
    {
        $stmt = $this->_conexao->prepare(
            "SELECT COUNT(*) FROM ferramentas f
             JOIN movimentacoes_ferramentas mf ON mf.id = (
                 SELECT id FROM movimentacoes_ferramentas WHERE id_ferramenta = f.id ORDER BY criado_em DESC LIMIT 1
             )
             WHERE f.id_empresa = ? AND f.status = 'em_uso' AND f.excluido = 'n'
               AND mf.previsao_devolucao IS NOT NULL AND mf.previsao_devolucao < CURDATE()"
        );
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn();
    }

    private function _pedidosPorEtapa(int $id): array
    {
        $stmt = $this->_conexao->prepare(
            "SELECT status AS etapa, COUNT(*) AS total
             FROM pedidos WHERE id_empresa = ? AND excluido = 'n'
             GROUP BY status
             ORDER BY FIELD(status,'aguardando_aprovacao','projeto','producao','separacao','instalacao','finalizado','cancelado')"
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    private function _orcamentosStatus(int $id): array
    {
        $stmt = $this->_conexao->prepare(
            "SELECT status, COUNT(*) AS total
             FROM orcamentos WHERE id_empresa = ? AND excluido = 'n'
             GROUP BY status"
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    private function _movimentacoes30Dias(int $id): array
    {
        $stmt = $this->_conexao->prepare(
            "SELECT DATE(criado_em) AS dia, tipo, COUNT(*) AS total
             FROM movimentacoes_estoque
             WHERE id_empresa = ? AND criado_em >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             GROUP BY DATE(criado_em), tipo
             ORDER BY dia ASC"
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    private function _alertasEstoque(int $id): array
    {
        $stmt = $this->_conexao->prepare(
            "SELECT p.nome, p.quantidade_atual, p.estoque_minimo,
                    uc.sigla AS unidade,
                    CASE WHEN p.quantidade_atual <= 0 THEN 'zerado' ELSE 'baixo' END AS situacao
             FROM produtos p
             LEFT JOIN unidades_medida uc ON uc.id = p.id_unidade_controle
             WHERE p.id_empresa = ? AND p.quantidade_atual < p.estoque_minimo AND p.excluido = 'n'
             ORDER BY p.quantidade_atual ASC
             LIMIT 8"
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    private function _alertasFerramentas(int $id): array
    {
        $stmt = $this->_conexao->prepare(
            "SELECT f.nome, u.nome AS responsavel,
                    mf.previsao_devolucao,
                    DATEDIFF(CURDATE(), mf.previsao_devolucao) AS dias_atraso
             FROM ferramentas f
             JOIN movimentacoes_ferramentas mf ON mf.id = (
                 SELECT id FROM movimentacoes_ferramentas WHERE id_ferramenta = f.id ORDER BY criado_em DESC LIMIT 1
             )
             JOIN usuarios u ON u.id = mf.id_usuario
             WHERE f.id_empresa = ? AND f.status = 'em_uso' AND f.excluido = 'n'
               AND mf.previsao_devolucao IS NOT NULL AND mf.previsao_devolucao < CURDATE()
             ORDER BY mf.previsao_devolucao ASC
             LIMIT 5"
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    private function _pedidosAtrasados(int $id): array
    {
        $stmt = $this->_conexao->prepare(
            "SELECT p.numero, c.nome AS cliente, p.status, p.data_previsao,
                    DATEDIFF(CURDATE(), p.data_previsao) AS dias_atraso
             FROM pedidos p
             JOIN clientes c ON c.id = p.id_cliente
             WHERE p.id_empresa = ? AND p.excluido = 'n'
               AND p.data_previsao IS NOT NULL AND p.data_previsao < CURDATE()
               AND p.status NOT IN ('finalizado','cancelado')
             ORDER BY p.data_previsao ASC
             LIMIT 5"
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    private function _ultimosOrcamentos(int $id): array
    {
        $stmt = $this->_conexao->prepare(
            "SELECT o.id, o.descricao, o.status, o.valor_total, o.criado_em,
                    c.nome AS cliente_nome
             FROM orcamentos o
             JOIN clientes c ON c.id = o.id_cliente
             WHERE o.id_empresa = ? AND o.excluido = 'n'
             ORDER BY o.criado_em DESC
             LIMIT 5"
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }
}
