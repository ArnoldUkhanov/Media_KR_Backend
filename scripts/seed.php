<?php
declare(strict_types=1);

use Media\Database;

require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$db = Database::connect();
$user = $db->prepare(
    'INSERT INTO users (login, display_name, password_hash, role) VALUES (?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE login = users.login'
);
$user->execute(['admin_demo', 'Администратор', password_hash('MediaAdmin-2026!', PASSWORD_DEFAULT), 'admin']);
$user->execute(['viewer_demo', 'Анна Орлова', password_hash('MediaViewer-2026!', PASSWORD_DEFAULT), 'viewer']);
$user->execute(['guest_viewer', 'Илья Миронов', password_hash('MediaViewer2-2026!', PASSWORD_DEFAULT), 'viewer']);
$adminId = $db->query("SELECT id FROM users WHERE login = 'admin_demo' AND role = 'admin'")->fetchColumn();
if ($adminId === false) {
    throw new RuntimeException('The demo administrator login is already in use');
}

$insert = $db->prepare(
    'INSERT INTO media (title, description, storage_name, mime_type, visibility, created_by)
     VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE storage_name = media.storage_name'
);
foreach ([
    ['open.webm', 'Открытая лекция', 'Демонстрационное видео доступно всем посетителям медиатеки.', 'public'],
    ['restricted.webm', 'Закрытый семинар', 'Учебный материал для демонстрации выдачи и отзыва индивидуального доступа.', 'restricted'],
] as [$filename, $title, $description, $visibility]) {
    $target = MEDIA_STORAGE . '/' . $filename;
    if (!is_file($target) && !copy(__DIR__ . '/../demo/' . $filename, $target)) {
        throw new RuntimeException('Could not copy ' . $filename);
    }
    $insert->execute([$title, $description, $filename, 'video/webm', $visibility, $adminId]);
}
echo "Demo users and videos are ready.\n";
