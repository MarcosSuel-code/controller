-- Criação do banco de dados
CREATE DATABASE IF NOT EXISTS controlsist;
USE controlsist;

-- Tabela de usuários
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    perfil ENUM('admin', 'padrao') NOT NULL
);

-- Tabela de fornecedores
CREATE TABLE fornecedores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    telefone VARCHAR(20),
    email VARCHAR(100),
    endereco VARCHAR(255)
);

-- Tabela de categorias de produtos
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL
);

-- Tabela de produtos
CREATE TABLE produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    fornecedor_id INT,
    categoria_id INT,
    estoque INT DEFAULT 0,
    FOREIGN KEY (fornecedor_id) REFERENCES fornecedores(id) ON DELETE SET NULL,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL
);

-- Tabela de entradas de mercadorias
CREATE TABLE entradas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produto_id INT NOT NULL,
    quantidade INT NOT NULL,
    data_entrada DATE NOT NULL,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE
);

-- Tabela de tipos de saída
CREATE TABLE tipos_saida (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL
);

-- Tabela de saídas de mercadorias
CREATE TABLE saidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produto_id INT NOT NULL,
    quantidade INT NOT NULL,
    tipo_saida_id INT NOT NULL,
    data_saida DATE NOT NULL,
    FOREIGN KEY (produto_id) REFERENCES produtos(id) ON DELETE CASCADE,
    FOREIGN KEY (tipo_saida_id) REFERENCES tipos_saida(id) ON DELETE CASCADE
);

CREATE TABLE saidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produto_id INT NOT NULL,
    quantidade INT NOT NULL,
    tipo_saida VARCHAR(50) NOT NULL,
    data DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);


-- Inserindo usuários iniciais
INSERT INTO usuarios (nome, usuario, senha, perfil) VALUES
('Administrador', 'admin', SHA2('admin123', 256), 'admin'),
('UsuarioPadrao', 'usuario', SHA2('usuario123', 256), 'padrao');

-- Inserindo tipos de saída padrão
INSERT INTO tipos_saida (nome) VALUES
('Venda'),
('Perda'),
('Devolução');

-- Inserindo categorias exemplo
INSERT INTO categorias (nome) VALUES
('Eletrônicos'),
('Alimentos'),
('Roupas');
