-- ============================================
-- Banco de Dados - Esfiharia Fidelidade
-- ============================================

CREATE DATABASE IF NOT EXISTS esfiharia_fidelidade
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE esfiharia_fidelidade;

-- ============================================
-- Tabela: clientes
-- ============================================
CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    data_nascimento DATE NOT NULL,
    cpf VARCHAR(14) NOT NULL UNIQUE,
    telefone VARCHAR(20) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    endereco VARCHAR(255) NOT NULL,
    senha VARCHAR(255) NOT NULL,   -- armazenada com hash (password_hash)
    pontos INT NOT NULL DEFAULT 0,
    data_cadastro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================
-- Tabela: regras_pontos
-- Define quantos pontos são gerados por valor gasto
-- ============================================
CREATE TABLE regras_pontos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    valor_minimo DECIMAL(10,2) NOT NULL,
    pontos INT NOT NULL
) ENGINE=InnoDB;

-- ============================================
-- Tabela: compras
-- ============================================
CREATE TABLE compras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    valor_total DECIMAL(10,2) NOT NULL,
    pontos_gerados INT NOT NULL DEFAULT 0,
    data_compra DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================
-- Tabela: premios (catálogo de troca de pontos)
-- ============================================
CREATE TABLE premios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    pontos_necessarios INT NOT NULL,
    ativo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ============================================
-- Tabela: resgates
-- ============================================
CREATE TABLE resgates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    premio_id INT NOT NULL,
    pontos_utilizados INT NOT NULL,
    data_resgate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (premio_id) REFERENCES premios(id)
) ENGINE=InnoDB;

-- ============================================
-- Dados iniciais
-- ============================================

-- Regra simples: R$ 1,00 = 1 ponto (até qualquer valor)
INSERT INTO regras_pontos (valor_minimo, pontos) VALUES
(1.00, 1);

-- Prêmios de exemplo
INSERT INTO premios (nome, pontos_necessarios) VALUES
('R$ 10 de desconto', 100),
('R$ 25 de desconto', 200),
('1 Esfiha grátis', 300),
('Combo grátis', 500);

-- Cliente de exemplo (senha: 123456)
-- O hash abaixo corresponde a password_hash('123456', PASSWORD_DEFAULT)
INSERT INTO clientes (nome, data_nascimento, cpf, telefone, email, endereco, senha, pontos)
VALUES (
  'Cliente Exemplo',
  '1995-05-10',
  '000.000.000-00',
  '(11) 99999-9999',
  'cliente@exemplo.com',
  'Rua Exemplo, 123 - São Paulo, SP',
  '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy',
  0
);
