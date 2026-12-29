<?php
/** Each indicator contains an icon, a value, a label and an optional action. */
function renderMetrics(array $items, string $label): void
{
    if (in_array($_SESSION['role'] ?? '', ['admin','user'], true)) {
        require __DIR__ . '/workspace-metrics.php';
        return;
    }
    ?>
    <section class="rs-metrics" aria-label="<?= e($label) ?>">
    <?php foreach ($items as $item): ?>
        <?php [$name, $value, $caption] = $item; ?>
        <article class="rs-metric">
            <span class="rs-symbol"><?php require __DIR__ . '/../layouts/icon.php'; ?></span>
            <div>
                <strong<?= isset($item[4]) ? ' id="' . e($item[4]) . '"' : '' ?>><?= e($value) ?></strong>
                <p><?= e($caption) ?></p>
                <?php if (!empty($item[3])): ?><a href="<?= e(url($item[3])) ?>">Consulter →</a><?php endif ?>
            </div>
        </article>
    <?php endforeach ?>
    </section>
    <?php
}
