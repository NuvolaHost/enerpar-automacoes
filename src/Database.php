<?php

declare(strict_types=1);

/**
 * Conexão com o MySQL via PDO.
 *
 * As credenciais vêm das variáveis de ambiente:
 *   DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS
 */
final class Database
{
    private static ?PDO $instancia = null;

    /**
     * Retorna uma conexão PDO já conectada ao banco (DB_NAME).
     */
    public static function connect(): PDO
    {
        if (self::$instancia instanceof PDO) {
            return self::$instancia;
        }

        $host = Env::get('DB_HOST', '127.0.0.1');
        $porta = Env::get('DB_PORT', '3306');
        $banco = Env::get('DB_NAME', 'app');
        $usuario = Env::get('DB_USER', 'root');
        $senha = Env::get('DB_PASS', '');

        $dsn = "mysql:host=$host;port=$porta;dbname=$banco;charset=utf8mb4";

        self::$instancia = new PDO($dsn, $usuario, $senha, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return self::$instancia;
    }

    /**
     * Conecta SEM selecionar um banco específico.
     * Usado pelo migrador para criar o banco caso ele ainda não exista.
     */
    public static function connectServer(): PDO
    {
        $host = Env::get('DB_HOST', '127.0.0.1');
        $porta = Env::get('DB_PORT', '3306');
        $usuario = Env::get('DB_USER', 'root');
        $senha = Env::get('DB_PASS', '');

        $dsn = "mysql:host=$host;port=$porta;charset=utf8mb4";

        return new PDO($dsn, $usuario, $senha, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}
