<?php
declare(strict_types=1);

namespace Media\Models;

use PDO;

final class Users
{
    public function __construct(private PDO $db)
    {
    }

    public function findById(int $id): ?array
    {
        $query = $this->db->prepare('SELECT id, login, display_name, role FROM users WHERE id = ?');
        $query->execute([$id]);

        return $query->fetch() ?: null;
    }

    public function findByLogin(string $login): ?array
    {
        $query = $this->db->prepare('SELECT id, password_hash FROM users WHERE login = ?');
        $query->execute([$login]);

        return $query->fetch() ?: null;
    }

    public function createViewer(string $login, string $displayName, string $password): bool
    {
        $query = $this->db->prepare(
            "INSERT INTO users (login, display_name, password_hash, role) VALUES (?, ?, ?, 'viewer')"
        );
        try {
            $query->execute([$login, $displayName, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (\PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                return false;
            }
            throw $error;
        }

        return true;
    }

    public function viewers(): array
    {
        return $this->db->query(
            "SELECT id, login, display_name FROM users WHERE role = 'viewer' ORDER BY display_name, login"
        )->fetchAll();
    }

    public function isViewer(int $id): bool
    {
        $user = $this->findById($id);
        return ($user['role'] ?? null) === 'viewer';
    }
}
