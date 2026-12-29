<?php /** Views/Calendrier/index.php — Attend : $year, $month, $moisLabel, $events, $prev, $next, $isAdmin */
$premier = sprintf('%04d-%02d-01', $year, $month);
$decalage = ((int) date('N', strtotime($premier))) - 1;   // 0 = lundi
$nbJours = (int) date('t', strtotime($premier));
$aujourdhui = date('Y-m-d');
?>
<div class="card">
    <div class="cal-nav">
        <a class="btn btn-outline btn-sm" href="index.php?action=calendrier&amp;m=<?= e($prev) ?>">&laquo; Précédent</a>
        <?php if ($isAdmin): ?><h2><?= e($moisLabel) ?></h2>
        <?php else: ?><h1 style="font-size:17px;margin:0;text-transform:capitalize"><?= e($moisLabel) ?></h1><?php endif; ?>
        <a class="btn btn-outline btn-sm" href="index.php?action=calendrier&amp;m=<?= e($next) ?>">Suivant &raquo;</a>
    </div>
    <div class="cal">
        <?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $j): ?><div class="cal-h"><?= $j ?></div><?php endforeach; ?>
        <?php for ($i = 0; $i < $decalage; $i++): ?><div></div><?php endfor; ?>
        <?php for ($d = 1; $d <= $nbJours; $d++):
            $date = sprintf('%04d-%02d-%02d', $year, $month, $d);
            $liste = $events[$date] ?? [];
            $classes = 'cal-d' . ($date === $aujourdhui ? ' today' : '') . ($date < $aujourdhui ? ' off' : '');
        ?>
            <div class="<?= $classes ?>">
                <div class="n"><?= $d ?></div>
                <?php foreach (array_slice($liste, 0, 3) as $ev): ?>
                    <a class="cal-i <?= e($ev['class']) ?>" href="<?= e($ev['url']) ?>" title="<?= e($ev['label']) ?>"><?= e($ev['label']) ?></a>
                <?php endforeach; ?>
                <?php if (count($liste) > 3): ?><span class="muted">+ <?= count($liste) - 3 ?> autre(s)</span><?php endif; ?>
            </div>
        <?php endfor; ?>
    </div>
    <div class="cal-legend">
        <span><span class="badge b-ok">Libre</span> créneau disponible<?= $isAdmin ? '' : ' (cliquer pour réserver)' ?></span>
        <?php if ($isAdmin): ?>
            <span><span class="badge b-warn">Réservé</span> ou indisponible</span>
        <?php else: ?>
            <span><span class="badge" style="background:var(--pink);color:#fff">Mon RDV</span> mon rendez-vous</span>
        <?php endif; ?>
    </div>
</div>
