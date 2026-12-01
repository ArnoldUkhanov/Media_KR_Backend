<?php
declare(strict_types=1);

namespace Media\Models;

use PDO;

final class MediaLibrary
{
    public function __construct(private PDO $db)
    {
    }

    public function catalog(?array $viewer): array
    {
        $query = $this->db->prepare(
            "SELECT m.id, m.title, m.description, m.mime_type, m.visibility
             FROM media m
             LEFT JOIN media_grants g ON g.media_id = m.id AND g.user_id = ?
             WHERE m.visibility = 'public' OR ? = 'admin' OR g.user_id IS NOT NULL
             ORDER BY m.id DESC"
        );
        $query->execute([$viewer['id'] ?? 0, $viewer['role'] ?? 'guest']);

        return $query->fetchAll();
    }

    public function find(int $id): ?array
    {
        $query = $this->db->prepare('SELECT * FROM media WHERE id = ?');
        $query->execute([$id]);

        return $query->fetch() ?: null;
    }

    public function canView(array $media, ?array $viewer): bool
    {
        if ($media['visibility'] === 'public' || ($viewer['role'] ?? null) === 'admin') {
            return true;
        }

        if ($viewer === null) {
            return false;
        }

        $query = $this->db->prepare('SELECT 1 FROM media_grants WHERE media_id = ? AND user_id = ?');
        $query->execute([$media['id'], $viewer['id']]);

        return $query->fetchColumn() !== false;
    }

    public function create(array $media): int
    {
        $query = $this->db->prepare(
            'INSERT INTO media (title, description, storage_name, mime_type, visibility, created_by)
             VALUES (:title, :description, :storage_name, :mime_type, :visibility, :created_by)'
        );
        $query->execute($media);

        return (int) $this->db->lastInsertId();
    }

    public function grants(int $mediaId): array
    {
        $query = $this->db->prepare('SELECT user_id FROM media_grants WHERE media_id = ?');
        $query->execute([$mediaId]);

        return array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));
    }

    public function grant(int $mediaId, int $userId): void
    {
        $query = $this->db->prepare(
            'INSERT INTO media_grants (media_id, user_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE user_id = user_id'
        );
        $query->execute([$mediaId, $userId]);
    }

    public function revoke(int $mediaId, int $userId): void
    {
        $query = $this->db->prepare('DELETE FROM media_grants WHERE media_id = ? AND user_id = ?');
        $query->execute([$mediaId, $userId]);
    }
}
