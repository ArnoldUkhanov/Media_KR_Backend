<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape($data['title']) ?> — Медиатека</title>
    <link rel="stylesheet" href="/assets/site.css?v=2">
</head>
<body>
<header class="site-header">
    <div class="shell header-layout">
        <a class="brand" href="/">Медиатека</a>
        <nav aria-label="Основная навигация">
            <a href="/">Каталог</a>
            <?php if (($viewer['role'] ?? null) === 'admin'): ?>
                <a href="/admin">Управление</a>
            <?php endif; ?>
            <?php if ($viewer === null): ?>
                <a class="button secondary" href="/login">Войти</a>
            <?php else: ?>
                <span class="account"><?= $escape($viewer['display_name']) ?></span>
                <form method="post" action="/logout">
                    <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
                    <button class="secondary" type="submit">Выйти</button>
                </form>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="shell content">
    <?php if ($notice !== null): ?>
        <p class="notice" role="status"><?= $escape($notice) ?></p>
    <?php endif; ?>
    <?php require __DIR__ . '/' . $template . '.php'; ?>
</main>
</body>
</html>
