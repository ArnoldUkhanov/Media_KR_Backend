<section class="page-heading">
    <h1>Каталог видео</h1>
    <p>Откройте материал, чтобы посмотреть или скачать видео.</p>
</section>
<?php if ($data['items'] === []): ?>
    <p class="panel">В каталоге пока нет доступных видео.</p>
<?php else: ?>
    <div class="catalog">
        <?php foreach ($data['items'] as $item): ?>
            <article class="card">
                <a class="preview" href="/media/<?= $escape($item['id']) ?>" aria-hidden="true" tabindex="-1">
                    <span class="play-icon"></span>
                </a>
                <div class="card-body">
                    <span class="status"><?= $item['visibility'] === 'public' ? 'Общедоступное' : 'По разрешению' ?></span>
                    <h2><a href="/media/<?= $escape($item['id']) ?>"><?= $escape($item['title']) ?></a></h2>
                    <p><?= $escape($item['description']) ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
