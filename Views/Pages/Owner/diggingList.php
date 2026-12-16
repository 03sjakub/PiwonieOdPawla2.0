<?php if (!$rows): ?>
    <div class="digging-empty">Brak piwonii dla wybranych filtrów.</div>
<?php endif; ?>

<?php foreach ($rows as $row): ?>
    <?php include __DIR__ . '/diggingCard.php'; ?>
<?php endforeach; ?>