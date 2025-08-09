<?php

namespace PagCompleto;

use PDO;
use PDOException;
use Exception;

/**
 * Classe responsável pela conexão e operações com PostgreSQL
 */
class Database
{
    private static ?PDO $connection = null;
    private static array $config = [];

    /**
     * Configura a conexão com o banco
     */
    public static function configure(array $config): void
    {
        self::$config = $config;
    }

    /**
     * Obtém a conexão PDO (Singleton)
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            self::connect();
        }
        
        return self::$connection;
    }

    /**
     * Estabelece conexão com PostgreSQL
     */
    private static function connect(): void
    {
        try {
            // Monta a string de conexão (DSN) para PostgreSQL
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                self::$config['host'],
                self::$config['port'],
                self::$config['database']
            );

            // Cria a conexão PDO com configurações de segurança
            self::$connection = new PDO(
                $dsn,
                self::$config['username'],
                self::$config['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Lança exceções em erros
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Retorna arrays associativos
                    PDO::ATTR_EMULATE_PREPARES => false, // Usa prepared statements reais
                ]
            );

            // Define o charset para UTF-8
            self::$connection->exec("SET NAMES 'UTF8'");
            
        } catch (PDOException $e) {
            throw new Exception('Erro ao conectar com o banco de dados: ' . $e->getMessage());
        }
    }

    /**
     * Executa query SELECT
     */
    public static function select(string $query, array $params = []): array
    {
        // Prepara e executa a consulta SELECT
        $stmt = self::getConnection()->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(); // Retorna todos os resultados
    }

    /**
     * Executa query INSERT/UPDATE/DELETE
     */
    public static function execute(string $query, array $params = []): bool
    {
        // Prepara e executa consultas de modificação de dados
        $stmt = self::getConnection()->prepare($query);
        return $stmt->execute($params); // Retorna true se bem-sucedido
    }

    /**
     * Retorna o último ID inserido
     */
    public static function lastInsertId(): string
    {
        return self::getConnection()->lastInsertId();
    }

    /**
     * Inicia transação
     */
    public static function beginTransaction(): bool
    {
        return self::getConnection()->beginTransaction();
    }

    /**
     * Confirma transação
     */
    public static function commit(): bool
    {
        return self::getConnection()->commit();
    }

    /**
     * Desfaz transação
     */
    public static function rollback(): bool
    {
        return self::getConnection()->rollBack();
    }

    /**
     * Testa a conexão
     */
    public static function testConnection(): bool
    {
        try {
            $result = self::select("SELECT 1 as test");
            return !empty($result) && $result[0]['test'] == 1;
        } catch (Exception $e) {
            return false;
        }
    }
}