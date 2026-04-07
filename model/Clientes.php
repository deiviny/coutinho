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

    // ----------------------------------------------------------------
    // ANEXOS
    // ----------------------------------------------------------------

    private static array $_TIPOS_PERMITIDOS = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
    ];

    public function listarAnexos(int $idCliente): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($idCliente, $idEmpresa);

        $stmt = $this->_conexao->prepare(
            "SELECT a.id, a.nome_original, a.nome_arquivo, a.tipo_mime, a.tamanho, a.criado_em,
                    u.nome AS usuario_nome
               FROM clientes_anexos a
               LEFT JOIN usuarios u ON u.id = a.id_usuario
              WHERE a.id_empresa = ? AND a.id_cliente = ?
              ORDER BY a.criado_em DESC"
        );
        $stmt->execute([$idEmpresa, $idCliente]);
        return $stmt->fetchAll();
    }

    public function uploadAnexo(int $idCliente, array $arquivo): int
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $idUsuario = $this->sess_usuario['id'] ?? null;
        $this->_verificaPosse($idCliente, $idEmpresa);

        if ($arquivo['error'] !== UPLOAD_ERR_OK) {
            throw new \Exception('Erro no upload do arquivo (código ' . $arquivo['error'] . ')');
        }

        $mime = mime_content_type($arquivo['tmp_name']);
        if (!in_array($mime, self::$_TIPOS_PERMITIDOS, true)) {
            throw new \Exception('Tipo de arquivo não permitido: ' . $mime);
        }

        if ($arquivo['size'] > 10 * 1024 * 1024) {
            throw new \Exception('Arquivo muito grande (máximo 10 MB)');
        }

        $dir = __DIR__ . '/../uploads/clientes/' . $idEmpresa . '/' . $idCliente . '/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $ext = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        $nomeArquivo = bin2hex(random_bytes(16)) . ($ext ? '.' . $ext : '');

        if (!move_uploaded_file($arquivo['tmp_name'], $dir . $nomeArquivo)) {
            throw new \Exception('Falha ao mover arquivo para o destino');
        }

        $stmt = $this->_conexao->prepare(
            "INSERT INTO clientes_anexos (id_empresa, id_cliente, nome_original, nome_arquivo, tipo_mime, tamanho, id_usuario)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $idEmpresa,
            $idCliente,
            $arquivo['name'],
            $nomeArquivo,
            $mime,
            $arquivo['size'],
            $idUsuario,
        ]);

        return (int) $this->_conexao->lastInsertId();
    }

    public function deletarAnexo(int $idAnexo): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT a.*, c.id_empresa AS empresa_cliente
               FROM clientes_anexos a
               JOIN clientes c ON c.id = a.id_cliente
              WHERE a.id = ?"
        );
        $stmt->execute([$idAnexo]);
        $anexo = $stmt->fetch();

        if (!$anexo || (int) $anexo['empresa_cliente'] !== (int) $idEmpresa) {
            throw new \Exception('Anexo não encontrado');
        }

        $caminho = __DIR__ . '/../uploads/clientes/' . $idEmpresa . '/' . $anexo['id_cliente'] . '/' . $anexo['nome_arquivo'];
        if (file_exists($caminho)) {
            unlink($caminho);
        }

        $this->_conexao->prepare("DELETE FROM clientes_anexos WHERE id = ?")->execute([$idAnexo]);
    }

    public function downloadAnexo(int $idAnexo): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT a.*, c.id_empresa AS empresa_cliente
               FROM clientes_anexos a
               JOIN clientes c ON c.id = a.id_cliente
              WHERE a.id = ?"
        );
        $stmt->execute([$idAnexo]);
        $anexo = $stmt->fetch();

        if (!$anexo || (int) $anexo['empresa_cliente'] !== (int) $idEmpresa) {
            throw new \Exception('Anexo não encontrado');
        }

        $caminho = __DIR__ . '/../uploads/clientes/' . $idEmpresa . '/' . $anexo['id_cliente'] . '/' . $anexo['nome_arquivo'];
        if (!file_exists($caminho)) {
            throw new \Exception('Arquivo não encontrado no servidor');
        }

        return ['caminho' => $caminho, 'mime' => $anexo['tipo_mime'], 'nome' => $anexo['nome_original']];
    }

    // ----------------------------------------------------------------
    // HISTÓRICO (pedidos + orçamentos do cliente)
    // ----------------------------------------------------------------

    public function historico(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_verificaPosse($id, $idEmpresa);

        $stmtPed = $this->_conexao->prepare(
            "SELECT p.id, p.numero, p.status, p.valor_total,
                    p.data_previsao, p.data_instalacao, p.criado_em,
                    u.nome AS responsavel_nome
               FROM pedidos p
               LEFT JOIN usuarios u ON u.id = p.id_responsavel
              WHERE p.id_cliente = ? AND p.id_empresa = ? AND p.excluido = 'n'
              ORDER BY p.criado_em DESC"
        );
        $stmtPed->execute([$id, $idEmpresa]);

        $stmtOrc = $this->_conexao->prepare(
            "SELECT o.id, o.descricao, o.status, o.valor_total,
                    o.criado_em, u.nome AS usuario_nome
               FROM orcamentos o
               LEFT JOIN usuarios u ON u.id = o.id_usuario
              WHERE o.id_cliente = ? AND o.id_empresa = ? AND o.excluido = 'n'
              ORDER BY o.criado_em DESC"
        );
        $stmtOrc->execute([$id, $idEmpresa]);

        return [
            'pedidos'    => $stmtPed->fetchAll(),
            'orcamentos' => $stmtOrc->fetchAll(),
        ];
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
