<?php
declare(strict_types=1);

use Media\Database;

require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$args = array_slice($argv, 1);
if ($args !== [] && $args !== ['--replace-videos']) {
    fwrite(STDERR, "Usage: php scripts/seed.php [--replace-videos]\n");
    exit(1);
}
$replaceVideos = $args === ['--replace-videos'];
$videos = [
    ['open.webm', 'Открытая лекция', 'Демонстрационное видео доступно всем посетителям медиатеки.', 'public'],
    ['restricted.webm', 'Закрытый семинар', 'Учебный материал для демонстрации выдачи и отзыва индивидуального доступа.', 'restricted'],
];
$source = __DIR__ . '/../demo/';
$mime = new finfo(FILEINFO_MIME_TYPE);
foreach ($videos as [$filename]) {
    if (!is_file($source . $filename) || $mime->file($source . $filename) !== 'video/webm') {
        throw new RuntimeException('Expected a WebM video in demo/' . $filename);
    }
}

$db = Database::connect();
$findUser = $db->prepare('SELECT id, login, display_name, role FROM users WHERE login = ? FOR UPDATE');
$createUser = $db->prepare('INSERT INTO users (login, display_name, password_hash, role) VALUES (?, ?, ?, ?)');
$renameUser = $db->prepare('UPDATE users SET login = ?, password_hash = ? WHERE id = ?');
$demoIds = [];
$db->beginTransaction();
try {
    foreach ([
        ['admin_demo', 'admin', 'Администратор', 'admin'],
        ['viewer_demo', 'anna', 'Анна Орлова', 'viewer'],
        ['guest_viewer', 'ilya', 'Илья Миронов', 'viewer'],
    ] as [$previousLogin, $login, $name, $role]) {
        $findUser->execute([$previousLogin]);
        $previous = $findUser->fetch();
        $findUser->execute([$login]);
        $current = $findUser->fetch();

        foreach ([$previousLogin => $previous, $login => $current] as $expectedLogin => $account) {
            if ($account && ($account['login'] !== $expectedLogin
                    || $account['display_name'] !== $name || $account['role'] !== $role)) {
                throw new RuntimeException('Demo login is already used by another account: ' . $expectedLogin);
            }
        }
        if ($previous && $current) {
            throw new RuntimeException('Both demo logins exist: ' . $previousLogin . ', ' . $login);
        }

        if ($previous) {
            $renameUser->execute([$login, password_hash($login, PASSWORD_DEFAULT), $previous['id']]);
            $demoIds[$login] = $previous['id'];
        } elseif ($current) {
            $demoIds[$login] = $current['id'];
        } else {
            $createUser->execute([$login, $name, password_hash($login, PASSWORD_DEFAULT), $role]);
            $demoIds[$login] = $db->lastInsertId();
        }
    }
    $db->commit();
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
}

$insert = $db->prepare(
    'INSERT INTO media (title, description, storage_name, mime_type, visibility, created_by)
     VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE storage_name = media.storage_name'
);
foreach ($videos as [$filename, $title, $description, $visibility]) {
    $target = MEDIA_STORAGE . '/' . $filename;
    if ($replaceVideos || !is_file($target)) {
        // Keep the existing file available until the new copy is ready.
        $staged = tempnam(MEDIA_STORAGE, 'video-');
        if ($staged === false) {
            throw new RuntimeException('Could not stage ' . $filename);
        }
        try {
            if (!copy($source . $filename, $staged) || !rename($staged, $target)) {
                throw new RuntimeException('Could not install ' . $filename);
            }
        } finally {
            if (is_file($staged)) {
                unlink($staged);
            }
        }
    }
    $insert->execute([$title, $description, $filename, 'video/webm', $visibility, $demoIds['admin']]);
}
echo "Demo users and videos are ready.\n";
