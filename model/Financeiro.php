<?php
namespace Model;

class Financeiro extends Conect
{
    private $_conexao;

    public function __construct(array $sess_usuario)
    {
        $this->sess_usuario = $sess_usuario;
        $this->_conexao = $this->conecta();
    }

    // ----------------------------------------------------------------
    // RESUMO (cards do dashboard financeiro)
    // ----------------------------------------------------------------

    public function resumo(): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $hoje = date('Y-m-d');
        $mesInicio = date('Y-m-01');
        $mesFim    = date('Y-m-t');

        $stmt = $this->_conexao->prepare("
            SELECT
                SUM(CASE WHEN tipo='pagar'   AND status='pendente'                        THEN valor ELSE 0 END) AS a_pagar,
                SUM(CASE WHEN tipo='receber' AND status='pendente'                        THEN valor ELSE 0 END) AS a_receber,
                SUM(CASE WHEN tipo='pagar'   AND status='pendente' AND data_vencimento < ? THEN valor ELSE 0 END) AS vencidos_pagar,
                SUM(CASE WHEN tipo='receber' AND status='pendente' AND data_vencimento < ? THEN valor ELSE 0 END) AS vencidos_receber,
                SUM(CASE WHEN tipo='receber' AND status='pago' AND data_pagamento BETWEEN ? AND ? THEN valor ELSE 0 END) AS recebido_mes,
                SUM(CASE WHEN tipo='pagar'   AND status='pago' AND data_pagamento BETWEEN ? AND ? THEN valor ELSE 0 END) AS pago_mes
            FROM lancamentos
            WHERE id_empresa = ? AND excluido = 'n'
        ");
        $stmt->execute([$hoje, $hoje, $mesInicio, $mesFim, $mesInicio, $mesFim, $idEmpresa]);
        $row = $stmt->fetch();

        return [
            'a_pagar'          => (float) ($row['a_pagar']          ?? 0),
            'a_receber'        => (float) ($row['a_receber']         ?? 0),
            'vencidos_pagar'   => (float) ($row['vencidos_pagar']    ?? 0),
            'vencidos_receber' => (float) ($row['vencidos_receber']  ?? 0),
            'recebido_mes'     => (float) ($row['recebido_mes']      ?? 0),
            'pago_mes'         => (float) ($row['pago_mes']          ?? 0),
            'saldo_projetado'  => (float) ($row['a_receber'] ?? 0) - (float) ($row['a_pagar'] ?? 0),
        ];
    }

    // ----------------------------------------------------------------
    // LISTING
    // ----------------------------------------------------------------

    public function listing(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT l.id, l.tipo, l.descricao, l.valor, l.data_vencimento,
                       l.data_pagamento, l.status, l.observacoes, l.criado_em,
                       cf.nome  AS categoria_nome,
                       c.nome   AS cliente_nome,
                       f.nome   AS fornecedor_nome,
                       p.numero AS pedido_numero,
                       oc.numero AS oc_numero,
                       u.nome   AS usuario_nome
                  FROM lancamentos l
                  LEFT JOIN categorias_financeiro cf ON cf.id = l.id_categoria
                  LEFT JOIN clientes   c  ON c.id  = l.id_cliente
                  LEFT JOIN fornecedores f ON f.id = l.id_fornecedor
                  LEFT JOIN pedidos    p  ON p.id  = l.id_pedido
                  LEFT JOIN ordens_compra oc ON oc.id = l.id_ordem_compra
                  LEFT JOIN usuarios   u  ON u.id  = l.id_usuario
                 WHERE l.id_empresa = ? AND l.excluido = 'n'";

        $params = [$idEmpresa];

        if (!empty($filtros['tipo'])) {
            $sql .= " AND l.tipo = ?";
            $params[] = $filtros['tipo'];
        }
        if (!empty($filtros['filtro_status'])) {
            $sql .= " AND l.status = ?";
            $params[] = $filtros['filtro_status'];
        }
        if (!empty($filtros['filtro_categoria'])) {
            $sql .= " AND l.id_categoria = ?";
            $params[] = (int) $filtros['filtro_categoria'];
        }
        if (!empty($filtros['filtro_de'])) {
            $sql .= " AND l.data_vencimento >= ?";
            $params[] = $filtros['filtro_de'];
        }
        if (!empty($filtros['filtro_ate'])) {
            $sql .= " AND l.data_vencimento <= ?";
            $params[] = $filtros['filtro_ate'];
        }

        $sql .= " ORDER BY l.data_vencimento ASC, l.id DESC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // GET
    // ----------------------------------------------------------------

    public function get(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT l.*, cf.nome AS categoria_nome, c.nome AS cliente_nome,
                    f.nome AS fornecedor_nome, p.numero AS pedido_numero
               FROM lancamentos l
               LEFT JOIN categorias_financeiro cf ON cf.id = l.id_categoria
               LEFT JOIN clientes     c ON c.id = l.id_cliente
               LEFT JOIN fornecedores f ON f.id = l.id_fornecedor
               LEFT JOIN pedidos      p ON p.id = l.id_pedido
              WHERE l.id = ? AND l.id_empresa = ? AND l.excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $l = $stmt->fetch();

        if (!$l) throw new \Exception("Lançamento não encontrado");
        return $l;
    }

    // ----------------------------------------------------------------
    // INSERT
    // ----------------------------------------------------------------

    public function insert(array $dados): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $idUsuario = (int) $this->sess_usuario['id'];

        if (empty($dados['descricao'])) throw new \Exception("Informe a descrição");
        if (empty($dados['valor']) || (float) $dados['valor'] <= 0) throw new \Exception("Informe o valor");
        if (empty($dados['data_vencimento'])) throw new \Exception("Informe a data de vencimento");

        $stmt = $this->_conexao->prepare(
            "INSERT INTO lancamentos
             (id_empresa, tipo, descricao, valor, data_vencimento, status,
              id_categoria, id_cliente, id_fornecedor, id_pedido, id_ordem_compra, observacoes, id_usuario)
             VALUES (?, ?, ?, ?, ?, 'pendente', ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $idEmpresa,
            $dados['tipo'],
            trim($dados['descricao']),
            (float) str_replace(['.', ','], ['', '.'], $dados['valor']),
            $dados['data_vencimento'],
            $dados['id_categoria']    ?: null,
            $dados['id_cliente']      ?: null,
            $dados['id_fornecedor']   ?: null,
            $dados['id_pedido']       ?: null,
            $dados['id_ordem_compra'] ?: null,
            $dados['observacoes']     ?: null,
            $idUsuario,
        ]);
        return (int) $this->_conexao->lastInsertId();
    }

    // ----------------------------------------------------------------
    // UPDATE
    // ----------------------------------------------------------------

    public function update(array $dados): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $id = (int) $dados['id'];
        $this->_verificaPosse($id, $idEmpresa);

        $l = $this->get($id);
        if ($l['status'] === 'pago') throw new \Exception("Não é possível editar um lançamento já pago");

        $stmt = $this->_conexao->prepare(
            "UPDATE lancamentos
                SET tipo = ?, descricao = ?, valor = ?, data_vencimento = ?,
                    id_categoria = ?, id_cliente = ?, id_fornecedor = ?,
                    id_pedido = ?, id_ordem_compra = ?, observacoes = ?
              WHERE id = ? AND id_empresa = ?"
        );
        $stmt->execute([
            $dados['tipo'],
            trim($dados['descricao']),
            (float) str_replace(['.', ','], ['', '.'], $dados['valor']),
            $dados['data_vencimento'],
            $dados['id_categoria']    ?: null,
            $dados['id_cliente']      ?: null,
            $dados['id_fornecedor']   ?: null,
            $dados['id_pedido']       ?: null,
            $dados['id_ordem_compra'] ?: null,
            $dados['observacoes']     ?: null,
            $id,
            $idEmpresa,
        ]);
    }

    // ----------------------------------------------------------------
    // BAIXAR (marcar como pago/recebido)
    // ----------------------------------------------------------------

    public function baixar(int $id, string $dataPagamento): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        if (empty($dataPagamento)) $dataPagamento = date('Y-m-d');

        $stmt = $this->_conexao->prepare(
            "UPDATE lancamentos
                SET status = 'pago', data_pagamento = ?
              WHERE id = ? AND id_empresa = ? AND status = 'pendente'"
        );
        $stmt->execute([$dataPagamento, $id, $idEmpresa]);

        if ($stmt->rowCount() === 0) {
            throw new \Exception("Lançamento já foi baixado ou cancelado");
        }
    }

    // ----------------------------------------------------------------
    // CANCELAR
    // ----------------------------------------------------------------

    public function cancelar(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE lancamentos SET status = 'cancelado'
              WHERE id = ? AND id_empresa = ? AND status = 'pendente'"
        );
        $stmt->execute([$id, $idEmpresa]);

        if ($stmt->rowCount() === 0) {
            throw new \Exception("Lançamento não pode ser cancelado");
        }
    }

    // ----------------------------------------------------------------
    // DELETE (soft, apenas pendentes)
    // ----------------------------------------------------------------

    public function delete(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE lancamentos SET excluido = 's'
              WHERE id = ? AND id_empresa = ? AND status = 'pendente'"
        );
        $stmt->execute([$id, $idEmpresa]);

        if ($stmt->rowCount() === 0) {
            throw new \Exception("Só é possível excluir lançamentos pendentes");
        }
    }

    // ----------------------------------------------------------------
    // FLUXO DE CAIXA (agrupado por mês)
    // ----------------------------------------------------------------

    public function fluxo(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $ano = (int) ($filtros['ano'] ?? date('Y'));

        $stmt = $this->_conexao->prepare("
            SELECT DATE_FORMAT(data_pagamento, '%Y-%m') AS mes,
                   SUM(CASE WHEN tipo = 'receber' THEN valor ELSE 0 END) AS entradas,
                   SUM(CASE WHEN tipo = 'pagar'   THEN valor ELSE 0 END) AS saidas
              FROM lancamentos
             WHERE id_empresa = ? AND status = 'pago'
               AND YEAR(data_pagamento) = ?
               AND excluido = 'n'
             GROUP BY mes
             ORDER BY mes
        ");
        $stmt->execute([$idEmpresa, $ano]);
        $rows = $stmt->fetchAll();

        // Garante todos os 12 meses
        $meses = [];
        for ($m = 1; $m <= 12; $m++) {
            $key = $ano . '-' . str_pad($m, 2, '0', STR_PAD_LEFT);
            $meses[$key] = ['mes' => $key, 'entradas' => 0.0, 'saidas' => 0.0];
        }
        foreach ($rows as $row) {
            if (isset($meses[$row['mes']])) {
                $meses[$row['mes']]['entradas'] = (float) $row['entradas'];
                $meses[$row['mes']]['saidas']   = (float) $row['saidas'];
            }
        }

        // Calcula saldo acumulado
        $acumulado = 0.0;
        foreach ($meses as &$m) {
            $m['resultado']  = $m['entradas'] - $m['saidas'];
            $acumulado      += $m['resultado'];
            $m['acumulado']  = $acumulado;
        }

        return array_values($meses);
    }

    // ----------------------------------------------------------------
    // CATEGORIAS
    // ----------------------------------------------------------------

    public function categorias(string $tipo = ''): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT * FROM categorias_financeiro WHERE id_empresa = ? AND excluido = 'n'";
        $params = [$idEmpresa];

        if ($tipo) {
            $sql .= " AND (tipo = ? OR tipo = 'ambos')";
            $params[] = $tipo;
        }

        $sql .= " ORDER BY nome ASC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function inserirCategoria(string $nome, string $tipo = 'ambos'): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "INSERT INTO categorias_financeiro (id_empresa, nome, tipo) VALUES (?, ?, ?)"
        );
        $stmt->execute([$idEmpresa, trim($nome), $tipo]);
        return (int) $this->_conexao->lastInsertId();
    }

    // ----------------------------------------------------------------
    // AUXILIARES (select boxes)
    // ----------------------------------------------------------------

    public function listingClientes(): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $stmt = $this->_conexao->prepare(
            "SELECT id, nome FROM clientes WHERE id_empresa = ? AND excluido = 'n' ORDER BY nome"
        );
        $stmt->execute([$idEmpresa]);
        return $stmt->fetchAll();
    }

    public function listingFornecedores(): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $stmt = $this->_conexao->prepare(
            "SELECT id, nome FROM fornecedores WHERE id_empresa = ? AND excluido = 'n' ORDER BY nome"
        );
        $stmt->execute([$idEmpresa]);
        return $stmt->fetchAll();
    }

    public function listingPedidos(): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $stmt = $this->_conexao->prepare(
            "SELECT id, numero FROM pedidos WHERE id_empresa = ? AND excluido = 'n' ORDER BY numero DESC LIMIT 100"
        );
        $stmt->execute([$idEmpresa]);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // Helper
    // ----------------------------------------------------------------

    private function _verificaPosse(int $id, int $idEmpresa): void
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id FROM lancamentos WHERE id = ? AND id_empresa = ? AND excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        if (!$stmt->fetch()) throw new \Exception("Lançamento não encontrado");
    }
}
