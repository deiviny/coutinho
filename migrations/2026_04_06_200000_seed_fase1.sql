USE `coutinho_moveis`;

-- ============================================================
-- SEED — Dados de teste Fase 1
-- ============================================================

-- ------------------------------------------------------------
-- Usuários (senha: 123456 para todos exceto admin)
-- password_hash('123456', PASSWORD_BCRYPT)
-- ------------------------------------------------------------
INSERT INTO `usuarios` (id_empresa, nome, cpf, email, senha, telefone, cargo, perfil, status) VALUES
(1, 'Carlos Vendedor',   '111.222.333-44', 'carlos@coutinho.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '(31) 99111-1111', 'Vendedor',          'vendedor',    'ativo'),
(1, 'Ana Projetista',    '222.333.444-55', 'ana@coutinho.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '(31) 99222-2222', 'Projetista Sênior', 'projetista',  'ativo'),
(1, 'João Estoque',      '333.444.555-66', 'joao@coutinho.com',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '(31) 99333-3333', 'Almoxarife',        'estoque',     'ativo'),
(1, 'Pedro Montador',    '444.555.666-77', 'pedro@coutinho.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '(31) 99444-4444', 'Montador',          'montador',    'ativo'),
(1, 'Fernanda Financ.',  '555.666.777-88', 'fernanda@coutinho.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '(31) 99555-5555', 'Financeiro',        'financeiro',  'ativo');

-- ------------------------------------------------------------
-- Clientes
-- ------------------------------------------------------------
INSERT INTO `clientes` (id_empresa, nome, tipo, cpf_cnpj, email, whatsapp, observacoes) VALUES
(1, 'Roberto Almeida',          'pf', '123.456.789-00', 'roberto@email.com',     '(31) 98001-0001', 'Cliente antigo, exigente com prazos'),
(1, 'Mariana Costa',            'pf', '234.567.890-11', 'mariana@email.com',     '(31) 98002-0002', NULL),
(1, 'Construtora Horizonte',    'pj', '12.345.678/0001-90', 'compras@horizonte.com.br', '(31) 98003-0003', 'Pagamento via boleto 30 dias'),
(1, 'Patrícia Souza',           'pf', '345.678.901-22', 'patricia@email.com',    '(31) 98004-0004', NULL),
(1, 'Lucas Ferreira',           'pf', '456.789.012-33', 'lucas@email.com',       '(31) 98005-0005', 'Indicado pelo Roberto'),
(1, 'Imobiliária Boa Vista',    'pj', '98.765.432/0001-10', 'projetos@boavista.com.br', '(31) 98006-0006', 'Contrato anual renovável'),
(1, 'Tatiane Ribeiro',          'pf', '567.890.123-44', 'tatiane@email.com',     '(31) 98007-0007', NULL),
(1, 'Grupo Construções Minas',  'pj', '11.222.333/0001-44', 'obras@gcminas.com.br', '(31) 98008-0008', NULL);

-- Telefones
INSERT INTO `clientes_telefones` (id_cliente, numero, tipo) VALUES
(2, '(31) 98001-0001', 'celular'),
(2, '(31) 3201-0001', 'fixo'),
(3, '(31) 98002-0002', 'whatsapp'),
(5, '(31) 98004-0004', 'celular'),
(6, '(31) 98005-0005', 'celular');

-- Endereços
INSERT INTO `clientes_enderecos` (id_cliente, logradouro, numero, bairro, cidade, estado, cep, principal) VALUES
(2, 'Rua das Flores',       '120',  'Savassi',         'Belo Horizonte', 'MG', '30130-110', 's'),
(3, 'Av. do Contorno',      '500',  'Centro',          'Belo Horizonte', 'MG', '30110-090', 's'),
(4, 'Rua Pernambuco',       '45',   'Funcionários',    'Belo Horizonte', 'MG', '30130-150', 's'),
(5, 'Rua Paraíba',          '700',  'Savassi',         'Belo Horizonte', 'MG', '30130-140', 's'),
(6, 'Rua Sergipe',          '300',  'Savassi',         'Belo Horizonte', 'MG', '30130-170', 's'),
(7, 'Av. Afonso Pena',      '1000', 'Centro',          'Belo Horizonte', 'MG', '30130-001', 's');

-- ------------------------------------------------------------
-- Categorias de estoque
-- ------------------------------------------------------------
INSERT INTO `categorias` (id_empresa, nome) VALUES
(1, 'MDF / MDP'),
(1, 'Ferragens'),
(1, 'Puxadores'),
(1, 'Dobradiças'),
(1, 'Parafusos e Fixadores'),
(1, 'Fita de Borda'),
(1, 'Cola e Adesivos'),
(1, 'Acessórios Diversos');

-- ------------------------------------------------------------
-- Produtos
-- id_unidade_controle / id_unidade_compra (ver tabela unidades_medida)
-- 1=un, 2=m, 3=m2, 5=kg, 6=l, 7=cx, 8=pct, 9=rolo, 10=chp, 11=gal
-- ------------------------------------------------------------
INSERT INTO `produtos` (id_empresa, id_categoria, codigo, nome, id_unidade_controle, id_unidade_compra, fator_conversao, quantidade_atual, estoque_minimo, custo_unitario) VALUES
-- MDF/MDP (chapa = 2,75 m²)
(1, 1, 'MDF-18B', 'MDF 18mm Branco TX',         3, 10, 2.75, 42.00, 10.00, 89.90),
(1, 1, 'MDF-15B', 'MDF 15mm Branco TX',         3, 10, 2.75, 28.00,  8.00, 79.90),
(1, 1, 'MDF-06B', 'MDF 6mm Branco TX (Fundo)',  3, 10, 2.75, 55.00, 15.00, 39.90),
(1, 1, 'MDP-15C', 'MDP 15mm Cru',               3, 10, 2.75, 12.00,  5.00, 59.90),

-- Ferragens
(1, 2, 'COR-026', 'Corrediça Telescópica 400mm', 1, 7,  10,   80.00, 20.00,  8.50),
(1, 2, 'COR-035', 'Corrediça Telescópica 500mm', 1, 7,  10,   60.00, 20.00,  9.80),
(1, 2, 'SUS-45',  'Suporte Prateleira 45mm',     1, 8,  50,  350.00, 100.00, 0.35),

-- Puxadores
(1, 3, 'PUX-ALC', 'Puxador Alumínio Cielo 96mm', 1, 1,   1,   45.00, 10.00, 12.90),
(1, 3, 'PUX-INO', 'Puxador Inox Escovado 128mm', 1, 1,   1,   30.00, 10.00, 18.50),

-- Dobradiças
(1, 4, 'DOB-35C', 'Dobradiça Caneco 35mm c/ Amortecedor', 1, 7, 10, 120.00, 30.00, 3.20),
(1, 4, 'DOB-26S', 'Dobradiça 26° Curva',                  1, 7, 10,  80.00, 20.00, 2.90),

-- Parafusos
(1, 5, 'PAR-400', 'Parafuso Confirmat 7x50mm',    1, 8, 100,  800.00, 200.00, 0.08),
(1, 5, 'PAR-MDF', 'Parafuso MDF 3,5x30mm',        1, 8, 100, 1200.00, 300.00, 0.05),

-- Fita de borda (rolo = 50 metros)
(1, 6, 'FIT-BRA', 'Fita de Borda PVC Branca 22mm',   2, 9, 50, 150.00, 50.00, 0.45),
(1, 6, 'FIT-CAR', 'Fita de Borda PVC Carvalho 22mm', 2, 9, 50,  80.00, 30.00, 0.65),

-- Cola
(1, 7, 'COL-PVA', 'Cola PVA Madeirite 1kg',  5, 7,  12,  36.00,  12.00, 8.90),
(1, 7, 'COL-CON', 'Cola de Contato 850ml',   6, 1,   1,  18.00,   6.00, 24.90);

-- ------------------------------------------------------------
-- Ferramentas
-- ------------------------------------------------------------
INSERT INTO `ferramentas` (id_empresa, nome, patrimonio, categoria, marca, modelo, estado, status) VALUES
(1, 'Serra Circular de Bancada',   'PAT-001', 'Elétrica',  'Makita',   'HS7601',    'otimo',   'disponivel'),
(1, 'Furadeira de Impacto',        'PAT-002', 'Elétrica',  'Bosch',    'GSB 13 RE', 'bom',     'disponivel'),
(1, 'Parafusadeira a Bateria',     'PAT-003', 'Elétrica',  'DeWalt',   'DCD791',    'bom',     'em_uso'),
(1, 'Lixadeira Orbital',           'PAT-004', 'Elétrica',  'Makita',   'BO5041',    'bom',     'disponivel'),
(1, 'Grampeador Pneumático',       'PAT-005', 'Pneumática','Schulz',   'SF400',     'regular', 'disponivel'),
(1, 'Nível a Laser',               'PAT-006', 'Medição',   'Bosch',    'GLL 2-10',  'otimo',   'em_uso'),
(1, 'Trena Digital 50m',           'PAT-007', 'Medição',   'Leica',    'DISTO D2',  'bom',     'disponivel'),
(1, 'Jogo de Chaves Combinadas',   'PAT-008', 'Manual',    'Tramontina','—',         'bom',     'disponivel'),
(1, 'Esquadro de Alumínio 60cm',   'PAT-009', 'Manual',    'Stanley',  '—',         'bom',     'disponivel'),
(1, 'Compressor de Ar 50L',        'PAT-010', 'Pneumática','Schulz',   'CSI 8.5/50','otimo',   'disponivel');

-- Retirada das ferramentas em uso (PAT-003 e PAT-006) pelo Pedro Montador (id=5)
INSERT INTO `movimentacoes_ferramentas` (id_empresa, id_ferramenta, tipo, id_usuario, previsao_devolucao) VALUES
(1, 3, 'retirada', 5, DATE_ADD(CURDATE(), INTERVAL 3 DAY)),
(1, 6, 'retirada', 5, DATE_ADD(CURDATE(), INTERVAL 1 DAY));

-- ------------------------------------------------------------
-- Orçamentos
-- ------------------------------------------------------------
INSERT INTO `orcamentos` (id_empresa, id_cliente, id_usuario, descricao, mao_de_obra, transporte, desconto, valor_total, prazo_dias, validade_dias, status, observacoes) VALUES
-- Aprovado (será convertido em pedido)
(1, 2, 2, 'Cozinha completa com ilha e armários superiores', 1800.00, 150.00, 0.00,   7450.00, 30, 15, 'aprovado',       'Cliente solicitou prazo máximo de 30 dias'),
-- Enviado
(1, 3, 2, 'Escritório — 4 estações de trabalho planejadas',  2400.00, 200.00, 300.00, 9800.00, 45, 20, 'enviado',        'Aguardando aprovação da diretoria'),
-- Em elaboração
(1, 4, 2, 'Quarto casal — guarda-roupa 6 portas e criados',  1200.00,  80.00,   0.00, 4980.00, 25, 15, 'em_elaboracao',  NULL),
-- Recusado
(1, 5, 2, 'Home office completo',                             900.00,  60.00,   0.00, 3200.00, 20, 10, 'recusado',       'Cliente optou por outro fornecedor'),
-- Aprovado (outro)
(1, 6, 2, 'Recepção — balcão e armários de arquivo',         1600.00, 180.00, 250.00, 6530.00, 35, 30, 'aprovado',       'Imobiliária — projeto para novo escritório');

-- Itens do orçamento 1 (cozinha)
INSERT INTO `orcamento_itens` (id_orcamento, descricao, quantidade, valor_unitario, valor_total) VALUES
(1, 'Armário inferior com gavetas (módulo 60cm)',  4, 650.00, 2600.00),
(1, 'Armário superior (módulo 60cm)',              6, 420.00, 2520.00),
(1, 'Ilha central com tampo',                      1, 380.00,  380.00);

-- Itens do orçamento 2 (escritório)
INSERT INTO `orcamento_itens` (id_orcamento, descricao, quantidade, valor_unitario, valor_total) VALUES
(2, 'Estação de trabalho em L com gaveteiro',  4, 1875.00, 7500.00),
(2, 'Armário aéreo suspenso',                  4,  250.00, 1000.00);

-- Itens do orçamento 3 (quarto)
INSERT INTO `orcamento_itens` (id_orcamento, descricao, quantidade, valor_unitario, valor_total) VALUES
(3, 'Guarda-roupa 6 portas com espelho', 1, 2800.00, 2800.00),
(3, 'Criado-mudo com gaveta (par)',      1,  900.00,  900.00);

-- Itens do orçamento 5 (recepção)
INSERT INTO `orcamento_itens` (id_orcamento, descricao, quantidade, valor_unitario, valor_total) VALUES
(5, 'Balcão de recepção em L',            1, 2800.00, 2800.00),
(5, 'Armário de arquivo 4 gavetas',       3,  400.00, 1200.00);

-- ------------------------------------------------------------
-- Pedidos (gerados a partir dos orçamentos aprovados)
-- ------------------------------------------------------------
INSERT INTO `pedidos` (id_empresa, numero, id_cliente, id_orcamento, id_responsavel, status, valor_total, data_previsao, observacoes) VALUES
('1', 'PED-00001', 2, 1, 4, 'producao',             7450.00, DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'Cozinha completa — cliente confirmou medidas'),
('1', 'PED-00002', 6, 5, 4, 'projeto',              6530.00, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Aguardando planta baixa do escritório'),
('1', 'PED-00003', 7, NULL, 2, 'aguardando_aprovacao', 3800.00, DATE_ADD(CURDATE(), INTERVAL 40 DAY), 'Pedido avulso — sem orçamento prévio'),
('1', 'PED-00004', 3, NULL, 4, 'instalacao',         5200.00, DATE_ADD(CURDATE(), INTERVAL  5 DAY), 'Instalação agendada com porteiro'),
('1', 'PED-00005', 8, NULL, 4, 'finalizado',         4100.00, DATE_ADD(CURDATE(), INTERVAL -5 DAY), 'Entregue e assinado pelo cliente');

-- ------------------------------------------------------------
-- Movimentações de estoque
-- ------------------------------------------------------------

-- Entrada de compra (feita pelo João Estoque, id=4)
INSERT INTO `movimentacoes_estoque` (id_empresa, tipo, finalidade, id_usuario, id_usuario_registro, observacao) VALUES
(1, 'entrada', 'compra', 4, 4, 'Compra NF 1234 — Fornecedor Leroy Merlin'),
(1, 'entrada', 'compra', 4, 4, 'Compra NF 1235 — Ferragens e acessórios'),
(1, 'saida',   'producao', 5, 4, 'Separação para PED-00001 — cozinha'),
(1, 'saida',   'instalacao', 5, 5, 'Material instalação PED-00004');

-- Itens da entrada 1 (MDF e fita)
INSERT INTO `movimentacoes_estoque_itens` (id_movimentacao, id_produto, quantidade, id_unidade, quantidade_real, custo_unitario, custo_total) VALUES
(1, 1,  20, 10, 55.00, 89.90, 4945.00),  -- 20 chapas MDF 18mm = 55 m²
(1, 2,  15, 10, 41.25, 79.90, 3296.25),  -- 15 chapas MDF 15mm = 41.25 m²
(1, 3,  10, 10, 27.50, 39.90,  399.00),  -- 10 chapas MDF 6mm
(1, 14,  4,  9, 200.0,  0.45,   90.00),  -- 4 rolos fita branca = 200m
(1, 15,  2,  9, 100.0,  0.65,   65.00);  -- 2 rolos fita carvalho

-- Itens da entrada 2 (ferragens)
INSERT INTO `movimentacoes_estoque_itens` (id_movimentacao, id_produto, quantidade, id_unidade, quantidade_real, custo_unitario, custo_total) VALUES
(2,  5, 5, 7,  50.0, 8.50,  425.00),  -- 5 caixas corrediça 400mm = 50un
(2,  6, 3, 7,  30.0, 9.80,  294.00),  -- 3 caixas corrediça 500mm
(2, 10, 8, 7,  80.0, 3.20,  256.00),  -- 8 caixas dobradiça caneca
(2, 12, 5, 8, 500.0, 0.08,   40.00),  -- 5 pct parafuso confirmat
(2, 16, 3, 7,  36.0, 8.90,   80.10);  -- 3 cx cola PVA

-- Itens da saída 3 (produção PED-00001)
INSERT INTO `movimentacoes_estoque_itens` (id_movimentacao, id_produto, quantidade, id_unidade, quantidade_real, custo_unitario, custo_total) VALUES
(3, 1,  18.50, 3, 18.50, 89.90, 1663.15),  -- 18.5 m² MDF 18mm
(3, 2,   8.25, 3,  8.25, 79.90,  659.18),  -- 8.25 m² MDF 15mm
(3, 3,   5.50, 3,  5.50, 39.90,  219.45),  -- 5.5 m² MDF 6mm fundo
(3, 14, 35.00, 2, 35.00,  0.45,   15.75),  -- 35m fita branca
(3, 10, 24.00, 1, 24.00,  3.20,   76.80);  -- 24 dobradiças

-- Itens da saída 4 (instalação PED-00004)
INSERT INTO `movimentacoes_estoque_itens` (id_movimentacao, id_produto, quantidade, id_unidade, quantidade_real, custo_unitario, custo_total) VALUES
(4,  8, 12, 1, 12.00, 12.90, 154.80),  -- 12 puxadores alumínio
(4, 12, 80, 1, 80.00,  0.08,   6.40),  -- 80 parafusos confirmat
(4, 13, 60, 1, 60.00,  0.05,   3.00);  -- 60 parafusos MDF

-- Atualiza saldos manualmente para refletir as movimentações acima
UPDATE produtos SET quantidade_atual = quantidade_atual - 18.50 WHERE id = 1 AND id_empresa = 1;
UPDATE produtos SET quantidade_atual = quantidade_atual -  8.25 WHERE id = 2 AND id_empresa = 1;
UPDATE produtos SET quantidade_atual = quantidade_atual -  5.50 WHERE id = 3 AND id_empresa = 1;
UPDATE produtos SET quantidade_atual = quantidade_atual - 35.00 WHERE id = 14 AND id_empresa = 1;
UPDATE produtos SET quantidade_atual = quantidade_atual - 24.00 WHERE id = 10 AND id_empresa = 1;
UPDATE produtos SET quantidade_atual = quantidade_atual - 12.00 WHERE id = 8  AND id_empresa = 1;
UPDATE produtos SET quantidade_atual = quantidade_atual - 80.00 WHERE id = 12 AND id_empresa = 1;
UPDATE produtos SET quantidade_atual = quantidade_atual - 60.00 WHERE id = 13 AND id_empresa = 1;
