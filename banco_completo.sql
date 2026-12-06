-- =====================================================================
-- BANCO COMPLETO - Eletrônica do Marcão (do zero)
-- phpMyAdmin > aba "SQL" > colar tudo > Executar
-- (NÃO precisa criar o banco antes; este script cria)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS ordens_servico
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ordens_servico;

-- ---------------------------------------------------------------------
-- Funcionários (loja/admin e técnicos)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS funcionarios (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  nome      VARCHAR(120) NOT NULL,
  email     VARCHAR(150) NOT NULL UNIQUE,
  senha     VARCHAR(255) NOT NULL,
  telefone  VARCHAR(20)  NULL,
  tipo      ENUM('loja','tecnico') NOT NULL DEFAULT 'tecnico',
  ativo     TINYINT(1)   NOT NULL DEFAULT 1,
  criado_em DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tokens do "login permanente" (cookie)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS auth_tokens (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  token          VARCHAR(100) NOT NULL UNIQUE,
  funcionario_id INT NOT NULL,
  expira_em      DATETIME NOT NULL,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Ordens de serviço
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ordens_servico (
  id               INT AUTO_INCREMENT PRIMARY KEY,
  titulo           VARCHAR(200) NOT NULL,
  tipo_servico     VARCHAR(40)  NULL,
  descricao        TEXT NOT NULL,
  endereco         VARCHAR(300) NOT NULL,
  rua              VARCHAR(150) NULL,
  numero           VARCHAR(20)  NULL,
  bairro           VARCHAR(100) NULL,
  cidade           VARCHAR(100) NULL,
  referencia       VARCHAR(255) NULL,
  disponibilidade  VARCHAR(255) NULL,
  cliente_nome     VARCHAR(150) NOT NULL,
  cliente_telefone VARCHAR(30)  NOT NULL,
  status           ENUM('pendente','em_andamento','concluida') NOT NULL DEFAULT 'pendente',
  tecnico_id       INT NULL,
  criado_por       INT NULL,
  origem           ENUM('site','whatsapp') NOT NULL DEFAULT 'site',
  valor            DECIMAL(10,2) NULL,
  criado_em        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  concluida_em     DATETIME NULL,
  INDEX idx_status (status),
  INDEX idx_criado (criado_em),
  INDEX idx_concluida (concluida_em),
  FOREIGN KEY (tecnico_id) REFERENCES funcionarios(id) ON DELETE SET NULL,
  FOREIGN KEY (criado_por) REFERENCES funcionarios(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Notificações internas do site (sininho)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notificacoes (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  funcionario_id INT NOT NULL,
  ordem_id       INT NULL,
  mensagem       VARCHAR(300) NOT NULL,
  lida           TINYINT(1) NOT NULL DEFAULT 0,
  criado_em      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_func (funcionario_id, lida),
  FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id) ON DELETE CASCADE,
  FOREIGN KEY (ordem_id) REFERENCES ordens_servico(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- WhatsApp + IA
-- ---------------------------------------------------------------------
-- Conversa de cada cliente com a IA
CREATE TABLE IF NOT EXISTS conversas (
  telefone      VARCHAR(20) PRIMARY KEY,
  historico     MEDIUMTEXT NOT NULL,
  atualizado_em DATETIME NOT NULL
) ENGINE=InnoDB;

-- Evita processar a mesma mensagem duas vezes (a Meta reenvia webhooks)
CREATE TABLE IF NOT EXISTS wa_msgs (
  msg_id    VARCHAR(100) PRIMARY KEY,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Técnico que tocou em "Concluir" e ainda vai informar o valor
CREATE TABLE IF NOT EXISTS estados_tecnico (
  telefone VARCHAR(20) PRIMARY KEY,
  ordem_id INT NOT NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Usuário administrador inicial
--   E-mail: admin@loja.com      Senha: admin123
--   >>> TROQUE A SENHA no primeiro acesso (Funcionários > Editar) <<<
-- ---------------------------------------------------------------------
INSERT INTO funcionarios (nome, email, senha, telefone, tipo, ativo)
VALUES ('Administrador', 'admin@loja.com',
        '$2y$10$KwClZN.wkZthonbksCPaIuxnnt0EY8qj/NqmHPwo4.JrLF8WshjHa',
        '', 'loja', 1)
ON DUPLICATE KEY UPDATE nome = nome;
