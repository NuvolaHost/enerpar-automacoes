<?php

declare(strict_types=1);

/**
 * Leitor simples de arquivo .env (sem dependências externas).
 *
 * Em produção (GitHub Actions), as variáveis costumam vir direto do
 * ambiente (getenv), então o arquivo .env é opcional.
 */
final class Env
{
    /**
     * Lê o arquivo .env e popula getenv()/$_ENV.
     * Variáveis que já existem no ambiente do sistema têm prioridade
     * (importante para o GitHub Actions usar os Secrets).
     */
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }

        $linhas = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($linhas as $linha) {
            $linha = trim($linha);
            if ($linha === '' || str_starts_with($linha, '#')) {
                continue;
            }

            if (!str_contains($linha, '=')) {
                continue;
            }

            [$chave, $valor] = explode('=', $linha, 2);
            $chave = trim($chave);
            $valor = trim($valor);

            // Remove aspas envolventes, se houver.
            if (strlen($valor) >= 2) {
                $primeiro = $valor[0];
                $ultimo = $valor[strlen($valor) - 1];
                if (($primeiro === '"' && $ultimo === '"') || ($primeiro === "'" && $ultimo === "'")) {
                    $valor = substr($valor, 1, -1);
                }
            }

            // Não sobrescreve variáveis já definidas no ambiente real.
            if (getenv($chave) !== false) {
                continue;
            }

            putenv("$chave=$valor");
            $_ENV[$chave] = $valor;
        }
    }

    /** Retorna uma variável de ambiente com valor padrão opcional. */
    public static function get(string $chave, ?string $padrao = null): ?string
    {
        $valor = getenv($chave);
        if ($valor === false || $valor === '') {
            return $padrao;
        }
        return $valor;
    }
}
