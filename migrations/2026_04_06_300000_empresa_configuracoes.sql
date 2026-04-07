USE `coutinho_moveis`;

-- Campos adicionais na tabela empresas
ALTER TABLE `empresas`
    ADD COLUMN `celular`       VARCHAR(20)  DEFAULT NULL AFTER `telefone`,
    ADD COLUMN `site`          VARCHAR(120) DEFAULT NULL AFTER `email`,
    ADD COLUMN `logradouro`    VARCHAR(200) DEFAULT NULL AFTER `site`,
    ADD COLUMN `numero`        VARCHAR(10)  DEFAULT NULL AFTER `logradouro`,
    ADD COLUMN `complemento`   VARCHAR(80)  DEFAULT NULL AFTER `numero`,
    ADD COLUMN `bairro`        VARCHAR(80)  DEFAULT NULL AFTER `complemento`,
    ADD COLUMN `cidade`        VARCHAR(80)  DEFAULT NULL AFTER `bairro`,
    ADD COLUMN `estado`        CHAR(2)      DEFAULT NULL AFTER `cidade`,
    ADD COLUMN `cep`           VARCHAR(9)   DEFAULT NULL AFTER `estado`,
    ADD COLUMN `logo`          VARCHAR(255) DEFAULT NULL COMMENT 'Caminho relativo do arquivo de logo' AFTER `cep`,
    ADD COLUMN `atualizado_em` DATETIME     DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER `logo`;

-- Contas bancárias da empresa
CREATE TABLE IF NOT EXISTS `empresa_contas_bancarias` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa`      INT UNSIGNED NOT NULL,
    `banco`           VARCHAR(100) NOT NULL,
    `agencia`         VARCHAR(20)  DEFAULT NULL,
    `conta`           VARCHAR(30)  DEFAULT NULL,
    `tipo`            ENUM('corrente','poupanca','pagamento') NOT NULL DEFAULT 'corrente',
    `titular`         VARCHAR(150) DEFAULT NULL,
    `cpf_cnpj`        VARCHAR(18)  DEFAULT NULL,
    `pix_chave`       VARCHAR(150) DEFAULT NULL,
    `pix_tipo`        ENUM('cpf','cnpj','email','telefone','aleatoria') DEFAULT NULL,
    `principal`       ENUM('s','n') NOT NULL DEFAULT 'n',
    `excluido`        ENUM('s','n') NOT NULL DEFAULT 'n',
    `criado_em`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em`   DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_conta_empresa` (`id_empresa`),
    CONSTRAINT `fk_conta_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tokens de API
CREATE TABLE IF NOT EXISTS `empresa_tokens_api` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_empresa`  INT UNSIGNED NOT NULL,
    `servico`     VARCHAR(40)  NOT NULL COMMENT 'Ex: asaas, zapsign, whatsapp',
    `nome`        VARCHAR(80)  NOT NULL COMMENT 'Nome amigável do token',
    `token`       TEXT         NOT NULL,
    `ambiente`    ENUM('producao','sandbox','homologacao') NOT NULL DEFAULT 'producao',
    `ativo`       ENUM('s','n') NOT NULL DEFAULT 's',
    `excluido`    ENUM('s','n') NOT NULL DEFAULT 'n',
    `criado_em`   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `atualizado_em` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `fk_token_empresa` (`id_empresa`),
    CONSTRAINT `fk_token_empresa` FOREIGN KEY (`id_empresa`) REFERENCES `empresas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
