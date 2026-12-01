<section class="page-heading toolbar">
    <h1>Управление медиатекой</h1>
    <div class="actions">
        <a class="button secondary" href="/admin/users/new">Добавить пользователя</a>
        <a class="button" href="/admin/upload">Добавить видео</a>
    </div>
</section>
<?php if ($data['items'] === []): ?>
    <p class="panel">Добавьте первое видео. Оно появится в этом списке.</p>
<?php else: ?>
    <ul class="management">
        <?php foreach ($data['items'] as $item): ?>
            <li class="panel row">
                <div>
                    <a class="item-name" href="/media/<?= $escape($item['id']) ?>"><?= $escape($item['title']) ?></a>
                    <span class="status"><?= $item['visibility'] === 'public' ? 'Общедоступное' : 'По разрешению' ?></span>
                </div>
                <?php if ($item['visibility'] === 'restricted'): ?>
                    <a class="button secondary" href="/admin/media/<?= $escape($item['id']) ?>/access">Права доступа</a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
