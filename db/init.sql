-- SQL script to create database, tables and sample data for Gestão de Demandas
-- Run as: mysql -u root -p < init.sql  (or import in phpMyAdmin)

CREATE DATABASE IF NOT EXISTS `condeti` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `condeti`;

-- Table: demandas
DROP TABLE IF EXISTS `andamentos`;
DROP TABLE IF EXISTS `demandas`;

CREATE TABLE `demandas` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `data_criacao` DATETIME NOT NULL,
  `usuario` VARCHAR(100) NOT NULL,
  `setor` VARCHAR(100) NOT NULL,
  `solicitante` VARCHAR(100) NOT NULL,
  `servico` VARCHAR(255) NOT NULL,
  `prioridade` ENUM('Alta','Média','Baixa') NOT NULL,
  `status` ENUM('Aberta','Em andamento','Finalizada') NOT NULL DEFAULT 'Aberta',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `andamentos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `id_demanda` INT NOT NULL,
  `data_hora` DATETIME NOT NULL,
  `usuario` VARCHAR(100) NOT NULL,
  `descricao` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  INDEX (`id_demanda`),
  CONSTRAINT `fk_andamentos_demanda` FOREIGN KEY (`id_demanda`) REFERENCES `demandas`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample data
INSERT INTO `demandas` (`data_criacao`, `usuario`, `setor`, `solicitante`, `servico`, `prioridade`, `status`) VALUES
  (NOW() - INTERVAL 2 DAY, 'ana', 'TI', 'João Silva', 'Atualizar sistema operacional das máquinas do setor', 'Alta', 'Aberta'),
  (NOW() - INTERVAL 1 DAY, 'carlos', 'RH', 'Maria Souza', 'Solicitação de acesso ao sistema de ponto', 'Média', 'Em andamento'),
  (NOW() - INTERVAL 7 DAY, 'marcia', 'Financeiro', 'Departamento Compras', 'Gerar relatório de despesas mensal', 'Baixa', 'Finalizada');

INSERT INTO `andamentos` (`id_demanda`, `data_hora`, `usuario`, `descricao`) VALUES
  (1, NOW() - INTERVAL 1 DAY, 'ana', 'Recebida a demanda. Aguardando aprovação.'),
  (2, NOW() - INTERVAL 12 HOUR, 'carlos', 'Criado usuário temporário para testes.'),
  (3, NOW() - INTERVAL 6 DAY, 'marcia', 'Relatório gerado e enviado ao solicitante.'),
  (3, NOW() - INTERVAL 5 DAY, 'marcia', 'Demanda finalizada após validação.');

-- End of script
