-- Adiciona o campo "sexo" à tabela clientes.
-- Aceita apenas 'M' ou 'F' (ENUM garante isso no próprio banco). Permite NULL
-- para clientes já cadastrados que ainda não tenham o sexo informado.

ALTER TABLE `clientes`
    ADD COLUMN `sexo` ENUM('M', 'F') NULL AFTER `email`;
