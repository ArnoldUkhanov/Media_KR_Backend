<?php $item = $data['media']; ?>
<a class="back" href="/">← Каталог</a>
<section class="page-heading">
    <span class="status"><?= $item['visibility'] === 'public' ? 'Общедоступное' : 'По разрешению' ?></span>
    <h1><?= $escape($item['title']) ?></h1>
    <p><?= $escape($item['description']) ?></p>
</section>
<video class="player" controls preload="metadata" playsinline aria-label="<?= $escape($item['title']) ?>">
    <source src="/media/<?= $escape($item['id']) ?>/file" type="<?= $escape($item['mime_type']) ?>">
    Ваш браузер не поддерживает воспроизведение видео.
</video>
<p><a class="button secondary" href="/media/<?= $escape($item['id']) ?>/file?download=1">Скачать видео</a></p>
