<?php

declare(strict_types=1);

namespace core;

use PDO;
use PDOStatement;
use Throwable;

/**
 * NexaPHP Framework Core - Database Engine
 * ---
 * WARNING: DO NOT MODIFY THIS FILE.
 * Provides SQLite, MySQL, and PostgreSQL support with Query Builder.
 * ---
 */
class Database
{
    public readonly PDO $pdo;
    private string $table = '';
    private string $columns = '*';
    private array $joins = [];
    private array $wheres = [];
    private array $params = [];
    private string $orderBy = '';
    private int $limit = 0;
    private int $offset = 0;

    public function __construct(array $config)
    {
        $driver = $config['driver'] ?? 'sqlite';
        
        try {
            switch ($driver) {
                case 'mysql':
                    $dsn = sprintf("mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4", 
                        $config['host'] ?? 'localhost', 
                        $config['port'] ?? '3306', 
                        $config['dbname'] ?? ''
                    );
                    $this->pdo = new PDO($dsn, $config['user'] ?? 'root', $config['password'] ?? '', [
                        PDO::ATTR_EMULATE_PREPARES => false,
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
                    ]);
                    break;
                
                case 'pgsql':
                    $dsn = sprintf("pgsql:host=%s;port=%s;dbname=%s", 
                        $config['host'] ?? 'localhost', 
                        $config['port'] ?? '5432', 
                        $config['dbname'] ?? ''
                    );
                    $this->pdo = new PDO($dsn, $config['user'] ?? 'postgres', $config['password'] ?? '');
                    break;

                case 'sqlite':
                default:
                    $dbPath = $config['db_path'] ?? Application::$ROOT_DIR . '/storage/db/database.sqlite';
                    $dir = dirname($dbPath);
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0775, true);
                    }
                    $this->pdo = new PDO("sqlite:$dbPath");
                    break;
            }
            
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
        } catch (Throwable $e) {
            Logger::error("Database Connection Failed ($driver): " . $e->getMessage());
            die("Database Error ($driver). Check logs for details.");
        }
    }

    /**
     * Query Builder: Start a query on a table
     */
    public function table(string $name): self
    {
        $this->resetQuery();
        $this->table = $name;
        return $this;
    }

    private function resetQuery(): void
    {
        $this->table = '';
        $this->columns = '*';
        $this->joins = [];
        $this->wheres = [];
        $this->params = [];
        $this->orderBy = '';
        $this->limit = 0;
        $this->offset = 0;
    }

    public function select(string|array $columns): self
    {
        $this->columns = is_array($columns) ? implode(', ', $columns) : $columns;
        return $this;
    }

    public function join(string $table, string $first, string $operator, string $second, string $type = 'INNER'): self
    {
        $type = strtoupper($type);
        $this->joins[] = "$type JOIN $table ON $first $operator $second";
        return $this;
    }

    public function leftJoin(string $table, string $first, string $operator, string $second): self
    {
        return $this->join($table, $first, $operator, $second, 'LEFT');
    }

    public function where(string $column, $value, string $operator = '='): self
    {
        $prefix = empty($this->wheres) ? '' : 'AND ';
        $this->wheres[] = "{$prefix}$column $operator ?";
        $this->params[] = $value;
        return $this;
    }

    public function orWhere(string $column, $value, string $operator = '='): self
    {
        $prefix = empty($this->wheres) ? '' : 'OR ';
        $this->wheres[] = "{$prefix}$column $operator ?";
        $this->params[] = $value;
        return $this;
    }

    public function whereIn(string $column, array $values): self
    {
        if (empty($values)) {
            $prefix = empty($this->wheres) ? '' : 'AND ';
            $this->wheres[] = "{$prefix}1 = 0";
            return $this;
        }
        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $prefix = empty($this->wheres) ? '' : 'AND ';
        $this->wheres[] = "{$prefix}$column IN ($placeholders)";
        $this->params = array_merge($this->params, array_values($values));
        return $this;
    }

    public function whereNull(string $column): self
    {
        $prefix = empty($this->wheres) ? '' : 'AND ';
        $this->wheres[] = "{$prefix}$column IS NULL";
        return $this;
    }

    public function whereNotNull(string $column): self
    {
        $prefix = empty($this->wheres) ? '' : 'AND ';
        $this->wheres[] = "{$prefix}$column IS NOT NULL";
        return $this;
    }

    public function orderBy(string $column, string $direction = 'ASC'): self
    {
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $this->orderBy = " ORDER BY $column $direction";
        return $this;
    }

    public function limit(int $count): self
    {
        $this->limit = $count;
        return $this;
    }

    public function offset(int $offset): self
    {
        $this->offset = max(0, $offset);
        return $this;
    }

    private function buildWhereClause(): string
    {
        return empty($this->wheres) ? '' : ' WHERE ' . implode(' ', $this->wheres);
    }

    private function buildSelectSql(): string
    {
        $sql = "SELECT {$this->columns} FROM {$this->table}";
        if (!empty($this->joins)) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        $sql .= $this->buildWhereClause();
        $sql .= $this->orderBy;
        if ($this->limit > 0) {
            $sql .= " LIMIT {$this->limit}";
        }
        if ($this->offset > 0) {
            $sql .= " OFFSET {$this->offset}";
        }
        return $sql;
    }

    public function get(): array
    {
        $sql = $this->buildSelectSql();
        $params = $this->params;
        $this->resetQuery();
        return $this->fetchAll($sql, $params);
    }

    public function count(): int
    {
        $sql = "SELECT COUNT(*) as aggregate FROM {$this->table}";
        if (!empty($this->joins)) {
            $sql .= ' ' . implode(' ', $this->joins);
        }
        $sql .= $this->buildWhereClause();
        $params = $this->params;
        $this->resetQuery();
        $row = $this->fetchOne($sql, $params);
        return (int)($row['aggregate'] ?? 0);
    }

    public function exists(): bool
    {
        return $this->count() > 0;
    }

    public function paginate(int $perPage = 15, int $page = 1): array
    {
        $perPage = max(1, $perPage);
        $page = max(1, $page);

        // Preserve query state to run both count and data fetch
        $savedTable = $this->table;
        $savedColumns = $this->columns;
        $savedJoins = $this->joins;
        $savedWheres = $this->wheres;
        $savedParams = $this->params;
        $savedOrderBy = $this->orderBy;

        $total = $this->count();

        $this->table = $savedTable;
        $this->columns = $savedColumns;
        $this->joins = $savedJoins;
        $this->wheres = $savedWheres;
        $this->params = $savedParams;
        $this->orderBy = $savedOrderBy;
        $this->limit($perPage)->offset(($page - 1) * $perPage);

        $data = $this->get();
        $lastPage = (int)max(1, ceil($total / $perPage));

        return [
            'data' => $data,
            'total' => $total,
            'per_page' => $perPage,
            'current_page' => $page,
            'last_page' => $lastPage,
        ];
    }

    public function first(): array|bool
    {
        $this->limit(1);
        $res = $this->get();
        return $res[0] ?? false;
    }

    public function find($id, string $primaryKey = 'id'): array|bool
    {
        return $this->where($primaryKey, $id)->first();
    }

    public function insert(array $data): bool
    {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));
        $sql = "INSERT INTO {$this->table} ($columns) VALUES ($placeholders)";
        
        $this->query($sql, array_values($data));
        $this->resetQuery();
        return true;
    }

    public function update(array $data): bool
    {
        $set = implode(', ', array_map(fn($col) => "$col = ?", array_keys($data)));
        $sql = "UPDATE {$this->table} SET $set" . $this->buildWhereClause();

        $params = array_merge(array_values($data), $this->params);
        $this->resetQuery();
        $this->query($sql, $params);
        return true;
    }

    public function delete(): bool
    {
        $sql = "DELETE FROM {$this->table}" . $this->buildWhereClause();
        $params = $this->params;
        $this->resetQuery();
        $this->query($sql, $params);
        return true;
    }

    /**
     * Raw Query execution
     */
    public function query(string $sql, array $params = []): PDOStatement
    {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (Throwable $e) {
            Logger::error("SQL Query Failed: " . $e->getMessage() . " | SQL: $sql");
            throw $e;
        }
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)->fetchAll();
    }

    public function fetchOne(string $sql, array $params = []): array|bool
    {
        return $this->query($sql, $params)->fetch();
    }

    public function applyMigrations(): void
    {
        $this->createMigrationsTable();
        $appliedMigrations = $this->getAppliedMigrations();

        $migrationsDir = Application::$ROOT_DIR . '/migrations';
        $files = is_dir($migrationsDir) ? scandir($migrationsDir) : [];
        $files = array_filter($files ?: [], fn($f) => $f !== '.' && $f !== '..' && pathinfo($f, PATHINFO_EXTENSION) === 'php');
        $toApplyMigrations = array_diff($files, $appliedMigrations);

        if (empty($toApplyMigrations)) {
            $this->logCli("Nothing to migrate. All migrations are up to date.");
            return;
        }

        foreach ($toApplyMigrations as $migration) {
            require_once $migrationsDir . '/' . $migration;
            $className = pathinfo($migration, PATHINFO_FILENAME);
            $instance = new $className();
            
            $this->logCli("Applying migration: $migration");
            Logger::info("Applying migration: $migration");
            $instance->up();
            $this->saveMigrations([$migration]);
            $this->logCli("Applied migration: $migration");
            Logger::info("Applied migration: $migration");
        }

        $count = count($toApplyMigrations);
        $this->logCli("Successfully applied $count migration(s).");
    }

    public function rollbackMigrations(int $steps = 1): void
    {
        $this->createMigrationsTable();
        $steps = max(1, $steps);
        $applied = $this->query("SELECT migration FROM migrations ORDER BY id DESC LIMIT $steps")->fetchAll(\PDO::FETCH_COLUMN);

        if (empty($applied)) {
            $this->logCli("Nothing to rollback.");
            return;
        }

        $migrationsDir = Application::$ROOT_DIR . '/migrations';
        $rolledBack = 0;

        foreach ($applied as $migration) {
            $file = $migrationsDir . '/' . $migration;
            if (!file_exists($file)) {
                $this->logCli("Warning: Migration file '$migration' not found; removing record.");
                $this->query("DELETE FROM migrations WHERE migration = ?", [$migration]);
                continue;
            }

            require_once $file;
            $className = pathinfo($migration, PATHINFO_FILENAME);
            $instance = new $className();

            $this->logCli("Rolling back migration: $migration");
            Logger::info("Rolling back migration: $migration");
            if (method_exists($instance, 'down')) {
                $instance->down();
            }
            $this->query("DELETE FROM migrations WHERE migration = ?", [$migration]);
            $this->logCli("Rolled back migration: $migration");
            Logger::info("Rolled back migration: $migration");
            $rolledBack++;
        }

        $this->logCli("Successfully rolled back $rolledBack migration(s).");
    }

    public function freshMigrations(): void
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $this->logCli("Dropping all tables...");

        if ($driver === 'mysql') {
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $tables = $this->pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $this->pdo->exec("DROP TABLE IF EXISTS `$table`");
            }
            $this->pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        } elseif ($driver === 'pgsql') {
            $tables = $this->pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $this->pdo->exec("DROP TABLE IF EXISTS \"$table\" CASCADE");
            }
        } else {
            $this->pdo->exec("PRAGMA foreign_keys = OFF");
            $tables = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $this->pdo->exec("DROP TABLE IF EXISTS \"$table\"");
            }
            $this->pdo->exec("PRAGMA foreign_keys = ON");
        }

        $this->logCli("All tables dropped.");
        $this->applyMigrations();
    }

    public function migrationStatus(): void
    {
        $this->createMigrationsTable();
        $applied = $this->getAppliedMigrations();
        $migrationsDir = Application::$ROOT_DIR . '/migrations';
        $files = is_dir($migrationsDir) ? scandir($migrationsDir) : [];
        $files = array_values(array_filter(
            $files ?: [],
            fn($f) => $f !== '.' && $f !== '..' && pathinfo($f, PATHINFO_EXTENSION) === 'php'
        ));

        if (empty($files)) {
            $this->logCli("No migration files found.");
            return;
        }

        if (PHP_SAPI === 'cli') {
            echo "\nMigration Status:\n";
            printf("  %-45s %s\n", "Migration", "Status");
            echo "  " . str_repeat('-', 58) . "\n";
            foreach ($files as $file) {
                $status = in_array($file, $applied, true) ? 'Applied' : 'Pending';
                printf("  %-45s %s\n", $file, $status);
            }
            echo "\n";
        }
    }

    public function runSeeders(?string $target = null): void
    {
        $seedersDir = Application::$ROOT_DIR . '/seeders';
        if (!is_dir($seedersDir)) {
            $this->logCli("Nothing to seed. No 'seeders' directory found.");
            return;
        }

        if ($target !== null && $target !== '') {
            $file = str_ends_with($target, '.php') ? $target : $target . '.php';
            if (!file_exists($seedersDir . '/' . $file) && !str_ends_with($target, 'Seeder') && !str_ends_with($target, 'Seeder.php')) {
                $altFile = $target . 'Seeder.php';
                if (file_exists($seedersDir . '/' . $altFile)) {
                    $file = $altFile;
                }
            }
            if (!file_exists($seedersDir . '/' . $file)) {
                $this->logCli("Error: Seeder '$target' not found in seeders/.");
                return;
            }
            $toRunSeeders = [$file];
        } else {
            $files = scandir($seedersDir) ?: [];
            $toRunSeeders = array_values(array_filter(
                $files,
                fn($f) => $f !== '.' && $f !== '..' && pathinfo($f, PATHINFO_EXTENSION) === 'php'
            ));
        }

        if (empty($toRunSeeders)) {
            $this->logCli("Nothing to seed. No seeder files found in seeders/.");
            return;
        }

        foreach ($toRunSeeders as $seeder) {
            require_once $seedersDir . '/' . $seeder;
            $className = pathinfo($seeder, PATHINFO_FILENAME);
            $instance = new $className();

            $this->logCli("Seeding: $seeder");
            Logger::info("Running seeder: $seeder");

            if (method_exists($instance, 'run')) {
                $instance->run();
            } elseif (method_exists($instance, 'up')) {
                $instance->up();
            } else {
                throw new \RuntimeException("Seeder '$className' must define a run() method.");
            }

            $this->logCli("Seeded: $seeder");
            Logger::info("Completed seeder: $seeder");
        }

        $count = count($toRunSeeders);
        $this->logCli("Successfully ran $count seeder(s).");
    }

    private function logCli(string $message): void
    {
        if (PHP_SAPI === 'cli') {
            echo "[" . date('Y-m-d H:i:s') . "] " . $message . PHP_EOL;
        }
    }

    public function pk(): string
    {
        $driver = $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        return match ($driver) {
            'mysql' => "INT AUTO_INCREMENT PRIMARY KEY",
            'pgsql' => "SERIAL PRIMARY KEY",
            default => "INTEGER PRIMARY KEY AUTOINCREMENT"
        };
    }

    private function createMigrationsTable(): void
    {
        $pk = $this->pk();

        $this->pdo->exec("CREATE TABLE IF NOT EXISTS migrations (
            id $pk,
            migration VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    private function getAppliedMigrations(): array
    {
        return $this->query("SELECT migration FROM migrations")->fetchAll(PDO::FETCH_COLUMN);
    }

    private function saveMigrations(array $migrations): void
    {
        foreach ($migrations as $migration) {
            $this->query("INSERT INTO migrations (migration) VALUES (?)", [$migration]);
        }
    }

    public function lastInsertId(): string|false
    {
        return $this->pdo->lastInsertId();
    }

    public function beginTransaction(): bool
    {
        return $this->pdo->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->pdo->commit();
    }

    public function rollBack(): bool
    {
        return $this->pdo->rollBack();
    }
}
