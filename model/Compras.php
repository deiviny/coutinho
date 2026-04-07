<?php
namespace Model;

class Compras extends Conect
{
    private $_conexao;

    public function __construct(array $sess_usuario)
    {
        $this->sess_usuario = $sess_usuario;
        $this->_conexao = $this->conecta();
    }

    // ----------------------------------------------------------------
    // ORDENS DE COMPRA — listing
    // ----------------------------------------------------------------

    public function listing(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT oc.id, oc.numero, oc.status, oc.valor_total,
                       oc.data_emissao, oc.data_previsao, oc.criado_em,
                       f.nome AS fornecedor_nome,
                       u.nome AS usuario_nome,
                       (SELECT COUNT(*) FROM ordens_compra_itens i WHERE i.id_ordem = oc.id) AS qtd_itens
                  FROM ordens_compra oc
                  JOIN fornecedores f ON f.id = oc.id_fornecedor
                  LEFT JOIN usuarios u ON u.id = oc.id_usuario
                 WHERE oc.id_empresa = ? AND oc.excluido = 'n'";

        $params = [$idEmpresa];

        if (!empty($filtros['filtro_fornecedor'])) {
            $sql .= " AND oc.id_fornecedor = ?";
            $params[] = (int) $filtros['filtro_fornecedor'];
        }
        if (!empty($filtros['filtro_status'])) {
            $sql .= " AND oc.status = ?";
            $params[] = $filtros['filtro_status'];
        }

        $sql .= " ORDER BY oc.criado_em DESC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // GET (com itens)
    // ----------------------------------------------------------------

    public function get(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT oc.*, f.nome AS fornecedor_nome
               FROM ordens_compra oc
               JOIN fornecedores f ON f.id = oc.id_fornecedor
              WHERE oc.id = ? AND oc.id_empresa = ? AND oc.excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $oc = $stmt->fetch();

        if (!$oc) {
            throw new \Exception("Ordem de compra não encontrada");
        }

        $stmt2 = $this->_conexao->prepare(
            "SELECT i.*, p.nome AS produto_nome, p.id_unidade_compra,
                    un.sigla AS unidade_sigla
               FROM ordens_compra_itens i
               LEFT JOIN produtos p ON p.id = i.id_produto
               LEFT JOIN unidades_medida un ON un.id = p.id_unidade_compra
              WHERE i.id_ordem = ?
              ORDER BY i.id"
        );
        $stmt2->execute([$id]);
        $oc['itens'] = $stmt2->fetchAll();

        return $oc;
    }

    // ----------------------------------------------------------------
    // INSERT
    // ----------------------------------------------------------------

    public function insert(array $dados): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $idUsuario = (int) $this->sess_usuario['id'];

        if (empty($dados['itens'])) {
            throw new \Exception("Informe ao menos um item");
        }

        $numero = $this->_gerarNumero($idEmpresa);

        $this->_conexao->beginTransaction();
        try {
            $stmt = $this->_conexao->prepare(
                "INSERT INTO ordens_compra
                 (id_empresa, id_fornecedor, numero, status, data_emissao, data_previsao, observacoes, id_usuario)
                 VALUES (?, ?, ?, 'rascunho', ?, ?, ?, ?)"
            );
            $stmt->execute([
                $idEmpresa,
                (int) $dados['id_fornecedor'],
                $numero,
                $dados['data_emissao']  ?: null,
                $dados['data_previsao'] ?: null,
                $dados['observacoes']   ?: null,
                $idUsuario,
            ]);
            $idOc = (int) $this->_conexao->lastInsertId();

            $total = $this->_salvarItens($idOc, $dados['itens']);

            $this->_conexao->prepare("UPDATE ordens_compra SET valor_total = ? WHERE id = ?")
                           ->execute([$total, $idOc]);

            $this->_conexao->commit();
            return $idOc;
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

        $oc = $this->get($id);
        if (in_array($oc['status'], ['recebida', 'cancelada'])) {
            throw new \Exception("Não é possível editar uma ordem {$oc['status']}");
        }

        if (empty($dados['itens'])) {
            throw new \Exception("Informe ao menos um item");
        }

        $this->_conexao->beginTransaction();
        try {
            $stmt = $this->_conexao->prepare(
                "UPDATE ordens_compra
                    SET id_fornecedor = ?, data_emissao = ?, data_previsao = ?, observacoes = ?
                  WHERE id = ? AND id_empresa = ?"
            );
            $stmt->execute([
                (int) $dados['id_fornecedor'],
                $dados['data_emissao']  ?: null,
                $dados['data_previsao'] ?: null,
                $dados['observacoes']   ?: null,
                $id,
                $idEmpresa,
            ]);

            $this->_conexao->prepare("DELETE FROM ordens_compra_itens WHERE id_ordem = ?")->execute([$id]);
            $total = $this->_salvarItens($id, $dados['itens']);
            $this->_conexao->prepare("UPDATE ordens_compra SET valor_total = ? WHERE id = ?")->execute([$total, $id]);

            $this->_conexao->commit();
        } catch (\Exception $e) {
            $this->_conexao->rollBack();
            throw $e;
        }
    }

    // ----------------------------------------------------------------
    // ENVIAR (rascunho → enviada)
    // ----------------------------------------------------------------

    public function enviar(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE ordens_compra SET status = 'enviada'
              WHERE id = ? AND id_empresa = ? AND status = 'rascunho'"
        );
        $stmt->execute([$id, $idEmpresa]);

        if ($stmt->rowCount() === 0) {
            throw new \Exception("Só é possível enviar ordens em rascunho");
        }
    }

    // ----------------------------------------------------------------
    // RECEBER (registra entrada no estoque)
    // ----------------------------------------------------------------

    public function receber(array $dados): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $idOc      = (int) $dados['id'];
        $idUsuario = (int) $this->sess_usuario['id'];

        $this->_verificaPosse($idOc, $idEmpresa);

        $oc = $this->get($idOc);
        if ($oc['status'] === 'cancelada') {
            throw new \Exception("Ordem cancelada não pode ser recebida");
        }
        if ($oc['status'] === 'recebida') {
            throw new \Exception("Ordem já foi totalmente recebida");
        }

        $recebimentos = $dados['itens'] ?? [];
        if (empty($recebimentos)) {
            throw new \Exception("Informe ao menos um item para receber");
        }

        $this->_conexao->beginTransaction();
        try {
            $estoque = new Estoque($this->sess_usuario);
            $itensMov = [];

            foreach ($recebimentos as $rec) {
                $idItem = (int) $rec['id_item'];
                $qtdRec = (float) $rec['quantidade'];

                if ($qtdRec <= 0) continue;

                // Busca item da OC
                $stmtItem = $this->_conexao->prepare(
                    "SELECT i.*, p.id_unidade_compra
                       FROM ordens_compra_itens i
                       LEFT JOIN produtos p ON p.id = i.id_produto
                      WHERE i.id = ? AND i.id_ordem = ?"
                );
                $stmtItem->execute([$idItem, $idOc]);
                $item = $stmtItem->fetch();

                if (!$item) continue;

                $pendente = (float) $item['quantidade'] - (float) $item['quantidade_recebida'];
                if ($qtdRec > $pendente) {
                    throw new \Exception("Quantidade recebida do item \"{$item['descricao']}\" excede o pedido");
                }

                // Atualiza quantidade recebida no item
                $this->_conexao->prepare(
                    "UPDATE ordens_compra_itens
                        SET quantidade_recebida = quantidade_recebida + ?
                      WHERE id = ?"
                )->execute([$qtdRec, $idItem]);

                // Prepara item para movimentação de estoque
                if (!empty($item['id_produto'])) {
                    $itensMov[] = [
                        'id_produto'     => $item['id_produto'],
                        'quantidade'     => $qtdRec,
                        'id_unidade'     => $item['id_unidade_compra'],
                        'custo_unitario' => $item['valor_unitario'],
                    ];
                }
            }

            // Registra entrada no estoque (se há produtos vinculados)
            if (!empty($itensMov)) {
                $estoque->registrarMovimentacao([
                    'tipo'             => 'entrada',
                    'finalidade'       => 'compra',
                    'observacao'       => 'Recebimento OC ' . $oc['numero'],
                    'id_usuario_exec'  => $idUsuario,
                    'id_pedido'        => null,
                    'id_manutencao'    => null,
                    'itens'            => $itensMov,
                ]);
            }

            // Recalcula status da OC
            $stmtCheck = $this->_conexao->prepare(
                "SELECT SUM(quantidade) AS total, SUM(quantidade_recebida) AS recebido
                   FROM ordens_compra_itens WHERE id_ordem = ?"
            );
            $stmtCheck->execute([$idOc]);
            $check = $stmtCheck->fetch();

            $novoStatus = 'parcial';
            if ((float) $check['recebido'] >= (float) $check['total']) {
                $novoStatus = 'recebida';
            }

            $this->_conexao->prepare(
                "UPDATE ordens_compra SET status = ? WHERE id = ?"
            )->execute([$novoStatus, $idOc]);

            $this->_conexao->commit();
        } catch (\Exception $e) {
            $this->_conexao->rollBack();
            throw $e;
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
            "UPDATE ordens_compra SET status = 'cancelada'
              WHERE id = ? AND id_empresa = ? AND status NOT IN ('recebida','cancelada')"
        );
        $stmt->execute([$id, $idEmpresa]);

        if ($stmt->rowCount() === 0) {
            throw new \Exception("Não é possível cancelar esta ordem");
        }
    }

    // ----------------------------------------------------------------
    // DELETE (soft, apenas rascunho)
    // ----------------------------------------------------------------

    public function delete(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE ordens_compra SET excluido = 's'
              WHERE id = ? AND id_empresa = ? AND status = 'rascunho'"
        );
        $stmt->execute([$id, $idEmpresa]);

        if ($stmt->rowCount() === 0) {
            throw new \Exception("Só é possível excluir ordens em rascunho");
        }
    }

    // ----------------------------------------------------------------
    // FORNECEDORES
    // ----------------------------------------------------------------

    public function listingFornecedores(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT f.*,
                       (SELECT COUNT(*) FROM ordens_compra oc
                         WHERE oc.id_fornecedor = f.id AND oc.excluido = 'n') AS total_ordens
                  FROM fornecedores f
                 WHERE f.id_empresa = ? AND f.excluido = 'n'";
        $params = [$idEmpresa];

        if (!empty($filtros['filtro_nome'])) {
            $sql .= " AND f.nome LIKE ?";
            $params[] = '%' . $filtros['filtro_nome'] . '%';
        }

        $sql .= " ORDER BY f.nome ASC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getFornecedor(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT * FROM fornecedores WHERE id = ? AND id_empresa = ? AND excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $f = $stmt->fetch();

        if (!$f) throw new \Exception("Fornecedor não encontrado");
        return $f;
    }

    public function insertFornecedor(array $dados): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "INSERT INTO fornecedores (id_empresa, nome, cnpj, email, telefone, contato, observacoes)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $idEmpresa,
            trim($dados['nome']),
            $dados['cnpj']        ?: null,
            $dados['email']       ?: null,
            $dados['telefone']    ?: null,
            $dados['contato']     ?: null,
            $dados['observacoes'] ?: null,
        ]);
        return (int) $this->_conexao->lastInsertId();
    }

    public function updateFornecedor(array $dados): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $id = (int) $dados['id'];
        $this->_verificaFornecedor($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE fornecedores
                SET nome = ?, cnpj = ?, email = ?, telefone = ?, contato = ?, observacoes = ?
              WHERE id = ? AND id_empresa = ?"
        );
        $stmt->execute([
            trim($dados['nome']),
            $dados['cnpj']        ?: null,
            $dados['email']       ?: null,
            $dados['telefone']    ?: null,
            $dados['contato']     ?: null,
            $dados['observacoes'] ?: null,
            $id,
            $idEmpresa,
        ]);
    }

    public function deleteFornecedor(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaFornecedor($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "SELECT COUNT(*) FROM ordens_compra
              WHERE id_fornecedor = ? AND excluido = 'n'"
        );
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            throw new \Exception("Fornecedor possui ordens de compra vinculadas");
        }

        $this->_conexao->prepare(
            "UPDATE fornecedores SET excluido = 's' WHERE id = ? AND id_empresa = ?"
        )->execute([$id, $idEmpresa]);
    }

    // ----------------------------------------------------------------
    // PRODUTOS (para autocomplete nos itens da OC)
    // ----------------------------------------------------------------

    public function listingProdutos(): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT p.id, p.nome, p.codigo, uc.sigla AS unidade_controle,
                    up.sigla AS unidade_compra, p.id_unidade_compra,
                    p.fator_conversao, p.custo_unitario
               FROM produtos p
               JOIN unidades_medida uc ON uc.id = p.id_unidade_controle
               JOIN unidades_medida up ON up.id = p.id_unidade_compra
              WHERE p.id_empresa = ? AND p.excluido = 'n'
              ORDER BY p.nome ASC"
        );
        $stmt->execute([$idEmpresa]);
        return $stmt->fetchAll();
    }

    // ----------------------------------------------------------------
    // Helpers privados
    // ----------------------------------------------------------------

    private function _gerarNumero(int $idEmpresa): string
    {
        $ano = date('Y');
        $stmt = $this->_conexao->prepare(
            "SELECT COUNT(*) FROM ordens_compra
              WHERE id_empresa = ? AND YEAR(criado_em) = ?"
        );
        $stmt->execute([$idEmpresa, $ano]);
        $seq = (int) $stmt->fetchColumn() + 1;
        return 'OC-' . $ano . '-' . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    private function _salvarItens(int $idOc, array $itens): float
    {
        $stmt = $this->_conexao->prepare(
            "INSERT INTO ordens_compra_itens
             (id_ordem, id_produto, descricao, quantidade, valor_unitario, valor_total)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        $total = 0.0;
        foreach ($itens as $item) {
            $desc  = trim($item['descricao'] ?? '');
            $qtd   = (float) ($item['quantidade'] ?? 0);
            $unit  = (float) ($item['valor_unitario'] ?? 0);
            if ($desc === '' || $qtd <= 0) continue;
            $tot   = $qtd * $unit;
            $total += $tot;
            $stmt->execute([
                $idOc,
                $item['id_produto'] ?: null,
                $desc,
                $qtd,
                $unit,
                $tot,
            ]);
        }
        return $total;
    }

    private function _verificaPosse(int $id, int $idEmpresa): void
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id FROM ordens_compra WHERE id = ? AND id_empresa = ? AND excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        if (!$stmt->fetch()) throw new \Exception("Ordem de compra não encontrada");
    }

    private function _verificaFornecedor(int $id, int $idEmpresa): void
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id FROM fornecedores WHERE id = ? AND id_empresa = ? AND excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        if (!$stmt->fetch()) throw new \Exception("Fornecedor não encontrado");
    }
}
