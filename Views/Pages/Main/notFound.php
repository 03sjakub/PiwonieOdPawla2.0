<div class="not-found">
    <h1><?= htmlspecialchars($translations['notFound']['heading'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p><?= htmlspecialchars($translations['notFound']['text'], ENT_QUOTES, 'UTF-8') ?></p>
    <div class="not-found-links">
        <a href="<?= url('zamow') ?>" class="not-found-primary"><?= htmlspecialchars($translations['notFound']['offer'], ENT_QUOTES, 'UTF-8') ?></a>
        <a href="<?= url() ?>"><?= htmlspecialchars($translations['notFound']['home'], ENT_QUOTES, 'UTF-8') ?></a>
    </div>
</div>