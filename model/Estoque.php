<?php
namespace Model;

class Estoque extends Conect
{
    private $_conexao;

    public function __construct(array $sess_usuario)
    {
        $this->sess_usuario = $sess_usuario;
        $this->_conexao = $this->conecta();
    }

    // ----------------------------------------------------------------
    // PRODUTOS
    // ----------------------------------------------------------------

    public function listingProdutos(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT p.id, p.codigo, p.nome, p.descricao,
                       c.nome AS categoria,
                       uc.sigla AS unidade_controle,
                       uc.descricao AS unidade_controle_desc,
                       up.sigla AS unidade_compra,
                       p.fator_conversao,
                       p.quantidade_atual,
                       p.estoque_minimo,
                       p.custo_unitario,
                       CASE WHEN p.quantidade_atual <= p.estoque_minimo THEN 1 ELSE 0 END AS abaixo_minimo
                FROM produtos p
                LEFT JOIN categorias c ON c.id = p.id_categoria
                JOIN unidades_medida uc ON uc.id = p.id_unidade_controle
                JOIN unidades_medida up ON up.id = p.id_unidade_compra
                WHERE p.id_empresa = ? AND p.excluido = 'n'";

        $params = [$idEmpresa];

        if (!empty($filtros['filtro_nome'])) {
            $sql .= " AND p.nome LIKE ?";
            $params[] = '%' . $filtros['filtro_nome'] . '%';
        }

        if (!empty($filtros['filtro_categoria'])) {
            $sql .= " AND p.id_categoria = ?";
            $params[] = $filtros['filtro_categoria'];
        }

        if (!empty($filtros['filtro_abaixo_minimo'])) {
            $sql .= " AND p.quantidade_atual <= p.estoque_minimo";
        }

        $sql .= " ORDER BY p.nome ASC";

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getProduto(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT p.*, c.nome AS categoria_nome,
                    uc.sigla AS unidade_controle_sigla,
                    up.sigla AS unidade_compra_sigla
             FROM produtos p
             LEFT JOIN categorias c ON c.id = p.id_categoria
             JOIN unidades_medida uc ON uc.id = p.id_unidade_controle
             JOIN unidades_medida up ON up.id = p.id_unidade_compra
             WHERE p.id = ? AND p.id_empresa = ? AND p.excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $produto = $stmt->fetch();

        if (!$produto) {
            throw new \Exception("Produto não encontrado");
        }

        return $produto;
    }

    public function insertProduto(array $dados): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "INSERT INTO produtos
             (id_empresa, id_categoria, codigo, nome, descricao,
              id_unidade_controle, id_unidade_compra, fator_conversao,
              quantidade_atual, estoque_minimo, custo_unitario)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $idEmpresa,
            $dados['id_categoria']       ?: null,
            $dados['codigo']             ?: null,
            trim($dados['nome']),
            $dados['descricao']          ?: null,
            (int)   $dados['id_unidade_controle'],
            (int)   $dados['id_unidade_compra'],
            (float) ($dados['fator_conversao'] ?? 1),
            (float) ($dados['quantidade_atual'] ?? 0),
            (float) ($dados['estoque_minimo'] ?? 0),
            (float) ($dados['custo_unitario'] ?? 0),
        ]);

        return (int) $this->_conexao->lastInsertId();
    }

    public function updateProduto(array $dados): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $id = (int) $dados['id'];

        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE produtos
             SET id_categoria = ?, codigo = ?, nome = ?, descricao = ?,
                 id_unidade_controle = ?, id_unidade_compra = ?, fator_conversao = ?,
                 estoque_minimo = ?, custo_unitario = ?
             WHERE id = ? AND id_empresa = ?"
        );
        $stmt->execute([
            $dados['id_categoria']       ?: null,
            $dados['codigo']             ?: null,
            trim($dados['nome']),
            $dados['descricao']          ?: null,
            (int)   $dados['id_unidade_controle'],
            (int)   $dados['id_unidade_compra'],
            (float) ($dados['fator_conversao'] ?? 1),
            (float) ($dados['estoque_minimo'] ?? 0),
            (float) ($dados['custo_unitario'] ?? 0),
            $id,
            $idEmpresa,
        ]);
    }

    public function deleteProduto(int $id): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "UPDATE produtos SET excluido = 's' WHERE id = ? AND id_empresa = ?"
        );
        $stmt->execute([$id, $idEmpresa]);
    }

    // ----------------------------------------------------------------
    // MOVIMENTAÇÕES
    // ----------------------------------------------------------------

    public function listingMovimentacoes(array $filtros = []): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $sql = "SELECT m.id, m.tipo, m.finalidade, m.observacao, m.criado_em,
                       uexec.nome AS usuario_executor,
                       ureg.nome  AS usuario_registro,
                       COUNT(i.id) AS qtd_itens,
                       SUM(i.custo_total) AS custo_total
                FROM movimentacoes_estoque m
                JOIN usuarios uexec ON uexec.id = m.id_usuario
                LEFT JOIN usuarios ureg ON ureg.id = m.id_usuario_registro
                LEFT JOIN movimentacoes_estoque_itens i ON i.id_movimentacao = m.id
                WHERE m.id_empresa = ?
                GROUP BY m.id
                ORDER BY m.criado_em DESC";

        $params = [$idEmpresa];

        if (!empty($filtros['filtro_tipo'])) {
            $sql = str_replace("WHERE m.id_empresa = ?", "WHERE m.id_empresa = ? AND m.tipo = ?", $sql);
            $params[] = $filtros['filtro_tipo'];
        }

        $stmt = $this->_conexao->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getMovimentacao(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT m.*,
                    uexec.nome AS usuario_executor_nome,
                    ureg.nome  AS usuario_registro_nome
             FROM movimentacoes_estoque m
             JOIN usuarios uexec ON uexec.id = m.id_usuario
             LEFT JOIN usuarios ureg ON ureg.id = m.id_usuario_registro
             WHERE m.id = ? AND m.id_empresa = ?"
        );
        $stmt->execute([$id, $idEmpresa]);
        $mov = $stmt->fetch();

        if (!$mov) {
            throw new \Exception("Movimentação não encontrada");
        }

        $stmt2 = $this->_conexao->prepare(
            "SELECT i.*, p.nome AS produto_nome, un.sigla AS unidade_sigla
             FROM movimentacoes_estoque_itens i
             JOIN produtos p ON p.id = i.id_produto
             JOIN unidades_medida un ON un.id = i.id_unidade
             WHERE i.id_movimentacao = ?"
        );
        $stmt2->execute([$id]);
        $mov['itens'] = $stmt2->fetchAll();

        return $mov;
    }

    public function registrarMovimentacao(array $dados): int
    {
        $idEmpresa       = $this->sess_usuario['id_empresa'];
        $idUsuarioLogado = (int) $this->sess_usuario['id'];
        $perfil          = $this->sess_usuario['perfil'] ?? '';

        if (empty($dados['itens'])) {
            throw new \Exception("Informe ao menos um item");
        }

        // Quem executou: admin/estoque podem escolher; demais usam o próprio usuário
        $podeEscolher  = in_array($perfil, ['administrador', 'estoque']);
        $idUsuarioExec = ($podeEscolher && !empty($dados['id_usuario_exec']))
            ? (int) $dados['id_usuario_exec']
            : $idUsuarioLogado;

        // Quem registrou: sempre o usuário logado
        $idUsuarioReg = $idUsuarioLogado;

        $this->_conexao->beginTransaction();
        try {
            // Cabeçalho
            $stmt = $this->_conexao->prepare(
                "INSERT INTO movimentacoes_estoque
                 (id_empresa, tipo, finalidade, id_pedido, id_manutencao, id_usuario, id_usuario_registro, observacao)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $idEmpresa,
                $dados['tipo'],
                $dados['finalidade']    ?: null,
                $dados['id_pedido']     ?: null,
                $dados['id_manutencao'] ?: null,
                $idUsuarioExec,
                $idUsuarioReg,
                $dados['observacao']    ?: null,
            ]);
            $idMov = (int) $this->_conexao->lastInsertId();

            // Itens
            foreach ($dados['itens'] as $item) {
                $produto = $this->getProduto((int) $item['id_produto']);

                // Converte quantidade para unidade de controle
                $qtdReal = (float) $item['quantidade'];
                if ((int) $item['id_unidade'] === (int) $produto['id_unidade_compra']) {
                    $qtdReal = $qtdReal * (float) $produto['fator_conversao'];
                }

                $custoUnit  = (float) ($item['custo_unitario'] ?? $produto['custo_unitario']);
                $custoTotal = $custoUnit * $qtdReal;

                $stmt2 = $this->_conexao->prepare(
                    "INSERT INTO movimentacoes_estoque_itens
                     (id_movimentacao, id_produto, quantidade, id_unidade, quantidade_real, custo_unitario, custo_total)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt2->execute([
                    $idMov,
                    (int) $item['id_produto'],
                    (float) $item['quantidade'],
                    (int) $item['id_unidade'],
                    $qtdReal,
                    $custoUnit,
                    $custoTotal,
                ]);

                // Atualiza saldo do produto
                if (in_array($dados['tipo'], ['entrada', 'devolucao'])) {
                    $this->_conexao->prepare(
                        "UPDATE produtos SET quantidade_atual = quantidade_atual + ?, custo_unitario = ?
                         WHERE id = ?"
                    )->execute([$qtdReal, $custoUnit, $item['id_produto']]);
                } elseif (in_array($dados['tipo'], ['saida'])) {
                    $this->_conexao->prepare(
                        "UPDATE produtos SET quantidade_atual = quantidade_atual - ? WHERE id = ?"
                    )->execute([$qtdReal, $item['id_produto']]);
                } elseif ($dados['tipo'] === 'ajuste') {
                    $this->_conexao->prepare(
                        "UPDATE produtos SET quantidade_atual = ? WHERE id = ?"
                    )->execute([$qtdReal, $item['id_produto']]);
                }
            }

            $this->_conexao->commit();
            return $idMov;
        } catch (\Exception $e) {
            $this->_conexao->rollBack();
            throw $e;
        }
    }

    // ----------------------------------------------------------------
    // AUXILIARES
    // ----------------------------------------------------------------

    public function listingCategorias(): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $stmt = $this->_conexao->prepare(
            "SELECT id, nome FROM categorias WHERE id_empresa = ? AND excluido = 'n' ORDER BY nome"
        );
        $stmt->execute([$idEmpresa]);
        return $stmt->fetchAll();
    }

    public function listingUnidades(): array
    {
        $stmt = $this->_conexao->prepare("SELECT id, sigla, descricao FROM unidades_medida ORDER BY descricao");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function inserirCategoria(string $nome): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $stmt = $this->_conexao->prepare(
            "INSERT INTO categorias (id_empresa, nome) VALUES (?, ?)"
        );
        $stmt->execute([$idEmpresa, trim($nome)]);
        return (int) $this->_conexao->lastInsertId();
    }

    private function _verificaPosse(int $id, int $idEmpresa): void
    {
        $stmt = $this->_conexao->prepare(
            "SELECT id FROM produtos WHERE id = ? AND id_empresa = ? AND excluido = 'n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        if (!$stmt->fetch()) {
            throw new \Exception("Produto não encontrado");
        }
    }
}
