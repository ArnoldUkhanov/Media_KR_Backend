<section class="panel narrow">
    <h1>Вход в медиатеку</h1>
    <?php if ($data['error'] !== null): ?>
        <p class="notice error" role="alert"><?= $escape($data['error']) ?></p>
    <?php endif; ?>
    <form class="stack" action="/login" method="post">
        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
        <label for="login">Логин</label>
        <input id="login" name="login" maxlength="40" autocomplete="username" value="<?= $escape($data['login']) ?>" required>
        <label for="password">Пароль</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button type="submit">Войти</button>
    </form>
</section>
