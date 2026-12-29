<div class="stats-grid" aria-label="<?= e($label) ?>">
    <?php foreach ($items as $item): ?>
        <?php [$name,$number,$caption] = $item; ?>
        <article class="stat-card card">
            <div class="stat-icon"><?php require __DIR__ . '/../layouts/icon.php'; ?></div>
            <span><?= e($caption) ?></span>
            <strong data-count-up<?= isset($item[4]) ? ' id="' . e($item[4]) . '"' : '' ?>><?= e($number) ?></strong>
            <?php if (!empty($item[3])): ?><a href="<?= e(url($item[3])) ?>">Consulter →</a><?php endif; ?>
        </article>
    <?php endforeach; ?>
</div>
