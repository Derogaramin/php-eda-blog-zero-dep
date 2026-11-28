<?php

declare(strict_types=1);

/**
 * Database wrapper untuk ext-sqlite3 (bukan PDO_SQLite).
 *
 * Static PHP build biasanya menyertakan ext-sqlite3 tapi tidak pdo_sqlite,
 * jadi kita bangun wrapper kecil dengan API mirip PDO (query/execute/
 * transaction) di atas SQLite3 native. Ini tetap memenuhi filosofi
 * Zero-Dependency: hanya ext-sqlite3 dari PHP.
 *
 * Karakteristik:
 *   - Prepared statements WAJIB (anti-SQLi)
 *   - WAL mode + busy timeout untuk konkurensi baca/tulis
 *   - Foreign keys ON (cascade delete komentar saat post dihapus)
 *   - Transaction dengan rollback otomatis pada Throwable
 *
 * @package App\Core
 * @security-level data
 */

namespace App\Core;

final class Database
{
    private \SQLite3 $db;

    /**
     * @param array{
     *   path?: string,
     *   timeout?: int,
     *   journal?: string,
     *   foreign?: bool
     * } $config
     */
    public function __construct(array $config)
    {
        $path = $config['path'] ?? ':memory:';
        if ($path !== ':memory:') {
            $dir = dirname($path);
            if (!is_dir($dir)) {
                throw new \RuntimeException("Database directory does not exist: {$dir}");
            }
        }
        $this->db = new \SQLite3($path);
        $this->db->enableExceptions(true);
        $this->db->busyTimeout((int) ($config['timeout'] ?? 5000));
        // WAL: readers never block writers; persists across connections.
        $journal = (string) ($config['journal'] ?? 'WAL');
        $this->db->exec("PRAGMA journal_mode={$journal};");
        $this->db->exec('PRAGMA synchronous=NORMAL;');
        if ($config['foreign'] ?? true) {
            $this->db->exec('PRAGMA foreign_keys=ON;');
        }
        $this->db->exec('PRAGMA temp_store=MEMORY;');
    }

    /**
     * SELECT prepared — always returns array of assoc rows.
     *
     * @param array<string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $this->bind($stmt, $key, $value);
        }
        $result = $stmt->execute();
        $rows = [];
        while (($row = $result->fetchArray(SQLITE3_ASSOC)) !== false) {
            $rows[] = $row;
        }

        return $rows;
    }

    /** Fetch a single row or null. */
    public function fetchOne(string $sql, array $params = []): ?array
    {
        $rows = $this->query($sql, $params);

        return $rows[0] ?? null;
    }

    /** Fetch a single scalar value. */
    public function fetchScalar(string $sql, array $params = []): mixed
    {
        $row = $this->fetchOne($sql, $params);
        if ($row === null) {
            return null;
        }

        return reset($row) ?: null;
    }

    /**
     * INSERT/UPDATE/DELETE prepared.
     *
     * @param array<string, mixed> $params
     * @return int number of affected rows
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $this->bind($stmt, $key, $value);
        }
        $stmt->execute();

        return $this->db->changes();
    }

    /** Last inserted row id. */
    public function lastInsertId(): int
    {
        return (int) $this->db->lastInsertRowID();
    }

    /**
     * Transaction with auto-rollback on Throwable.
     *
     * @template T
     * @param callable(self):T $fn
     * @return T
     */
    public function transaction(callable $fn): mixed
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $result = $fn($this);
            $this->db->exec('COMMIT');

            return $result;
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    public function quote(string $value): string
    {
        // Used only for DDL / pragmatic cases — never for user input.
        return "'" . str_replace("'", "''", $value) . "'";
    }

    public function raw(): \SQLite3
    {
        return $this->db;
    }

    /** Bind a parameter by name or position with correct type inference. */
    private function bind(\SQLite3Stmt $stmt, int|string $key, mixed $value): void
    {
        // For positional `?` placeholders, SQLite3Stmt::bindValue expects
        // the param to be the 1-indexed INTEGER position. For named
        // placeholders, it must be the string `:name`.
        if (is_int($key)) {
            $param = $key + 1;             // int — positional
        } elseif (str_starts_with($key, ':')) {
            $param = $key;                 // already prefixed
        } else {
            $param = ':' . $key;           // named, prefix needed
        }
        if ($value === null) {
            $stmt->bindValue($param, null, SQLITE3_NULL);
        } elseif (is_int($value)) {
            $stmt->bindValue($param, $value, SQLITE3_INTEGER);
        } elseif (is_float($value)) {
            $stmt->bindValue($param, $value, SQLITE3_FLOAT);
        } elseif (is_bool($value)) {
            $stmt->bindValue($param, $value ? 1 : 0, SQLITE3_INTEGER);
        } else {
            $stmt->bindValue($param, (string) $value, SQLITE3_TEXT);
        }
    }
}
