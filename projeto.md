# 📦 Sistema de Gestão para Fábrica de Móveis Planejados

## 📌 Objetivo do Projeto
Desenvolver um sistema completo para gestão operacional, comercial e de estoque de uma fábrica de móveis planejados, permitindo controle total desde o orçamento até a instalação e manutenção, com rastreabilidade de materiais, custos e ferramentas.

---

## 🧩 Módulos do Sistema

### 1. Cadastro de Clientes
Cadastro completo com:

- Nome / Razão Social
- CPF/CNPJ
- Telefones (múltiplos)
- WhatsApp
- E-mail
- Endereços (múltiplos)
- Observações
- Histórico de pedidos
- Anexos (fotos, medições, documentos)

---

### 2. Cadastro de Usuários/Colaboradores

#### Dados:
- Nome
- CPF
- Telefone
- Cargo
- Setor
- Status (ativo/inativo)

#### Perfis:
- Administrador
- Vendedor
- Projetista
- Estoque
- Montador
- Financeiro

#### Permissões:
- Controle de acesso por módulo
- Ações específicas (ex: dar baixa em estoque, aprovar orçamento)

---

### 3. Módulo de Estoque

#### Tipos de Itens:
- MDF/MDP
- Ferragens
- Puxadores
- Dobradiças
- Parafusos
- Fita de borda
- Cola
- Acessórios
- Itens diversos

---

## 📏 Controle de Unidades (ESSENCIAL)

O sistema deve permitir:

### Unidade de Compra:
- Caixa
- Pacote
- Rolo
- Chapa
- Galão

### Unidade de Controle (Interna):
- Unidade (un)
- Metro (m)
- m²
- Litro
- Kg

### Conversão:
Exemplo:
- 1 caixa = 100 unidades
- 1 rolo = 50 metros

### Regras:
- Entrada pode ser em embalagem
- Saída sempre na unidade real usada
- Conversão automática
- Permitir fracionamento

---

### 4. Movimentação de Estoque

#### Tipos:
- Entrada
- Saída
- Devolução
- Ajuste

#### Finalidade da Saída:
- Produção
- Instalação
- Manutenção
- Assistência técnica
- Perda/Avaria
- Uso interno

#### Campos:
- Produto
- Quantidade
- Unidade
- Conversão automática
- Pedido vinculado (opcional)
- Ordem de manutenção (opcional)
- Colaborador responsável
- Data/hora
- Custo unitário
- Custo total

---

### 5. Controle de Ferramentas

#### Cadastro:
- Nome
- Código/patrimônio
- Categoria
- Marca/modelo
- Estado
- Status

#### Fluxo:
- Retirada
- Registro de responsável
- Data e hora
- Previsão de devolução
- Devolução
- Registro de dano

---

### 6. Orçamentos

#### Dados:
- Cliente
- Descrição do projeto
- Materiais previstos
- Mão de obra
- Transporte
- Desconto
- Valor total
- Prazo
- Validade

#### Status:
- Em elaboração
- Enviado
- Aprovado
- Recusado

#### Funcionalidades:
- Gerar PDF
- Converter em pedido

---

### 7. Pedidos / Serviços

#### Dados:
- Número do pedido
- Cliente
- Origem (orçamento)
- Responsáveis
- Datas
- Valor
- Observações

#### Etapas:
- Aguardando aprovação
- Projeto
- Produção
- Separação
- Instalação
- Finalizado

---

### 8. Ordem de Manutenção

#### Dados:
- Cliente
- Pedido original (opcional)
- Motivo
- Data
- Responsável

#### Controle:
- Materiais usados
- Custo da manutenção
- Histórico

---

## 🔄 Fluxo do Sistema

### Fluxo Comercial
1. Cadastro do cliente
2. Criação do orçamento
3. Aprovação
4. Conversão em pedido

### Fluxo Operacional
5. Separação de materiais
6. Baixa de estoque (instalação ou produção)
7. Execução do serviço
8. Devolução de sobras (se houver)
9. Finalização

### Fluxo de Manutenção
1. Abertura de ordem
2. Saída de materiais
3. Execução
4. Encerramento

---

## 📊 Dashboard

- Pedidos em andamento
- Orçamentos pendentes
- Estoque baixo
- Ferramentas em uso
- Pedidos atrasados
- Consumo de materiais

---

## 📈 Relatórios

- Estoque atual
- Itens abaixo do mínimo
- Movimentações
- Consumo por pedido
- Custo por pedido
- Materiais usados em manutenção
- Ferramentas não devolvidas

---

## 🧠 Regras de Negócio

- Toda saída deve ter finalidade
- Saídas devem ser vinculadas (pedido ou manutenção)
- Registrar responsável por toda movimentação
- Permitir devolução parcial
- Controlar custo no momento da saída
- Alertar estoque mínimo
- Bloquear alterações indevidas
- Histórico completo obrigatório

---

## 🗄️ Estrutura de Banco (Simplificada)

### Principais Tabelas:
- clientes
- clientes_enderecos
- clientes_telefones
- usuarios
- colaboradores
- produtos
- categorias
- unidades_medida
- produto_conversoes
- movimentacoes_estoque
- movimentacoes_estoque_itens
- ferramentas
- movimentacoes_ferramentas
- orcamentos
- orcamento_itens
- pedidos
- pedido_itens
- ordens_manutencao

---

## 🚀 Fases do Projeto

### Fase 1 (MVP)
- Clientes
- Usuários
- Estoque
- Ferramentas
- Orçamentos
- Pedidos

### Fase 2
- Relatórios
- Dashboard
- Permissões avançadas
- Controle de consumo

### Fase 3
- Compras
- Financeiro

---

## 🎯 Resultado Esperado

- Controle total do estoque
- Rastreabilidade de materiais
- Redução de perdas
- Controle de custos por pedido
- Gestão eficiente de instalações e manutenção
- Organização completa da operação

---
