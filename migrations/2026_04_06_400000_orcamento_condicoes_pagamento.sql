USE `coutinho_moveis`;

ALTER TABLE `orcamentos`
    ADD COLUMN `condicoes_pagamento` TEXT DEFAULT NULL
        COMMENT 'Ex: 50% na aprovação, 50% na entrega'
        AFTER `observacoes`;
