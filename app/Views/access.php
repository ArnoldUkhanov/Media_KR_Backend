<a class="back" href="/admin">← Управление</a>
<section class="page-heading">
    <h1>Права доступа</h1>
    <p>Видео «<?= $escape($data['media']['title']) ?>»</p>
</section>
<?php if ($data['users'] === []): ?>
    <p class="panel">В медиатеке пока нет пользователей, которым можно выдать доступ.</p>
<?php else: ?>
    <ul class="management">
        <?php foreach ($data['users'] as $account): ?>
            <?php $allowed = in_array((int) $account['id'], $data['grants'], true); ?>
            <li class="panel row">
                <div>
                    <span class="item-name"><?= $escape($account['display_name']) ?></span>
                    <span class="status"><?= $allowed ? 'Доступ выдан' : 'Без доступа' ?></span>
                </div>
                <form action="/admin/media/<?= $escape($data['media']['id']) ?>/<?= $allowed ? 'revoke' : 'grant' ?>" method="post">
                    <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
                    <input type="hidden" name="user_id" value="<?= $escape($account['id']) ?>">
                    <button class="<?= $allowed ? 'secondary' : '' ?>" type="submit"><?= $allowed ? 'Отозвать доступ' : 'Выдать доступ' ?></button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
