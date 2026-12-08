<?php
declare(strict_types=1);

namespace Park;

/** Keeps sessions in the database, because the host may run many copies of the app. */
final class Sessions implements \SessionHandlerInterface, \SessionUpdateTimestampHandlerInterface
{
    private const DAYS = 2;

    public function __construct(private readonly Db $db)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    /** The real id stays in the visitor's cookie; the database only has its hash. */
    private static function key(string $id): string
    {
        return hash('sha256', $id);
    }

    public function read(string $id): string
    {
        return (string) $this->db->value('SELECT data FROM web_sessions WHERE id = ? AND expires_at > ?', [self::key($id), now()]);
    }

    public function write(string $id, string $data): bool
    {
        if ($data !== '') {
            $this->db->run(
                'REPLACE INTO web_sessions (id, data, expires_at) VALUES (?, ?, ?)',
                [self::key($id), $data, date('Y-m-d H:i:s', time() + self::DAYS * 86400)],
            );
        }
        return true;
    }

    public function destroy(string $id): bool
    {
        $this->db->run('DELETE FROM web_sessions WHERE id = ?', [self::key($id)]);
        return true;
    }

    public function gc(int $maxLifetime): int
    {
        return $this->db->run('DELETE FROM web_sessions WHERE expires_at < ?', [now()]);
    }

    public function validateId(string $id): bool
    {
        return $this->db->value('SELECT 1 FROM web_sessions WHERE id = ? AND expires_at > ?', [self::key($id), now()]) !== null;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return true;
    }
}
