<?php

/**
 * Ponto de entrada da aplicação (servidor web).
 *
 * Rode localmente com:
 *   php -S localhost:8000 -t public
 *
 * E acesse http://localhost:8000 no navegador.
 */

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

header('Content-Type: text/html; charset=utf-8');

// Tenta conectar no banco só para mostrar o status na tela inicial.
$statusBanco = 'não testado';
try {
    $pdo = Database::connect();
    $pdo->query('SELECT 1');
    $statusBanco = 'conectado ✅';
} catch (Throwable $e) {
    $statusBanco = 'sem conexão ❌ (' . $e->getMessage() . ')';
}

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Projeto Base PHP</title>
    <style>
        body { font-family: system-ui, sans-serif; margin: 3rem auto; max-width: 640px; line-height: 1.6; color: #1a1a1a; }
        code { background: #f0f0f0; padding: .15rem .4rem; border-radius: 4px; }
        .card { border: 1px solid #e0e0e0; border-radius: 12px; padding: 1.5rem; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Hello World 👋</h1>
        <p>O projeto base em PHP está funcionando.</p>
        <p><strong>Banco de dados:</strong> <?= htmlspecialchars($statusBanco) ?></p>
    </div>
</body>
</html>
