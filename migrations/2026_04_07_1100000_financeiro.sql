-- Categorias financeiras
CREATE TABLE IF NOT EXISTS categorias_financeiro (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa INT UNSIGNED NOT NULL,
    nome       VARCHAR(100) NOT NULL,
    tipo       ENUM('pagar','receber','ambos') NOT NULL DEFAULT 'ambos',
    excluido   ENUM('s','n') NOT NULL DEFAULT 'n',
    INDEX idx_catfin_empresa (id_empresa),
    CONSTRAINT fk_catfin_empresa FOREIGN KEY (id_empresa) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Lançamentos (contas a pagar e a receber unificados)
CREATE TABLE IF NOT EXISTS lancamentos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa      INT UNSIGNED NOT NULL,
    tipo            ENUM('pagar','receber') NOT NULL,
    descricao       VARCHAR(255) NOT NULL,
    valor           DECIMAL(12,2) NOT NULL DEFAULT 0,
    data_vencimento DATE NOT NULL,
    data_pagamento  DATE NULL,
    status          ENUM('pendente','pago','cancelado') NOT NULL DEFAULT 'pendente',
    id_categoria    INT UNSIGNED NULL,
    id_cliente      INT UNSIGNED NULL,
    id_fornecedor   INT UNSIGNED NULL,
    id_pedido       INT UNSIGNED NULL,
    id_ordem_compra INT UNSIGNED NULL,
    observacoes     TEXT NULL,
    id_usuario      INT UNSIGNED NULL,
    excluido        ENUM('s','n') NOT NULL DEFAULT 'n',
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_lanc_empresa_tipo   (id_empresa, tipo, status),
    INDEX idx_lanc_vencimento     (id_empresa, data_vencimento),
    CONSTRAINT fk_lanc_empresa    FOREIGN KEY (id_empresa)      REFERENCES empresas(id),
    CONSTRAINT fk_lanc_categoria  FOREIGN KEY (id_categoria)    REFERENCES categorias_financeiro(id),
    CONSTRAINT fk_lanc_cliente    FOREIGN KEY (id_cliente)       REFERENCES clientes(id),
    CONSTRAINT fk_lanc_fornecedor FOREIGN KEY (id_fornecedor)   REFERENCES fornecedores(id),
    CONSTRAINT fk_lanc_pedido     FOREIGN KEY (id_pedido)        REFERENCES pedidos(id),
    CONSTRAINT fk_lanc_oc        FOREIGN KEY (id_ordem_compra)  REFERENCES ordens_compra(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seeds categorias empresa 1
INSERT IGNORE INTO categorias_financeiro (id_empresa, nome, tipo) VALUES
(1, 'Matéria Prima',        'pagar'),
(1, 'Fornecedores',         'pagar'),
(1, 'Salários',             'pagar'),
(1, 'Aluguel',              'pagar'),
(1, 'Energia Elétrica',     'pagar'),
(1, 'Água e Saneamento',    'pagar'),
(1, 'Manutenção',           'pagar'),
(1, 'Impostos e Taxas',     'pagar'),
(1, 'Outros (Pagar)',       'pagar'),
(1, 'Venda de Móveis',      'receber'),
(1, 'Serviços de Montagem', 'receber'),
(1, 'Outros (Receber)',     'receber');

-- Seed lançamentos de exemplo (empresa 1)
INSERT IGNORE INTO lancamentos (id_empresa, tipo, descricao, valor, data_vencimento, status, id_categoria) VALUES
(1, 'pagar',   'Compra MDF – Lote 04/2026',     3500.00, '2026-04-15', 'pendente', 1),
(1, 'pagar',   'Aluguel Galpão – Abril/2026',    2200.00, '2026-04-10', 'pago',     4),
(1, 'pagar',   'Energia Elétrica – Março/2026',   480.00, '2026-04-05', 'pago',     5),
(1, 'pagar',   'Salários – Março/2026',          8500.00, '2026-04-05', 'pago',     3),
(1, 'pagar',   'Fornecedor Ferragens – NF 210',   750.00, '2026-04-20', 'pendente', 2),
(1, 'receber', 'Pedido PD-2026-0001 – Cliente A', 12000.00, '2026-04-30', 'pendente', 10),
(1, 'receber', 'Pedido PD-2026-0002 – Cliente B',  8500.00, '2026-04-25', 'pendente', 10),
(1, 'receber', 'Serviço Montagem – Cliente C',     1200.00, '2026-04-18', 'pago',     11),
(1, 'receber', 'Entrada Pedido PD-2026-0003',      5000.00, '2026-03-20', 'pago',     10),
(1, 'pagar',   'Manutenção Máquinas – Março',       320.00, '2026-03-28', 'pago',     7);

-- Atualiza data_pagamento nos pagos
UPDATE lancamentos SET data_pagamento = '2026-04-10' WHERE descricao = 'Aluguel Galpão – Abril/2026' AND id_empresa = 1;
UPDATE lancamentos SET data_pagamento = '2026-04-05' WHERE descricao = 'Energia Elétrica – Março/2026' AND id_empresa = 1;
UPDATE lancamentos SET data_pagamento = '2026-04-05' WHERE descricao = 'Salários – Março/2026' AND id_empresa = 1;
UPDATE lancamentos SET data_pagamento = '2026-04-18' WHERE descricao = 'Serviço Montagem – Cliente C' AND id_empresa = 1;
UPDATE lancamentos SET data_pagamento = '2026-03-20' WHERE descricao = 'Entrada Pedido PD-2026-0003' AND id_empresa = 1;
UPDATE lancamentos SET data_pagamento = '2026-03-28' WHERE descricao = 'Manutenção Máquinas – Março' AND id_empresa = 1;
