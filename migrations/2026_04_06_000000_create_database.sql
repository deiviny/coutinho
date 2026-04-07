-- ============================================================
-- Migration: Criação completa do banco de dados
-- Data: 2026-04-06
-- Sistema: Coutinho Móveis — Gestão de Fábrica de Móveis Planejados
-- ============================================================

CREATE DATABASE IF NOT EXISTS `coutinho_moveis`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `coutinho_moveis`;

-- ------------------------------------------------------------
-- Empresas (multi-tenant)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `empresas` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome`       VARCHAR(150) NOT NULL,
    `cnpj`       VARCHAR(18)  DEFAULT NULL,
    `telefone`   VARCHAR(20)  DEFAULT NULL,
    `email`      VARCHAR(120) DEFAULT NULL,
    `status`     ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
    `criado_em`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `empresas` (`id`, `nome`) VALUES (1, 'Coutinho Móveis Planejados');

-- ------------------------------------------------------------
-- Usuários / Colaboradores
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuarios` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa`  INT UNSIGNED NOT NULL,
    `nome`        VARCHAR(120) NOT NULL,
    `cpf`         VARCHAR(14)  DEFAULT NULL,
    `email`       VARCHAR(120) NOT NULL,
    `senha`       VARCHAR(255) NOT NULL,
    `telefone`    VARCHAR(20)  DEFAULT NULL,
    `cargo`       VARCHAR(80)  DEFAULT NULL,
    `perfil`      ENUM('administrador','vendedor','projetista','estoque','montador','financeiro') NOT NULL DEFAULT 'vendedor',
    `status`      ENUM('ativo','inativo') NOT NULL DEFAULT 'ativo',
    `excluido`    ENUM('s','n') NOT NULL DEFAULT 'n',
    `criado_em`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_email_empresa` (`email`, `id_empresa`),
    KEY `fk_usuarios_empresa` (`id_empresa`),
    CONSTRAINT `fk_usuarios_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Usuário admin padrão (senha: admin123)
-- Hash gerado com password_hash('admin123', PASSWORD_BCRYPT)
INSERT INTO `usuarios` (`id_empresa`, `nome`, `email`, `senha`, `perfil`)
VALUES (1, 'Administrador', 'admin@coutinho.com',
        '$2y$10$MgKUj3Oc1pGyWE8QjsLRIuoEWrZyJlPFVMNQ5I.qIcY7dStDKwnLi', 'administrador');

-- ------------------------------------------------------------
-- Clientes
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clientes` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa`   INT UNSIGNED NOT NULL,
    `nome`         VARCHAR(150) NOT NULL,
    `tipo`         ENUM('pf','pj') NOT NULL DEFAULT 'pf',
    `cpf_cnpj`     VARCHAR(18)  DEFAULT NULL,
    `email`        VARCHAR(120) DEFAULT NULL,
    `whatsapp`     VARCHAR(20)  DEFAULT NULL,
    `observacoes`  TEXT         DEFAULT NULL,
    `excluido`     ENUM('s','n') NOT NULL DEFAULT 'n',
    `criado_em`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_clientes_empresa` (`id_empresa`),
    CONSTRAINT `fk_clientes_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `clientes_telefones` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_cliente`  INT UNSIGNED NOT NULL,
    `numero`      VARCHAR(20) NOT NULL,
    `tipo`        ENUM('celular','fixo','whatsapp','outro') DEFAULT 'celular',
    PRIMARY KEY (`id`),
    KEY `fk_tel_cliente` (`id_cliente`),
    CONSTRAINT `fk_tel_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `clientes_enderecos` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_cliente`   INT UNSIGNED NOT NULL,
    `logradouro`   VARCHAR(200) NOT NULL,
    `numero`       VARCHAR(10)  DEFAULT NULL,
    `complemento`  VARCHAR(80)  DEFAULT NULL,
    `bairro`       VARCHAR(80)  DEFAULT NULL,
    `cidade`       VARCHAR(80)  DEFAULT NULL,
    `estado`       CHAR(2)      DEFAULT NULL,
    `cep`          VARCHAR(9)   DEFAULT NULL,
    `principal`    ENUM('s','n') NOT NULL DEFAULT 'n',
    PRIMARY KEY (`id`),
    KEY `fk_end_cliente` (`id_cliente`),
    CONSTRAINT `fk_end_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Estoque — Categorias e Unidades
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categorias` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa` INT UNSIGNED NOT NULL,
    `nome`       VARCHAR(80) NOT NULL,
    `excluido`   ENUM('s','n') NOT NULL DEFAULT 'n',
    PRIMARY KEY (`id`),
    KEY `fk_cat_empresa` (`id_empresa`),
    CONSTRAINT `fk_cat_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `unidades_medida` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `sigla`       VARCHAR(10) NOT NULL,
    `descricao`   VARCHAR(50) NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `unidades_medida` (`sigla`, `descricao`) VALUES
('un',   'Unidade'),
('m',    'Metro'),
('m2',   'Metro Quadrado'),
('m3',   'Metro Cúbico'),
('kg',   'Quilograma'),
('l',    'Litro'),
('cx',   'Caixa'),
('pct',  'Pacote'),
('rolo', 'Rolo'),
('chp',  'Chapa'),
('gal',  'Galão');

-- ------------------------------------------------------------
-- Produtos (Estoque)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `produtos` (
    `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa`            INT UNSIGNED NOT NULL,
    `id_categoria`          INT UNSIGNED DEFAULT NULL,
    `codigo`                VARCHAR(30)  DEFAULT NULL,
    `nome`                  VARCHAR(150) NOT NULL,
    `descricao`             TEXT         DEFAULT NULL,
    `id_unidade_controle`   INT UNSIGNED NOT NULL COMMENT 'Unidade de uso real (ex: un, m2)',
    `id_unidade_compra`     INT UNSIGNED NOT NULL COMMENT 'Unidade de entrada (ex: caixa, rolo)',
    `fator_conversao`       DECIMAL(10,4) NOT NULL DEFAULT '1.0000' COMMENT 'Qtd da unidade de controle por unidade de compra',
    `quantidade_atual`      DECIMAL(10,4) NOT NULL DEFAULT '0.0000',
    `estoque_minimo`        DECIMAL(10,4) NOT NULL DEFAULT '0.0000',
    `custo_unitario`        DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `excluido`              ENUM('s','n') NOT NULL DEFAULT 'n',
    `criado_em`             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em`         DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_prod_empresa`   (`id_empresa`),
    KEY `fk_prod_categoria` (`id_categoria`),
    KEY `fk_prod_und_ctrl`  (`id_unidade_controle`),
    KEY `fk_prod_und_cmp`   (`id_unidade_compra`),
    CONSTRAINT `fk_prod_empresa`   FOREIGN KEY (`id_empresa`)          REFERENCES `empresas`       (`id`),
    CONSTRAINT `fk_prod_categoria` FOREIGN KEY (`id_categoria`)        REFERENCES `categorias`     (`id`),
    CONSTRAINT `fk_prod_und_ctrl`  FOREIGN KEY (`id_unidade_controle`) REFERENCES `unidades_medida`(`id`),
    CONSTRAINT `fk_prod_und_cmp`   FOREIGN KEY (`id_unidade_compra`)   REFERENCES `unidades_medida`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Movimentações de Estoque
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `movimentacoes_estoque` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa`      INT UNSIGNED NOT NULL,
    `tipo`            ENUM('entrada','saida','devolucao','ajuste') NOT NULL,
    `finalidade`      ENUM('compra','producao','instalacao','manutencao','assistencia','perda','uso_interno','devolucao') DEFAULT NULL,
    `id_pedido`       INT UNSIGNED DEFAULT NULL,
    `id_manutencao`   INT UNSIGNED DEFAULT NULL,
    `id_usuario`      INT UNSIGNED NOT NULL,
    `observacao`      TEXT         DEFAULT NULL,
    `criado_em`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_mov_empresa`  (`id_empresa`),
    KEY `fk_mov_usuario`  (`id_usuario`),
    CONSTRAINT `fk_mov_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresas` (`id`),
    CONSTRAINT `fk_mov_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `movimentacoes_estoque_itens` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_movimentacao`  INT UNSIGNED NOT NULL,
    `id_produto`       INT UNSIGNED NOT NULL,
    `quantidade`       DECIMAL(10,4) NOT NULL,
    `id_unidade`       INT UNSIGNED NOT NULL,
    `quantidade_real`  DECIMAL(10,4) NOT NULL COMMENT 'Já convertida para unidade de controle',
    `custo_unitario`   DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `custo_total`      DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    PRIMARY KEY (`id`),
    KEY `fk_movi_mov`     (`id_movimentacao`),
    KEY `fk_movi_produto` (`id_produto`),
    CONSTRAINT `fk_movi_mov`     FOREIGN KEY (`id_movimentacao`) REFERENCES `movimentacoes_estoque` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_movi_produto` FOREIGN KEY (`id_produto`)      REFERENCES `produtos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Ferramentas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ferramentas` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa`   INT UNSIGNED NOT NULL,
    `nome`         VARCHAR(120) NOT NULL,
    `patrimonio`   VARCHAR(40)  DEFAULT NULL,
    `categoria`    VARCHAR(60)  DEFAULT NULL,
    `marca`        VARCHAR(60)  DEFAULT NULL,
    `modelo`       VARCHAR(60)  DEFAULT NULL,
    `estado`       ENUM('otimo','bom','regular','ruim') NOT NULL DEFAULT 'bom',
    `status`       ENUM('disponivel','em_uso','manutencao','baixada') NOT NULL DEFAULT 'disponivel',
    `excluido`     ENUM('s','n') NOT NULL DEFAULT 'n',
    `criado_em`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_ferr_empresa` (`id_empresa`),
    CONSTRAINT `fk_ferr_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `movimentacoes_ferramentas` (
    `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa`          INT UNSIGNED NOT NULL,
    `id_ferramenta`       INT UNSIGNED NOT NULL,
    `tipo`                ENUM('retirada','devolucao') NOT NULL,
    `id_usuario`          INT UNSIGNED NOT NULL,
    `id_pedido`           INT UNSIGNED DEFAULT NULL,
    `previsao_devolucao`  DATE         DEFAULT NULL,
    `registro_dano`       TEXT         DEFAULT NULL,
    `criado_em`           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_movf_ferramenta` (`id_ferramenta`),
    KEY `fk_movf_usuario`    (`id_usuario`),
    CONSTRAINT `fk_movf_ferramenta` FOREIGN KEY (`id_ferramenta`) REFERENCES `ferramentas` (`id`),
    CONSTRAINT `fk_movf_usuario`    FOREIGN KEY (`id_usuario`)    REFERENCES `usuarios`    (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Orçamentos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `orcamentos` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa`     INT UNSIGNED NOT NULL,
    `id_cliente`     INT UNSIGNED NOT NULL,
    `id_usuario`     INT UNSIGNED NOT NULL,
    `descricao`      TEXT NOT NULL,
    `mao_de_obra`    DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `transporte`     DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `desconto`       DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `valor_total`    DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `prazo_dias`     INT UNSIGNED  DEFAULT NULL,
    `validade_dias`  INT UNSIGNED  DEFAULT NULL,
    `status`         ENUM('em_elaboracao','enviado','aprovado','recusado') NOT NULL DEFAULT 'em_elaboracao',
    `observacoes`    TEXT          DEFAULT NULL,
    `excluido`       ENUM('s','n') NOT NULL DEFAULT 'n',
    `criado_em`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em`  DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_orc_empresa` (`id_empresa`),
    KEY `fk_orc_cliente` (`id_cliente`),
    KEY `fk_orc_usuario` (`id_usuario`),
    CONSTRAINT `fk_orc_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresas` (`id`),
    CONSTRAINT `fk_orc_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id`),
    CONSTRAINT `fk_orc_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `orcamento_itens` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_orcamento`   INT UNSIGNED NOT NULL,
    `descricao`      VARCHAR(200) NOT NULL,
    `quantidade`     DECIMAL(10,4) NOT NULL DEFAULT '1.0000',
    `id_unidade`     INT UNSIGNED DEFAULT NULL,
    `valor_unitario` DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `valor_total`    DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    PRIMARY KEY (`id`),
    KEY `fk_orci_orcamento` (`id_orcamento`),
    CONSTRAINT `fk_orci_orcamento` FOREIGN KEY (`id_orcamento`) REFERENCES `orcamentos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Pedidos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pedidos` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa`      INT UNSIGNED NOT NULL,
    `numero`          VARCHAR(20)  NOT NULL,
    `id_cliente`      INT UNSIGNED NOT NULL,
    `id_orcamento`    INT UNSIGNED DEFAULT NULL,
    `id_responsavel`  INT UNSIGNED NOT NULL,
    `status`          ENUM('aguardando_aprovacao','projeto','producao','separacao','instalacao','finalizado','cancelado') NOT NULL DEFAULT 'aguardando_aprovacao',
    `valor_total`     DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `data_previsao`   DATE          DEFAULT NULL,
    `data_instalacao` DATE          DEFAULT NULL,
    `observacoes`     TEXT          DEFAULT NULL,
    `excluido`        ENUM('s','n') NOT NULL DEFAULT 'n',
    `criado_em`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em`   DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_numero_empresa` (`numero`, `id_empresa`),
    KEY `fk_ped_empresa`     (`id_empresa`),
    KEY `fk_ped_cliente`     (`id_cliente`),
    KEY `fk_ped_orcamento`   (`id_orcamento`),
    KEY `fk_ped_responsavel` (`id_responsavel`),
    CONSTRAINT `fk_ped_empresa`     FOREIGN KEY (`id_empresa`)    REFERENCES `empresas`   (`id`),
    CONSTRAINT `fk_ped_cliente`     FOREIGN KEY (`id_cliente`)    REFERENCES `clientes`   (`id`),
    CONSTRAINT `fk_ped_orcamento`   FOREIGN KEY (`id_orcamento`)  REFERENCES `orcamentos` (`id`),
    CONSTRAINT `fk_ped_responsavel` FOREIGN KEY (`id_responsavel`) REFERENCES `usuarios`  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Ordens de Manutenção
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ordens_manutencao` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa`     INT UNSIGNED NOT NULL,
    `id_cliente`     INT UNSIGNED NOT NULL,
    `id_pedido`      INT UNSIGNED DEFAULT NULL,
    `id_responsavel` INT UNSIGNED NOT NULL,
    `motivo`         TEXT NOT NULL,
    `status`         ENUM('aberta','em_execucao','encerrada') NOT NULL DEFAULT 'aberta',
    `custo_total`    DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `data_agendada`  DATE DEFAULT NULL,
    `data_execucao`  DATE DEFAULT NULL,
    `observacoes`    TEXT DEFAULT NULL,
    `excluido`       ENUM('s','n') NOT NULL DEFAULT 'n',
    `criado_em`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em`  DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_om_empresa`     (`id_empresa`),
    KEY `fk_om_cliente`     (`id_cliente`),
    KEY `fk_om_pedido`      (`id_pedido`),
    KEY `fk_om_responsavel` (`id_responsavel`),
    CONSTRAINT `fk_om_empresa`     FOREIGN KEY (`id_empresa`)    REFERENCES `empresas` (`id`),
    CONSTRAINT `fk_om_cliente`     FOREIGN KEY (`id_cliente`)    REFERENCES `clientes` (`id`),
    CONSTRAINT `fk_om_pedido`      FOREIGN KEY (`id_pedido`)     REFERENCES `pedidos`  (`id`),
    CONSTRAINT `fk_om_responsavel` FOREIGN KEY (`id_responsavel`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
