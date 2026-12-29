<?php $title = 'Page introuvable'; ?>
<section class="empty-state card"><span class="eyebrow">ERREUR 404</span><h1><?= e($message ?? 'Page introuvable.') ?></h1><a class="button button-primary" href="<?= e(url('home')) ?>">Retour à l’accueil</a></section>
