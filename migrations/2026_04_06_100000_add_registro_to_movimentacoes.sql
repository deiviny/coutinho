-- Separa quem executou a movimentação de quem a registrou no sistema
ALTER TABLE `movimentacoes_estoque`
    ADD COLUMN `id_usuario_registro` INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'Usuário que registrou no sistema (pode diferir do executor)'
        AFTER `id_usuario`,
    ADD CONSTRAINT `fk_mov_usuario_registro`
        FOREIGN KEY (`id_usuario_registro`) REFERENCES `usuarios` (`id`);
