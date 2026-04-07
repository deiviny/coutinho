-- Fornecedores
CREATE TABLE IF NOT EXISTS fornecedores (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa  INT UNSIGNED NOT NULL,
    nome        VARCHAR(200) NOT NULL,
    cnpj        VARCHAR(20)  NULL,
    email       VARCHAR(150) NULL,
    telefone    VARCHAR(30)  NULL,
    contato     VARCHAR(100) NULL,
    observacoes TEXT         NULL,
    excluido    ENUM('s','n') NOT NULL DEFAULT 'n',
    criado_em   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_forn_empresa (id_empresa),
    CONSTRAINT fk_forn_empresa FOREIGN KEY (id_empresa) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Ordens de Compra
CREATE TABLE IF NOT EXISTS ordens_compra (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa     INT UNSIGNED NOT NULL,
    id_fornecedor  INT UNSIGNED NOT NULL,
    numero         VARCHAR(20)  NOT NULL,
    status         ENUM('rascunho','enviada','parcial','recebida','cancelada') NOT NULL DEFAULT 'rascunho',
    valor_total    DECIMAL(12,2) NOT NULL DEFAULT 0,
    data_emissao   DATE NULL,
    data_previsao  DATE NULL,
    observacoes    TEXT NULL,
    id_usuario     INT UNSIGNED NULL,
    excluido       ENUM('s','n') NOT NULL DEFAULT 'n',
    criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_oc_empresa (id_empresa),
    UNIQUE KEY uniq_oc_numero (id_empresa, numero),
    CONSTRAINT fk_oc_empresa    FOREIGN KEY (id_empresa)    REFERENCES empresas(id),
    CONSTRAINT fk_oc_fornecedor FOREIGN KEY (id_fornecedor) REFERENCES fornecedores(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Itens das Ordens de Compra
CREATE TABLE IF NOT EXISTS ordens_compra_itens (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_ordem            INT UNSIGNED NOT NULL,
    id_produto          INT UNSIGNED NULL,
    descricao           VARCHAR(255) NOT NULL,
    quantidade          DECIMAL(10,3) NOT NULL DEFAULT 1,
    quantidade_recebida DECIMAL(10,3) NOT NULL DEFAULT 0,
    valor_unitario      DECIMAL(12,2) NOT NULL DEFAULT 0,
    valor_total         DECIMAL(12,2) NOT NULL DEFAULT 0,
    INDEX idx_oci_ordem (id_ordem),
    CONSTRAINT fk_oci_ordem   FOREIGN KEY (id_ordem)   REFERENCES ordens_compra(id) ON DELETE CASCADE,
    CONSTRAINT fk_oci_produto FOREIGN KEY (id_produto) REFERENCES produtos(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed fornecedor padrão (empresa 1)
INSERT IGNORE INTO fornecedores (id_empresa, nome, cnpj, telefone, contato) VALUES
(1, 'Fornecedor Madeiras Silva', '12.345.678/0001-90', '(11) 98765-4321', 'João Silva'),
(1, 'Distribuidora Metais Central', '98.765.432/0001-10', '(11) 97654-3210', 'Maria Oliveira');
