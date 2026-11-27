<?php

declare(strict_types=1);

/**
 * Pelaksana Migration — dapat dijalankan dari CLI dan dari endpoint terproteksi.
 *
 * Tiap migration adalah file .sql dengan nama terurut (001_create_users.sql).
 * Nama file yang sudah diterapkan dicatat di tabel `migrations`.
 *
 * CLI:  php Migrator.php <sqlite-path> <migrations-dir>
 *
 * @package App\Core
 * @security-level data
 */

namespace App\Core;

final class Migrator
{
    public function __construct(
        private Database $db,
        private string $dir,
    ) {
    }

    public function ensureTable(): void
    {
        $this->db->execute(
            'CREATE TABLE IF NOT EXISTS migrations ('
            . 'name TEXT PRIMARY KEY, '
            . 'applied_at TEXT NOT NULL)'
        );
    }

    /** @return array<int, string> nama file .sql belum diterapkan, urut */
    public function pending(): array
    {
        $rows = $this->db->query('SELECT name FROM migrations');
        $applied = array_map(
            static fn (array $r): string => (string) $r['name'],
            $rows
        );
        $files = glob($this->dir . '/*.sql') ?: [];
        sort($files);

        return array_values(array_filter(
            $files,
            static fn (string $f): bool => !in_array(basename($f), $applied, true)
        ));
    }

    /** @return array<int, string> nama migration yang diterapkan pada eksekusi ini */
    public function migrate(): array
    {
        $this->ensureTable();
        $appliedNow = [];
        foreach ($this->pending() as $file) {
            $sql = (string) file_get_contents($file);
            if ($sql === '') {
                continue;
            }
            $this->db->raw()->exec($sql);
            $this->db->execute(
                'INSERT INTO migrations (name, applied_at) VALUES (:name, :at)',
                ['name' => basename($file), 'at' => date('c')]
            );
            $appliedNow[] = basename($file);
        }

        return $appliedNow;
    }

    public function status(): array
    {
        $this->ensureTable();
        $rows = $this->db->query('SELECT name, applied_at FROM migrations ORDER BY name ASC');

        return array_map(static fn (array $r): array => [
            'name'        => (string) $r['name'],
            'applied_at'  => (string) $r['applied_at'],
        ], $rows);
    }
}

// CLI runner
if (PHP_SAPI === 'cli' && isset($argv[2]) && realpath(__FILE__) === realpath($argv[0])) {
    require_once __DIR__ . '/Autoloader.php';
    $loader = new Autoloader();
    $loader->addNamespace('App\\', dirname(__DIR__));
    $loader->register();
    $db = new Database(['path' => $argv[1]]);
    $migrator = new Migrator($db, $argv[2]);
    $applied = $migrator->migrate();
    echo $applied === [] ? "nothing to migrate\n" : implode("\n", $applied) . "\n";
}
