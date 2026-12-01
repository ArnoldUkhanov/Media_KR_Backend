<a class="back" href="/admin">← Управление</a>
<section class="panel narrow">
    <h1>Добавить видео</h1>
    <?php if ($data['error'] !== null): ?>
        <p class="notice error" role="alert"><?= $escape($data['error']) ?></p>
    <?php endif; ?>
    <form class="stack" action="/admin/upload" method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
        <label for="title">Название</label>
        <input id="title" name="title" maxlength="120" value="<?= $escape($data['fields']['title']) ?>" required>
        <label for="description">Описание</label>
        <textarea id="description" name="description" maxlength="1000" rows="4"><?= $escape($data['fields']['description']) ?></textarea>
        <label for="visibility">Режим доступа</label>
        <select id="visibility" name="visibility">
            <option value="restricted" <?= $data['fields']['visibility'] === 'restricted' ? 'selected' : '' ?>>По разрешению</option>
            <option value="public" <?= $data['fields']['visibility'] === 'public' ? 'selected' : '' ?>>Общедоступное</option>
        </select>
        <label for="video">Видеофайл MP4 или WebM до 50 МБ</label>
        <input id="video" name="video" type="file" accept="video/mp4,video/webm" required>
        <button type="submit">Добавить видео</button>
    </form>
</section>
