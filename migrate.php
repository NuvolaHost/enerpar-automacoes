<?php

/**
 * Migrador de banco de dados (MySQL) — PHP puro, sem dependências.
 *
 * USO:
 *   php migrate.php           -> aplica todas as migrations pendentes
 *   php migrate.php status    -> lista o que já foi aplicado e o que está pendente
 *
 * Como funciona:
 *   - Lê todos os arquivos .sql da pasta migrations/ em ordem alfabética.
 *   - Mantém uma tabela de controle `_migrations` no banco para saber
 *     quais já foram executadas.
 *   - Cria o banco de dados automaticamente caso ele ainda não exista.
 *
 * Os arquivos de migration devem ser nomeados em ordem, por exemplo:
 *   0001_descricao.sql, 0002_outra_coisa.sql, ...
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

$comando = $argv[1] ?? 'migrate';
$pastaMigrations = __DIR__ . '/migrations';

try {
    garantirBancoExiste();
    $pdo = Database::connect();
    garantirTabelaControle($pdo);

    $aplicadas = buscarAplicadas($pdo);
    $arquivos = listarArquivos($pastaMigrations);

    if ($comando === 'status') {
        mostrarStatus($arquivos, $aplicadas);
        exit(0);
    }

    $pendentes = array_values(array_filter(
        $arquivos,
        fn (string $arquivo) => !in_array(basename($arquivo), $aplicadas, true)
    ));

    if ($pendentes === []) {
        echo "✅ Nenhuma migration pendente. Banco já está atualizado.\n";
        exit(0);
    }

    foreach ($pendentes as $arquivo) {
        aplicarMigration($pdo, $arquivo);
    }

    echo "\n✅ " . count($pendentes) . " migration(s) aplicada(s) com sucesso.\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "\n❌ Erro ao rodar migrations: " . $e->getMessage() . "\n");
    exit(1);
}

// ----------------------------------------------------------------------------

function garantirBancoExiste(): void
{
    $banco = Env::get('DB_NAME', 'app');
    $pdo = Database::connectServer();
    $pdo->exec(
        "CREATE DATABASE IF NOT EXISTS `$banco` "
        . "CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
}

function garantirTabelaControle(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `_migrations` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `arquivo` VARCHAR(255) NOT NULL,
            `aplicada_em` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_arquivo` (`arquivo`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

/** @return string[] nomes dos arquivos já aplicados */
function buscarAplicadas(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT arquivo FROM _migrations ORDER BY arquivo');
    return array_map(fn (array $linha) => $linha['arquivo'], $stmt->fetchAll());
}

/** @return string[] caminhos completos dos arquivos .sql ordenados */
function listarArquivos(string $pasta): array
{
    if (!is_dir($pasta)) {
        return [];
    }
    $arquivos = glob($pasta . '/*.sql') ?: [];
    sort($arquivos, SORT_STRING);
    return $arquivos;
}

function aplicarMigration(PDO $pdo, string $arquivo): void
{
    $nome = basename($arquivo);
    $sql = file_get_contents($arquivo);

    if ($sql === false || trim($sql) === '') {
        echo "⏭️  Pulando $nome (vazio).\n";
        registrar($pdo, $nome);
        return;
    }

    echo "▶️  Aplicando $nome ...\n";

    $pdo->beginTransaction();
    try {
        // Executa o conteúdo do arquivo (suporta múltiplos comandos).
        $pdo->exec($sql);
        registrar($pdo, $nome);
        // Comandos DDL (CREATE/ALTER TABLE) fazem commit implícito no MySQL e
        // encerram a transação; só damos commit se ela ainda estiver ativa.
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
    } catch (Throwable $e) {
        // Em caso de DML puro a transação ainda está aberta; reverte.
        // (DDL não é revertível no MySQL — por isso uma migration por mudança.)
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw new RuntimeException("Falha na migration $nome: " . $e->getMessage(), 0, $e);
    }
}

function registrar(PDO $pdo, string $nome): void
{
    $stmt = $pdo->prepare('INSERT INTO _migrations (arquivo) VALUES (:arquivo)');
    $stmt->execute(['arquivo' => $nome]);
}

/**
 * @param string[] $arquivos
 * @param string[] $aplicadas
 */
function mostrarStatus(array $arquivos, array $aplicadas): void
{
    echo "Status das migrations:\n\n";
    if ($arquivos === []) {
        echo "  (nenhum arquivo .sql encontrado em migrations/)\n";
        return;
    }
    foreach ($arquivos as $arquivo) {
        $nome = basename($arquivo);
        $marca = in_array($nome, $aplicadas, true) ? '[x] aplicada ' : '[ ] PENDENTE ';
        echo "  $marca $nome\n";
    }
}
