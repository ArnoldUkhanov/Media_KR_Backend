<a class="back" href="/admin">← Управление</a>
<section class="panel narrow">
    <h1>Добавить пользователя</h1>
    <?php if ($data['error'] !== null): ?>
        <p class="notice error" role="alert"><?= $escape($data['error']) ?></p>
    <?php endif; ?>
    <form class="stack" action="/admin/users/new" method="post">
        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
        <label for="login">Логин (3–40 латинских букв, цифр или знаков подчёркивания)</label>
        <input id="login" name="login" minlength="3" maxlength="40" pattern="[A-Za-z0-9_]+" autocomplete="off" value="<?= $escape($data['login']) ?>" required>
        <label for="display-name">Имя в медиатеке</label>
        <input id="display-name" name="display_name" maxlength="80" value="<?= $escape($data['display_name']) ?>" required>
        <label for="password">Пароль (от 12 символов)</label>
        <input id="password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
        <button type="submit">Добавить пользователя</button>
    </form>
</section>
