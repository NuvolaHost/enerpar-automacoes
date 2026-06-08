-- Migration de exemplo. Pode apagar ou alterar à vontade.
-- Regras importantes:
--   1. Nunca edite uma migration que JÁ foi aplicada. Crie uma nova.
--   2. Use IF NOT EXISTS para ser seguro ao rodar várias vezes.
--   3. Nomeie os arquivos em ordem: 0002_..., 0003_..., etc.

CREATE TABLE IF NOT EXISTS `clientes` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nome`       VARCHAR(150) NOT NULL,
    `email`      VARCHAR(190) NULL,
    `criado_em`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
