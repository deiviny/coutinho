USE `coutinho_moveis`;

-- Quem realmente pegou/devolveu a ferramenta
-- id_usuario = executor (quem pegou/devolveu)
-- id_usuario_registro = quem registrou no sistema (pode ser diferente)

ALTER TABLE `movimentacoes_ferramentas`
    ADD COLUMN `id_usuario_registro` INT UNSIGNED DEFAULT NULL
        COMMENT 'Usuário que registrou a movimentação no sistema'
        AFTER `id_usuario`,
    ADD COLUMN `observacao` TEXT DEFAULT NULL
        COMMENT 'Observação geral da movimentação'
        AFTER `registro_dano`,
    ADD CONSTRAINT `fk_movf_usuario_registro`
        FOREIGN KEY (`id_usuario_registro`) REFERENCES `usuarios` (`id`);
