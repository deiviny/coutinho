<?php
namespace Model;

class Permissoes extends Conect
{
    private $_conexao;

    // Todas as chaves existentes com seus rótulos para a tela de edição
    public const CHAVES = [
        'Clientes' => [
            'clientes.criar_editar' => 'Criar / Editar clientes',
            'clientes.excluir'      => 'Excluir clientes',
        ],
        'Usuários' => [
            'usuarios.crud'         => 'Gerenciar usuários (CRUD)',
        ],
        'Orçamentos' => [
            'orcamentos.criar_editar' => 'Criar / Editar orçamentos',
            'orcamentos.aprovar'      => 'Aprovar / Recusar orçamentos',
            'orcamentos.excluir'      => 'Excluir orçamentos',
            'orcamentos.converter'    => 'Converter orçamento em pedido',
        ],
        'Pedidos' => [
            'pedidos.avancar'  => 'Avançar etapa do pedido',
            'pedidos.cancelar' => 'Cancelar pedido',
        ],
        'Estoque' => [
            'estoque.movimentar' => 'Registrar movimentações de estoque',
        ],
        'Ferramentas' => [
            'ferramentas.mov' => 'Retirada e devolução de ferramentas',
        ],
        'Manutenção' => [
            'manutencao.criar_editar' => 'Criar / Editar ordens de manutenção',
            'manutencao.encerrar'     => 'Encerrar ordens de manutenção',
        ],
        'Compras' => [
            'compras.criar_editar' => 'Criar / Editar ordens de compra e fornecedores',
            'compras.receber'      => 'Registrar recebimento de mercadorias',
        ],
        'Financeiro' => [
            'financeiro.lancar' => 'Criar / Editar lançamentos financeiros',
            'financeiro.baixar' => 'Baixar (pagar / receber) lançamentos',
        ],
        'Relatórios' => [
            'relatorios.ver' => 'Acessar relatórios',
        ],
        'Configurações' => [
            'configuracoes.editar' => 'Editar configurações da empresa',
        ],
    ];

    public const PERFIS = ['vendedor', 'projetista', 'estoque', 'montador', 'financeiro'];

    public function __construct(array $sess_usuario)
    {
        $this->sess_usuario = $sess_usuario;
        $this->_conexao = $this->conecta();
    }

    // Retorna matriz [perfil][chave] => bool
    public function getMatriz(): array
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT perfil, chave, permitido FROM permissoes WHERE id_empresa = ?"
        );
        $stmt->execute([$idEmpresa]);
        $rows = $stmt->fetchAll();

        $matriz = [];
        foreach (self::PERFIS as $perfil) {
            $matriz[$perfil] = [];
            foreach (array_merge(...array_values(self::CHAVES)) as $chave => $label) {
                $matriz[$perfil][$chave] = false;
            }
        }

        foreach ($rows as $row) {
            if (isset($matriz[$row['perfil']])) {
                $matriz[$row['perfil']][$row['chave']] = (bool) $row['permitido'];
            }
        }

        return $matriz;
    }

    // Retorna array flat de chaves permitidas para um perfil específico
    public function getPermitidas(string $perfil): array
    {
        if ($perfil === 'administrador') {
            // Admin sempre tem tudo
            return array_keys(array_merge(...array_values(self::CHAVES)));
        }

        $idEmpresa = $this->sess_usuario['id_empresa'];

        $stmt = $this->_conexao->prepare(
            "SELECT chave FROM permissoes WHERE id_empresa = ? AND perfil = ? AND permitido = 1"
        );
        $stmt->execute([$idEmpresa, $perfil]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    // Salva o batch completo enviado pela tela de permissões
    public function salvar(array $dados): void
    {
        $idEmpresa = $this->sess_usuario['id_empresa'];

        // $dados = [ ['perfil' => 'vendedor', 'chave' => 'clientes.criar_editar', 'permitido' => 1], ... ]
        $stmt = $this->_conexao->prepare(
            "INSERT INTO permissoes (id_empresa, perfil, chave, permitido)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE permitido = VALUES(permitido)"
        );

        $this->_conexao->beginTransaction();
        try {
            foreach ($dados as $item) {
                $stmt->execute([
                    $idEmpresa,
                    $item['perfil'],
                    $item['chave'],
                    (int) $item['permitido'],
                ]);
            }
            $this->_conexao->commit();
        } catch (\Exception $e) {
            $this->_conexao->rollBack();
            throw $e;
        }
    }

    // ----------------------------------------------------------------
    // Verificação — lança exceção se o perfil não tem permissão
    // ----------------------------------------------------------------
    public static function exige(array $sessUsuario, string $chave): void
    {
        $perfil = $sessUsuario['perfil'] ?? '';

        if ($perfil === 'administrador') return;

        // Carrega do banco
        $obj = new self($sessUsuario);
        $permitidas = $obj->getPermitidas($perfil);

        if (!in_array($chave, $permitidas)) {
            throw new \Exception("Acesso negado: você não tem permissão para realizar esta ação.");
        }
    }
}
