<?php

namespace Orderly\Infrastructure;

use Medoo\Medoo;
use RuntimeException;

final class Migrations
{
    private $pdo;

    public function __construct(Medoo $db)
    {
        $this->pdo = $db->pdo;
    }

    private function hasTable(string $name): bool
    {
        $query = $this->pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $query->execute([$name]);
        return (bool) $query->fetchColumn();
    }

    private function files(): array
    {
        return glob(dirname(__DIR__, 2) . '/database/migrations/*.sql');
    }

    public function status(): array
    {
        $history = $this->hasTable('schema_migrations')
            ? $this->pdo->query('SELECT version, checksum FROM schema_migrations')->fetchAll(\PDO::FETCH_KEY_PAIR)
            : [];
        $versions = [];
        foreach ($this->files() as $file) {
            $name = basename($file, '.sql');
            if (isset($history[$name]) && $history[$name] !== hash_file('sha256', $file)) {
                throw new RuntimeException('Applied migration has changed: ' . $name);
            }
            $versions[$name] = isset($history[$name]) ? 'applied' : 'pending';
        }
        if (array_diff_key($history, $versions)) {
            throw new RuntimeException('A migration recorded by this database is missing from this release.');
        }
        return $versions;
    }

    public function migrate(): void
    {
        $locked = $this->pdo->query("SELECT GET_LOCK(CONCAT('orderly:', SHA1(DATABASE())), 20)")->fetchColumn();
        if ((int) $locked !== 1) {
            throw new RuntimeException('Another migration is still running.');
        }
        try {
            $versions = $this->status();
            $this->pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(190) PRIMARY KEY, checksum CHAR(64) NOT NULL,
                applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
            $record = $this->pdo->prepare('INSERT INTO schema_migrations (version, checksum) VALUES (?, ?)');
            $pending = [];
            foreach ($this->files() as $file) {
                $name = basename($file, '.sql');
                if ($versions[$name] === 'pending') {
                    $sql = file_get_contents($file);
                    $pending[$name] = [$sql, $this->matchesLegacyTable($name, $sql)];
                }
            }
            foreach ($pending as $name => list($sql, $exists)) {
                if (!$exists) {
                    $this->pdo->exec($sql);
                }
                $record->execute([$name, hash('sha256', $sql)]);
            }
        } finally {
            $this->pdo->query("SELECT RELEASE_LOCK(CONCAT('orderly:', SHA1(DATABASE())))")->closeCursor();
        }
    }

    private function matchesLegacyTable(string $name, string $sql): bool
    {
        if (!preg_match('/^00[1-6]_create_([a-z_]+)$/D', $name, $match) || !$this->hasTable($match[1])) {
            return false;
        }
        $table = $match[1];
        $row = $this->pdo->query('SHOW CREATE TABLE ' . $table)->fetch(\PDO::FETCH_NUM);
        $existing = preg_replace('/ AUTO_INCREMENT=[0-9]+/', '', $row[1]);
        // Medoo enables ANSI_QUOTES on this connection. MySQL quotes the same identifiers differently.
        $existing = preg_replace('/"([a-zA-Z0-9_]+)"/', '`$1`', $existing);
        if ($existing !== rtrim($sql, ";\r\n")) {
            throw new RuntimeException('Existing table differs from migration: ' . $table);
        }
        return true;
    }
}
