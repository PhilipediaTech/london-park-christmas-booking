<?php
declare(strict_types=1);

namespace Park;

use PDO;
use PDOException;
use Throwable;

/** A thin layer over PDO: prepared statements, transactions and set-up. */
final class Db
{
    private const SCHEMA = '1';

    public function __construct(public readonly PDO $pdo)
    {
    }

    public static function connect(string $url): self
    {
        $u = parse_url($url);
        if (!$u || empty($u['host'])) {
            throw new \RuntimeException('DATABASE_URL should look like mysql://user:password@host:port/name');
        }
        $name = trim($u['path'] ?? '', '/');
        // Managed databases hand out a shared name. Use one of our own instead.
        if (in_array($name, ['', 'test', 'sys', 'mysql', 'defaultdb'], true)) {
            $name = 'london_park';
        }
        if (!preg_match('/^\w+$/', $name)) {
            throw new \RuntimeException('The database name may only use letters, numbers and underscores.');
        }
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 10,
        ];
        if (!in_array($u['host'], ['localhost', '127.0.0.1', 'mysql', 'db'], true)) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = __DIR__ . '/../database/ca.pem';
        }
        $server = "mysql:host={$u['host']};port=" . ($u['port'] ?? 3306) . ';charset=utf8mb4';
        $login = [rawurldecode($u['user'] ?? 'root'), rawurldecode($u['pass'] ?? '')];
        try {
            $pdo = new PDO("$server;dbname=$name", ...$login, options: $options);
        } catch (PDOException $problem) {
            if ((int) $problem->getCode() !== 1049) {
                throw $problem;
            }
            $pdo = new PDO($server, ...$login, options: $options);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4");
            $pdo->exec("USE `$name`");
        }
        return new self($pdo);
    }

    /** Creates the tables the first time the app runs. Safe to call every time. */
    public function ensureSchema(): void
    {
        try {
            if ($this->value("SELECT v FROM meta WHERE k = 'schema'") === self::SCHEMA) {
                return;
            }
        } catch (PDOException $problem) {
            if ($problem->getCode() !== '42S02') {
                throw $problem;
            }
        }
        $sql = preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/../database/schema.sql'));
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            $this->pdo->exec($statement);
        }
        $this->run("INSERT IGNORE INTO sites (id, kind, created_at) VALUES (1, 'public', ?)", [now()]);
        $this->run("REPLACE INTO meta (k, v) VALUES ('schema', ?)", [self::SCHEMA]);
    }

    /** Runs a statement and returns how many rows it touched. */
    public function run(string $sql, array $with = []): int
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($with);
        return $statement->rowCount();
    }

    public function all(string $sql, array $with = []): array
    {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($with);
        return $statement->fetchAll();
    }

    public function one(string $sql, array $with = []): ?array
    {
        return $this->all($sql, $with)[0] ?? null;
    }

    public function value(string $sql, array $with = []): mixed
    {
        $row = $this->one($sql, $with);
        return $row ? reset($row) : null;
    }

    public function insert(string $table, array $row): int
    {
        $this->insertMany($table, [$row]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Column and table names come from our own code, never from a visitor. */
    public function insertMany(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 200) as $chunk) {
            $columns = array_keys($chunk[0]);
            $marks = '(' . implode(',', array_fill(0, count($columns), '?')) . ')';
            $values = [];
            foreach ($chunk as $row) {
                array_push($values, ...array_values($row));
            }
            $this->run(
                "INSERT INTO $table (" . implode(',', $columns) . ') VALUES ' . implode(',', array_fill(0, count($chunk), $marks)),
                $values,
            );
        }
    }

    public function transaction(callable $work): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();
            return $result;
        } catch (Throwable $problem) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $problem;
        }
    }

    /** True when the error is a unique key doing its job. */
    public static function isDuplicate(PDOException $problem): bool
    {
        return (int) ($problem->errorInfo[1] ?? 0) === 1062;
    }
}
