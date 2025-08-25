-- Banco ControlSist - versão inicial

CREATE DATABASE IF NOT EXISTS controlsist;
USE controlsist;

-- Tabela usuários
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  senha VARCHAR(255) NOT NULL,
  tipo ENUM('admin','operador') NOT NULL DEFAULT 'operador',
  criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Usuários iniciais
INSERT INTO usuarios (nome, email, senha, tipo) VALUES
('Administrador', 'admin@controlsist.com', SHA2('admin123',256), 'admin'),
('Operador', 'user@controlsist.com', SHA2('user123',256), 'operador');

-- Tabela categorias
CREATE TABLE categorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(100) NOT NULL UNIQUE
);

-- Tabela fornecedores
CREATE TABLE fornecedores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  telefone VARCHAR(20),
  email VARCHAR(100),
  endereco TEXT
);

-- Tabela produtos
CREATE TABLE produtos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(150) NOT NULL,
  categoria_id INT,
  fornecedor_id INT,
  preco DECIMAL(10,2) DEFAULT 0.00,
  estoque INT DEFAULT 0,
  descricao TEXT,
  FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL,
  FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE SET NULL
);

-- Tabela entradas
CREATE TABLE entradas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  produto_id INT NOT NULL,
  quantidade INT NOT NULL,
  data_entrada DATE NOT NULL,
  fornecedor_id INT,
  FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
  FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE SET NULL
);

-- Tabela tipos de saída
CREATE TABLE tipos_saida (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(50) NOT NULL UNIQUE
);

-- Tipos de saída iniciais
INSERT INTO tipos_saida (nome) VALUES
('Venda'), ('Perda'), ('Defeito'), ('Devolução'), ('Outro');

-- Tabela saídas
CREATE TABLE saidas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  produto_id INT NOT NULL,
  quantidade INT NOT NULL,
  data_saida DATE NOT NULL,
  tipo_saida_id INT NOT NULL,
  usuario_id INT NOT NULL,
  FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
  FOREIGN KEY (tipo_saida_id) REFERENCES tipos_saida(id) ON DELETE CASCADE,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
);