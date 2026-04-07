USE `coutinho_moveis`;

CREATE TABLE IF NOT EXISTS `ordens_manutencao_itens` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_ordem`        INT UNSIGNED NOT NULL,
    `id_produto`      INT UNSIGNED DEFAULT NULL  COMMENT 'NULL = item avulso (sem vínculo com estoque)',
    `descricao`       VARCHAR(255) NOT NULL,
    `quantidade`      DECIMAL(10,4) NOT NULL DEFAULT '1.0000',
    `id_unidade`      INT UNSIGNED DEFAULT NULL,
    `custo_unitario`  DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    `custo_total`     DECIMAL(10,2) NOT NULL DEFAULT '0.00',
    PRIMARY KEY (`id`),
    KEY `fk_omi_ordem`    (`id_ordem`),
    KEY `fk_omi_produto`  (`id_produto`),
    KEY `fk_omi_unidade`  (`id_unidade`),
    CONSTRAINT `fk_omi_ordem`   FOREIGN KEY (`id_ordem`)   REFERENCES `ordens_manutencao` (`id`),
    CONSTRAINT `fk_omi_produto` FOREIGN KEY (`id_produto`) REFERENCES `produtos` (`id`),
    CONSTRAINT `fk_omi_unidade` FOREIGN KEY (`id_unidade`) REFERENCES `unidades_medida` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
