-- =====================================================================
--  Josefina Silva Photography — Base de dados
--  Projeto PAP — Mika
--
--  Importar no phpMyAdmin (separador "Importar") ou na linha de comandos:
--    mysql -u root < database.sql
--
--  Conta de administrador de teste:
--    email: admin@josefinasilva.pt   palavra-passe: Admin123!
--  (altere a palavra-passe na página "Minha Conta" depois do 1.º login)
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE DATABASE IF NOT EXISTS `josefinasilvaphotography`
    DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `josefinasilvaphotography`;

DROP TABLE IF EXISTS `mensagens`;
DROP TABLE IF EXISTS `reservas`;
DROP TABLE IF EXISTS `galeria`;
DROP TABLE IF EXISTS `servicos`;
DROP TABLE IF EXISTS `contas_utilizador`;

-- ---------------------------------------------------------------------
-- Contas de utilizador (clientes e administrador)
-- ---------------------------------------------------------------------
CREATE TABLE `contas_utilizador` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `telefone` varchar(15) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `tipo` enum('admin','user') NOT NULL DEFAULT 'user',
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `contas_utilizador` (`id`, `nome`, `email`, `telefone`, `password`, `tipo`, `ativo`) VALUES
(1, 'Administrador', 'admin@josefinasilva.pt', '912345678', '$2y$10$JXDfTzm2.PEf4WxiK2ImHucAOKBfIXXm1zm5HBwra8.0o559chybm', 'admin', 1),
(2, 'Cliente Demo', 'cliente@exemplo.pt', '934567890', '$2y$10$MTZyNU84o5S1c/31N0B5O.c4cEf6Ty1zGnTg/OXLWoG02QOhV8tPy', 'user', 1);

-- ---------------------------------------------------------------------
-- Serviços fotográficos
-- ---------------------------------------------------------------------
CREATE TABLE `servicos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `descricao` text,
  `preco` decimal(10,2) NOT NULL DEFAULT 0.00,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `servicos` (`id`, `nome`, `descricao`, `preco`, `ativo`) VALUES
(1, 'Casamentos', 'Reportagem completa do dia do casamento: preparativos, cerimónia, sessão de casal e festa. Inclui galeria online com todas as fotografias editadas.', 950.00, 1),
(2, 'Sessão em Estúdio', 'Sessão de 1 hora em estúdio, ideal para retratos individuais, de casal ou de família. Inclui 15 fotografias editadas.', 100.00, 1),
(3, 'Batizados e Eventos', 'Cobertura fotográfica de batizados, aniversários e outros eventos familiares (até 4 horas).', 300.00, 1);

-- ---------------------------------------------------------------------
-- Galeria (imagens da galeria pública e imagens dos serviços)
--   servico_id NULL  -> imagem da galeria
--   servico_id = X   -> imagem do serviço X
-- ---------------------------------------------------------------------
CREATE TABLE `galeria` (
  `id` int NOT NULL AUTO_INCREMENT,
  `titulo` varchar(100) DEFAULT NULL,
  `caminho_imagem` varchar(255) NOT NULL,
  `data_upload` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `servico_id` int DEFAULT NULL,
  `mostrar_homepage` tinyint(1) NOT NULL DEFAULT 0,
  `ordem` int NOT NULL DEFAULT 0,
  `titulo_homepage` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `servico_id` (`servico_id`),
  CONSTRAINT `fk_galeria_servico` FOREIGN KEY (`servico_id`) REFERENCES `servicos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `galeria` (`id`, `titulo`, `caminho_imagem`, `servico_id`, `mostrar_homepage`, `ordem`, `titulo_homepage`) VALUES
(1, 'Patrícia & Pedro', 'admin/imagens_galeria/casamento_patricia_pedro.jpg', NULL, 1, 1, 'Casamentos que contam histórias'),
(2, 'Aprilia RS 660', 'admin/imagens_galeria/aprilia_rs660.jpg', NULL, 1, 2, 'Cada detalhe, eternizado'),
(3, 'Alianças', 'admin/imagens_galeria/aliancas.jpg', NULL, 1, 3, 'Momentos para recordar'),
(4, 'Patrícia & Pedro', 'admin/imagens_galeria/casamento_patricia_pedro.jpg', 1, 0, 0, NULL),
(5, 'Alianças', 'admin/imagens_galeria/aliancas.jpg', 1, 0, 0, NULL);

-- ---------------------------------------------------------------------
-- Reservas
-- ---------------------------------------------------------------------
CREATE TABLE `reservas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_conta` int NOT NULL,
  `id_servico` int NOT NULL,
  `data_reserva` date NOT NULL,
  `horas` time NOT NULL,
  `detalhes` varchar(500) NOT NULL DEFAULT '',
  `status` enum('pendente','confirmada','cancelada') NOT NULL DEFAULT 'pendente',
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `atualizado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_conta` (`id_conta`),
  KEY `id_servico` (`id_servico`),
  KEY `data_hora` (`data_reserva`, `horas`),
  CONSTRAINT `fk_reserva_conta` FOREIGN KEY (`id_conta`) REFERENCES `contas_utilizador` (`id`),
  CONSTRAINT `fk_reserva_servico` FOREIGN KEY (`id_servico`) REFERENCES `servicos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- Mensagens enviadas pelo formulário de contacto
-- ---------------------------------------------------------------------
CREATE TABLE `mensagens` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nome` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mensagem` text NOT NULL,
  `lida` tinyint(1) NOT NULL DEFAULT 0,
  `criado_em` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
