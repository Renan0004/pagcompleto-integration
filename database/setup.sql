-- Setup completo do banco PAGCOMPLETO
-- PostgreSQL

-- Criar database (execute manualmente se necessário)
-- CREATE DATABASE pagcompleto;

-- Tabela de situações do pedido
CREATE TABLE IF NOT EXISTS pedido_situacao (
    id INTEGER PRIMARY KEY,
    descricao VARCHAR(50) NOT NULL
);

INSERT INTO pedido_situacao (id, descricao) VALUES 
(1, 'Aguardando Pagamento'),
(2, 'Pagamento Identificado'), 
(3, 'Pedido Cancelado')
ON CONFLICT (id) DO NOTHING;

-- Tabela de formas de pagamento
CREATE TABLE IF NOT EXISTS formas_pagamento (
    id INTEGER PRIMARY KEY,
    descricao VARCHAR(50) NOT NULL
);

INSERT INTO formas_pagamento (id, descricao) VALUES
(1, 'Boleto Bancário'),
(2, 'Depósito Bancário'),
(3, 'Cartão de Crédito')
ON CONFLICT (id) DO NOTHING;

-- Tabela de gateways
CREATE TABLE IF NOT EXISTS gateways (
    id INTEGER PRIMARY KEY,
    descricao VARCHAR(50) NOT NULL,
    endpoint VARCHAR(255) NOT NULL
);

INSERT INTO gateways (id, descricao, endpoint) VALUES
(1, 'PAGCOMPLETO', 'https://api11.ecompleto.com.br/'),
(2, 'CIELO', 'https://api.cielo.com.br/v1/transactions/'),
(3, 'PAGSEGURO', 'https://api.pagseguro.com.br/transactions/')
ON CONFLICT (id) DO NOTHING;

-- Tabela de relação lojas x gateways
CREATE TABLE IF NOT EXISTS lojas_gateway (
    id INTEGER PRIMARY KEY,
    id_loja INTEGER NOT NULL,
    id_gateway INTEGER NOT NULL,
    FOREIGN KEY (id_gateway) REFERENCES gateways(id)
);

INSERT INTO lojas_gateway (id, id_loja, id_gateway) VALUES
(1, 90, 2),
(2, 92, 3), 
(3, 115, 2),
(4, 98, 1),
(5, 97, 1),
(6, 94, 1)
ON CONFLICT (id) DO NOTHING;

-- Tabela de clientes
CREATE TABLE IF NOT EXISTS clientes (
    id INTEGER PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    cpf_cnpj VARCHAR(20) NOT NULL,
    email VARCHAR(255) NOT NULL,
    tipo_pessoa CHAR(1) NOT NULL,
    data_nasc DATE NOT NULL,
    id_loja INTEGER NOT NULL
);

INSERT INTO clientes (id, nome, cpf_cnpj, email, tipo_pessoa, data_nasc, id_loja) VALUES
(8796, 'Emanuelly Alice Alessandra de Paula', '96446953722', 'emanuellyalice@ecompleto.com.br', 'F', '1988-01-18', 90),
(5789, 'Renato Ryan Lopes', '78891957615', 'renato_ryan@ecompleto.com.br', 'F', '1947-02-08', 92),
(6748, 'Kauê Bryan Souza', '55782338806', 'kauesouza@ecompleto.com.br', 'F', '1945-06-27', 90),
(6872, 'Samuel Emanuel Castro', '85673855800', 'samuel.castro@ecompleto.com.br', 'F', '1988-11-05', 115),
(6716, 'Raquel Nicole Moura', '36118844720', 'raquelnicole_moura@ecompleto.com.br', 'F', '1990-02-20', 98),
(4802, 'Fernando Julio Ramos', '20499776461', 'fernando_julio99@ecompleto.com.br', 'F', '1999-09-11', 97),
(9484, 'Kevin Yuri Pedro Lopes', '95829123088', 'kevinpedro@ecompleto.com.br', 'F', '1996-06-03', 94),
(1830, 'Thales André Pereira', '13440817709', 'samuel.castro@ecompleto.com.br', 'F', '1995-04-07', 90),
(2280, 'Heloisa Valentina Fabiana Moura', '99386767660', 'heloisavalentina@ecompleto.com.br', 'F', '1984-12-12', 92)
ON CONFLICT (id) DO NOTHING;

-- Tabela de pedidos
CREATE TABLE IF NOT EXISTS pedidos (
    id INTEGER PRIMARY KEY,
    valor_total DECIMAL(10,2) NOT NULL,
    valor_frete DECIMAL(10,2) NOT NULL,
    data DATE NOT NULL,
    id_cliente INTEGER NOT NULL,
    id_loja INTEGER NOT NULL,
    id_situacao INTEGER NOT NULL,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id),
    FOREIGN KEY (id_situacao) REFERENCES pedido_situacao(id)
);

INSERT INTO pedidos (id, valor_total, valor_frete, data, id_cliente, id_loja, id_situacao) VALUES
(98302, 250.74, 33.40, '2021-08-20', 8796, 90, 1),
(98303, 583.92, 57.85, '2021-08-23', 5789, 92, 1),
(98304, 97.25, 17.50, '2021-08-23', 6748, 90, 2),
(98305, 66.89, 22.55, '2021-08-25', 6872, 115, 2),
(98306, 115.90, 19.50, '2021-08-25', 6716, 98, 1),
(98307, 153.72, 25.50, '2021-08-25', 4802, 97, 1),
(98308, 87.90, 13.50, '2021-08-26', 9484, 94, 1),
(98309, 223.90, 28.75, '2021-08-27', 1830, 90, 2),
(98310, 58.90, 19.85, '2021-08-27', 2280, 92, 1)
ON CONFLICT (id) DO NOTHING;

-- Tabela de pagamentos
CREATE TABLE IF NOT EXISTS pedidos_pagamentos (
    id INTEGER PRIMARY KEY,
    id_pedido INTEGER NOT NULL,
    id_formapagto INTEGER NOT NULL,
    qtd_parcelas INTEGER NOT NULL,
    retorno_intermediador TEXT,
    data_processamento TIMESTAMP,
    num_cartao VARCHAR(20),
    nome_portador VARCHAR(255),
    codigo_verificacao VARCHAR(4),
    vencimento VARCHAR(6),
    FOREIGN KEY (id_pedido) REFERENCES pedidos(id),
    FOREIGN KEY (id_formapagto) REFERENCES formas_pagamento(id)
);

INSERT INTO pedidos_pagamentos (id, id_pedido, id_formapagto, qtd_parcelas, retorno_intermediador, data_processamento, num_cartao, nome_portador, codigo_verificacao, vencimento) VALUES
(103013, 98302, 3, 4, null, null, '5236387041984697', 'Elisa Adriana Barbosa', '319', '0822'),
(103014, 98303, 3, 2, null, null, '5372472213342611', 'Renato Ryan', '848', '0322'),
(103015, 98304, 1, 1, null, null, null, null, null, null),
(103016, 98305, 2, 1, null, null, null, null, null, null),
(103017, 98306, 3, 1, null, null, '4929521310619601', 'Raquel Moura', '721', '0323'),
(103018, 98307, 3, 1, null, null, '4275824466404384', 'Fernando Julio', '482', '0522'),
(103019, 98308, 3, 5, null, null, '5167913943407165', 'Kevin Pedro', '441', '1022'),
(103020, 98309, 2, 1, null, null, null, null, null, null),
(103021, 98310, 1, 1, null, null, null, null, null, null)
ON CONFLICT (id) DO NOTHING;

-- Criar índices para performance
CREATE INDEX IF NOT EXISTS idx_pedidos_situacao ON pedidos(id_situacao);
CREATE INDEX IF NOT EXISTS idx_pedidos_pagamentos_pedido ON pedidos_pagamentos(id_pedido);
CREATE INDEX IF NOT EXISTS idx_lojas_gateway_loja ON lojas_gateway(id_loja);
CREATE INDEX IF NOT EXISTS idx_lojas_gateway_gateway ON lojas_gateway(id_gateway);