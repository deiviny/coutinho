-- Tabela de anexos dos clientes
CREATE TABLE IF NOT EXISTS clientes_anexos (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_empresa      INT UNSIGNED NOT NULL,
    id_cliente      INT UNSIGNED NOT NULL,
    nome_original   VARCHAR(255) NOT NULL,
    nome_arquivo    VARCHAR(100) NOT NULL,
    tipo_mime       VARCHAR(100) NOT NULL,
    tamanho         INT UNSIGNED NOT NULL DEFAULT 0,
    id_usuario      INT UNSIGNED NULL,
    criado_em       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_empresa_cliente (id_empresa, id_cliente),
    CONSTRAINT fk_anexos_cliente  FOREIGN KEY (id_cliente) REFERENCES clientes(id),
    CONSTRAINT fk_anexos_empresa  FOREIGN KEY (id_empresa) REFERENCES empresas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
