<?php

/**
 * Carrega as classes base e as variáveis de ambiente (.env).
 * Tudo é em PHP puro, sem necessidade de Composer/dependências.
 */

declare(strict_types=1);

require_once __DIR__ . '/Env.php';
require_once __DIR__ . '/Database.php';

// Carrega o arquivo .env da raiz do projeto, se existir.
Env::load(dirname(__DIR__) . '/.env');
