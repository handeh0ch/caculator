<?php

declare(strict_types=1);

final class PostgresSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    public const LIFETIME = 86400;

    public function __construct(private PDO $pdo)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return !$this->pdo->inTransaction() || $this->pdo->commit();
    }

    public function validateId(string $id): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM sessions WHERE id = ? AND updated_at > to_timestamp(?)');
        $statement->execute([$id, time() - self::LIFETIME]);
        return $statement->fetchColumn() !== false;
    }

    public function read(string $id): string|false
    {
        $this->pdo->beginTransaction();
        // Hold one lock through the request's read-modify-write cycle, including on a pooled connection.
        $lock = $this->pdo->prepare('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))');
        $lock->execute([$id]);

        $statement = $this->pdo->prepare('SELECT data FROM sessions WHERE id = ? AND updated_at > to_timestamp(?)');
        $statement->execute([$id, time() - self::LIFETIME]);
        $data = $statement->fetchColumn();
        return $data === false ? '' : base64_decode($data, true);
    }

    public function write(string $id, string $data): bool
    {
        $statement = $this->pdo->prepare('INSERT INTO sessions (id, data) VALUES (?, ?)
            ON CONFLICT (id) DO UPDATE SET data = EXCLUDED.data, updated_at = CURRENT_TIMESTAMP');
        return $statement->execute([$id, base64_encode($data)]);
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM sessions WHERE id = ?');
        return $statement->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $statement = $this->pdo->prepare('DELETE FROM sessions WHERE updated_at <= to_timestamp(?)');
        $statement->execute([time() - $max_lifetime]);
        return $statement->rowCount();
    }
}
