USE `coutinho_moveis`;

-- ----------------------------------------------------------------
-- Ordens de Manutenção
-- ----------------------------------------------------------------
INSERT INTO `ordens_manutencao`
    (id_empresa, id_cliente, id_pedido, id_responsavel, motivo, status, custo_total, data_agendada, data_execucao, observacoes)
VALUES
    -- 1: encerrada, vinculada ao pedido 1
    (1, 1, 1, 5, 'Dobradiça do armário de cozinha soltou após instalação. Cliente relatou que porta não fecha corretamente.',
     'encerrada', 45.00, '2026-03-10', '2026-03-11',
     'Substituídas 2 dobradiças. Serviço concluído sem pendências.'),

    -- 2: encerrada, sem pedido
    (1, 2, NULL, 5, 'Gaveta da bancada do banheiro travando. Corrediça danificada durante o transporte.',
     'encerrada', 120.00, '2026-03-15', '2026-03-16',
     'Corrediça telescópica substituída. Cliente satisfeito.'),

    -- 3: em execução, vinculada ao pedido 2
    (1, 3, 2, 5, 'Painel lateral do guarda-roupa com folga visível. MDF levemente empenado.',
     'em_execucao', 85.50, '2026-04-07', NULL,
     'Aguardando corte de nova peça em MDF 15mm.'),

    -- 4: aberta
    (1, 4, NULL, 5, 'Puxador do módulo inferior da cozinha caiu. Parafuso de fixação rompeu.',
     'aberta', 18.00, '2026-04-08', NULL, NULL),

    -- 5: aberta, vinculada ao pedido 3
    (1, 5, 3, 5, 'Porta de correr do closet saindo do trilho. Trilho superior desalinhado.',
     'aberta', 65.00, '2026-04-09', NULL,
     'Possível problema na fixação do trilho na parede.');

-- ----------------------------------------------------------------
-- Itens de cada ordem
-- ----------------------------------------------------------------

-- Ordem 1: dobradiças
INSERT INTO `ordens_manutencao_itens` (id_ordem, descricao, quantidade, custo_unitario, custo_total)
VALUES
    (1, 'Dobradiça 35mm com amortecedor', 2, 18.00, 36.00),
    (1, 'Parafuso chipboard 3.5x16mm',   8,  0.50,  4.00),
    (1, 'Mão de obra - visita técnica',  1,  5.00,  5.00);

-- Ordem 2: corrediça
INSERT INTO `ordens_manutencao_itens` (id_ordem, descricao, quantidade, custo_unitario, custo_total)
VALUES
    (2, 'Corrediça telescópica 450mm',   2, 45.00, 90.00),
    (2, 'Parafuso chipboard 3.5x16mm',  12,  0.50,  6.00),
    (2, 'Mão de obra - visita técnica',  1, 24.00, 24.00);

-- Ordem 3: MDF
INSERT INTO `ordens_manutencao_itens` (id_ordem, descricao, quantidade, custo_unitario, custo_total)
VALUES
    (3, 'MDF 15mm BP Branco TX - chapa', 0.5, 120.00, 60.00),
    (3, 'Fita de borda 22mm branca (m)',   1.5,  3.00,  4.50),
    (3, 'Cola contato 500ml',             0.5, 42.00, 21.00);

-- Ordem 4: puxador
INSERT INTO `ordens_manutencao_itens` (id_ordem, descricao, quantidade, custo_unitario, custo_total)
VALUES
    (4, 'Puxador zamak 128mm prata escovado', 1, 15.00, 15.00),
    (4, 'Parafuso M4 x 32mm',               2,  1.50,  3.00);

-- Ordem 5: trilho
INSERT INTO `ordens_manutencao_itens` (id_ordem, descricao, quantidade, custo_unitario, custo_total)
VALUES
    (5, 'Trilho superior porta de correr 1.80m', 1, 55.00, 55.00),
    (5, 'Parafuso sextavado M6 x 30mm',          4,  1.50,  6.00),
    (5, 'Buchas plásticas 6mm',                  4,  1.00,  4.00);
