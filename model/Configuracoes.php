<?php
namespace Model;

class Configuracoes extends Conect
{
    private $_conexao;

    public function __construct(array $sess_usuario)
    {
        $this->sess_usuario = $sess_usuario;
        $this->_conexao = $this->conecta();
    }

    // ----------------------------------------------------------------
    // DADOS DA EMPRESA
    // ----------------------------------------------------------------

    public function getEmpresa(): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT * FROM empresas WHERE id = ?"
        );
        $stmt->execute([$idEmpresa]);
        return $stmt->fetch() ?: [];
    }

    public function updateEmpresa(array $dados): void
    {
        $this->_exigeAdmin();
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "UPDATE empresas
             SET nome=?, cnpj=?, telefone=?, celular=?, email=?, site=?,
                 logradouro=?, numero=?, complemento=?, bairro=?, cidade=?, estado=?, cep=?
             WHERE id=?"
        );
        $stmt->execute([
            trim($dados['nome']),
            $dados['cnpj']        ?: null,
            $dados['telefone']    ?: null,
            $dados['celular']     ?: null,
            $dados['email']       ?: null,
            $dados['site']        ?: null,
            $dados['logradouro']  ?: null,
            $dados['numero']      ?: null,
            $dados['complemento'] ?: null,
            $dados['bairro']      ?: null,
            $dados['cidade']      ?: null,
            $dados['estado']      ?: null,
            $dados['cep']         ?: null,
            $idEmpresa,
        ]);
    }

    public function uploadLogo(array $file): string
    {
        $this->_exigeAdmin();
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $permitidos = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];
        if (!in_array($file['type'], $permitidos)) {
            throw new \Exception("Formato de imagem não permitido. Use JPG, PNG, WEBP ou SVG.");
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            throw new \Exception("Logo deve ter no máximo 2MB.");
        }

        $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'logo_' . $idEmpresa . '_' . time() . '.' . strtolower($ext);
        $destino  = __DIR__ . '/../uploads/logos/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destino)) {
            throw new \Exception("Erro ao salvar o arquivo.");
        }

        // Remove logo anterior
        $stmt = $this->_conexao->prepare("SELECT logo FROM empresas WHERE id = ?");
        $stmt->execute([$idEmpresa]);
        $anterior = $stmt->fetchColumn();
        if ($anterior && file_exists(__DIR__ . '/../' . $anterior)) {
            unlink(__DIR__ . '/../' . $anterior);
        }

        $caminho = 'uploads/logos/' . $filename;
        $this->_conexao->prepare("UPDATE empresas SET logo=? WHERE id=?")->execute([$caminho, $idEmpresa]);

        return $caminho;
    }

    public function removerLogo(): void
    {
        $this->_exigeAdmin();
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare("SELECT logo FROM empresas WHERE id=?");
        $stmt->execute([$idEmpresa]);
        $logo = $stmt->fetchColumn();

        if ($logo && file_exists(__DIR__ . '/../' . $logo)) {
            unlink(__DIR__ . '/../' . $logo);
        }

        $this->_conexao->prepare("UPDATE empresas SET logo=NULL WHERE id=?")->execute([$idEmpresa]);
    }

    // ----------------------------------------------------------------
    // CONTAS BANCÁRIAS
    // ----------------------------------------------------------------

    public function listingContas(): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $stmt = $this->_conexao->prepare(
            "SELECT * FROM empresa_contas_bancarias
             WHERE id_empresa=? AND excluido='n'
             ORDER BY principal DESC, banco ASC"
        );
        $stmt->execute([$idEmpresa]);
        return $stmt->fetchAll();
    }

    public function getConta(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $stmt = $this->_conexao->prepare(
            "SELECT * FROM empresa_contas_bancarias WHERE id=? AND id_empresa=? AND excluido='n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $conta = $stmt->fetch();
        if (!$conta) throw new \Exception("Conta não encontrada");
        return $conta;
    }

    public function insertConta(array $dados): int
    {
        $this->_exigeAdmin();
        $idEmpresa = $this->sess_usuario['id_empresa'];

        if (!empty($dados['principal']) && $dados['principal'] === 's') {
            $this->_conexao->prepare(
                "UPDATE empresa_contas_bancarias SET principal='n' WHERE id_empresa=?"
            )->execute([$idEmpresa]);
        }

        $stmt = $this->_conexao->prepare(
            "INSERT INTO empresa_contas_bancarias
             (id_empresa, banco, agencia, conta, tipo, titular, cpf_cnpj, pix_chave, pix_tipo, principal)
             VALUES (?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $idEmpresa,
            trim($dados['banco']),
            $dados['agencia']   ?: null,
            $dados['conta']     ?: null,
            $dados['tipo']      ?? 'corrente',
            $dados['titular']   ?: null,
            $dados['cpf_cnpj']  ?: null,
            $dados['pix_chave'] ?: null,
            $dados['pix_tipo']  ?: null,
            $dados['principal'] ?? 'n',
        ]);
        return (int) $this->_conexao->lastInsertId();
    }

    public function updateConta(array $dados): void
    {
        $this->_exigeAdmin();
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $id = (int) $dados['id'];

        if (!empty($dados['principal']) && $dados['principal'] === 's') {
            $this->_conexao->prepare(
                "UPDATE empresa_contas_bancarias SET principal='n' WHERE id_empresa=? AND id!=?"
            )->execute([$idEmpresa, $id]);
        }

        $stmt = $this->_conexao->prepare(
            "UPDATE empresa_contas_bancarias
             SET banco=?, agencia=?, conta=?, tipo=?, titular=?, cpf_cnpj=?, pix_chave=?, pix_tipo=?, principal=?
             WHERE id=? AND id_empresa=?"
        );
        $stmt->execute([
            trim($dados['banco']),
            $dados['agencia']   ?: null,
            $dados['conta']     ?: null,
            $dados['tipo']      ?? 'corrente',
            $dados['titular']   ?: null,
            $dados['cpf_cnpj']  ?: null,
            $dados['pix_chave'] ?: null,
            $dados['pix_tipo']  ?: null,
            $dados['principal'] ?? 'n',
            $id, $idEmpresa,
        ]);
    }

    public function deleteConta(int $id): void
    {
        $this->_exigeAdmin();
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_conexao->prepare(
            "UPDATE empresa_contas_bancarias SET excluido='s' WHERE id=? AND id_empresa=?"
        )->execute([$id, $idEmpresa]);
    }

    // ----------------------------------------------------------------
    // TOKENS DE API
    // ----------------------------------------------------------------

    public function listingTokens(): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $stmt = $this->_conexao->prepare(
            "SELECT id, servico, nome, ambiente, ativo, criado_em,
                    CONCAT(LEFT(token,6), '••••••••••••', RIGHT(token,4)) AS token_mascarado
             FROM empresa_tokens_api
             WHERE id_empresa=? AND excluido='n'
             ORDER BY servico, nome"
        );
        $stmt->execute([$idEmpresa]);
        return $stmt->fetchAll();
    }

    public function getToken(int $id): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $stmt = $this->_conexao->prepare(
            "SELECT * FROM empresa_tokens_api WHERE id=? AND id_empresa=? AND excluido='n'"
        );
        $stmt->execute([$id, $idEmpresa]);
        $token = $stmt->fetch();
        if (!$token) throw new \Exception("Token não encontrado");
        return $token;
    }

    public function insertToken(array $dados): int
    {
        $this->_exigeAdmin();
        $idEmpresa = $this->sess_usuario['id_empresa'];

        if (empty($dados['token'])) throw new \Exception("O token não pode ser vazio");

        $stmt = $this->_conexao->prepare(
            "INSERT INTO empresa_tokens_api (id_empresa, servico, nome, token, ambiente, ativo)
             VALUES (?,?,?,?,?,?)"
        );
        $stmt->execute([
            $idEmpresa,
            trim($dados['servico']),
            trim($dados['nome']),
            trim($dados['token']),
            $dados['ambiente'] ?? 'producao',
            $dados['ativo']    ?? 's',
        ]);
        return (int) $this->_conexao->lastInsertId();
    }

    public function updateToken(array $dados): void
    {
        $this->_exigeAdmin();
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $id = (int) $dados['id'];

        // Se token foi enviado em branco, mantém o atual
        if (!empty($dados['token'])) {
            $stmt = $this->_conexao->prepare(
                "UPDATE empresa_tokens_api SET servico=?, nome=?, token=?, ambiente=?, ativo=?
                 WHERE id=? AND id_empresa=?"
            );
            $stmt->execute([
                trim($dados['servico']),
                trim($dados['nome']),
                trim($dados['token']),
                $dados['ambiente'] ?? 'producao',
                $dados['ativo']    ?? 's',
                $id, $idEmpresa,
            ]);
        } else {
            $stmt = $this->_conexao->prepare(
                "UPDATE empresa_tokens_api SET servico=?, nome=?, ambiente=?, ativo=?
                 WHERE id=? AND id_empresa=?"
            );
            $stmt->execute([
                trim($dados['servico']),
                trim($dados['nome']),
                $dados['ambiente'] ?? 'producao',
                $dados['ativo']    ?? 's',
                $id, $idEmpresa,
            ]);
        }
    }

    public function deleteToken(int $id): void
    {
        $this->_exigeAdmin();
        $idEmpresa = $this->sess_usuario['id_empresa'];
        $this->_conexao->prepare(
            "UPDATE empresa_tokens_api SET excluido='s' WHERE id=? AND id_empresa=?"
        )->execute([$id, $idEmpresa]);
    }

    // ----------------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------------

    private function _exigeAdmin(): void
    {
        if ($this->sess_usuario['perfil'] !== 'administrador') {
            throw new \Exception("Apenas administradores podem alterar as configurações");
        }
    }
}
