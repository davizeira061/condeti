-- SQL para limpar todas as demandas e andamentos
-- Execute este script diretamente no MySQL se preferir

USE condeti;

-- Desabilitar verificações de FK temporariamente
SET FOREIGN_KEY_CHECKS = 0;

-- Limpar dados (preserva estrutura)
DELETE FROM andamentos;
DELETE FROM demandas;

-- Reset AUTO_INCREMENT
ALTER TABLE demandas AUTO_INCREMENT = 1;
ALTER TABLE andamentos AUTO_INCREMENT = 1;

-- Reabilitar verificações de FK
SET FOREIGN_KEY_CHECKS = 1;

-- Verificar se limpeza foi bem-sucedida
SELECT 'Limpeza concluída' as status;
SELECT 
    (SELECT COUNT(*) FROM demandas) as demandas_restantes,
    (SELECT COUNT(*) FROM andamentos) as andamentos_restantes,
    (SELECT COUNT(*) FROM usuarios) as usuarios_mantidos;