<?php
$statusLabel = match ((string) ($event['statut'] ?? 'a_venir')) {
    'en_cours' => ['En cours', '#007d81', '#e1fbfc'],
    'termine' => ['Terminé', '#475569', '#f1f5f9'],
    'annule' => ['Annulé', '#b42350', '#ffe8ee'],
    default => ['À venir', '#c5215c', '#fff0f7'],
};
$isOnline = !empty($event['en_ligne']);
$isPaid = !empty($event['payant']);
$infoCards = [
    ['📅', 'Date', e($event['date'])],
    ['🕒', 'Heure', !empty($event['heure']) ? e(substr((string) $event['heure'], 0, 5)) : 'À confirmer'],
    ['📍', 'Localisation', !empty($event['lieu']) ? e($event['lieu']) : ($isOnline ? 'En ligne' : 'Non précisée')],
    ['🏥', 'Secteur', e($event['secteur'])],
    ['🏷️', 'Catégorie', e($event['type'])],
    ['👥', 'Participants max', !empty($event['participants_max']) ? e((string) $event['participants_max']) : 'Ouvert'],
    ['💳', 'Tarif', $isPaid ? e(number_format((float) $event['montant'], 2, ',', ' ')) . ' DT' : 'Gratuit'],
    ['🎯', 'Participation', $isOnline ? 'En ligne' : 'Présentiel'],
];
?>
<section style="max-width:1040px;margin:0 auto;">
    <article style="background:#fff;border:1px solid #f0dce5;border-radius:24px;overflow:hidden;box-shadow:0 14px 36px rgba(8,38,83,.08);">
        <?php if (!empty($event['affiche'])): ?>
            <div style="width:100%;max-height:300px;overflow:hidden;background:linear-gradient(120deg,#082653,#0b4d8c);display:flex;align-items:center;justify-content:center;">
                <img src="<?= e(spResolveAsset((string) $event['affiche'])) ?>" alt="Affiche de <?= e($event['sujet']) ?>" style="width:100%;max-height:300px;object-fit:cover;display:block;">
            </div>
        <?php else: ?>
            <div style="height:120px;background:linear-gradient(120deg,#082653 0%,#f32972 65%,#00aeb6 100%);display:flex;align-items:center;padding:0 32px;color:#fff;font-size:2rem;">🎉</div>
        <?php endif; ?>

        <div style="padding:clamp(22px,3vw,34px);">
            <div style="display:flex;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
                <span style="display:inline-flex;align-items:center;gap:6px;padding:5px 14px;border-radius:999px;font-size:.82rem;font-weight:800;color:<?= $statusLabel[1] ?>;background:<?= $statusLabel[2] ?>;">● <?= e($statusLabel[0]) ?></span>
                <span style="display:inline-flex;align-items:center;gap:6px;padding:5px 14px;border-radius:999px;font-size:.82rem;font-weight:700;color:#082653;background:#f1f5f9;">🏷️ <?= e($event['type']) ?></span>
            </div>

            <h1 style="margin:4px 0 20px;color:#082653;font-size:clamp(1.6rem,2.8vw,2.2rem);line-height:1.2;"><?= e($event['sujet']) ?></h1>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-bottom:24px;">
                <?php foreach ($infoCards as [$emoji, $lbl, $val]): ?>
                    <div style="display:flex;align-items:center;gap:12px;background:#fff9fc;border:1px solid #f2dce6;border-radius:14px;padding:13px 15px;">
                        <span style="width:40px;height:40px;flex:0 0 40px;border-radius:12px;background:#e1fbfc;display:grid;place-items:center;font-size:1.2rem;"><?= $emoji ?></span>
                        <div style="min-width:0;">
                            <span style="display:block;font-size:.74rem;font-weight:800;text-transform:uppercase;letter-spacing:.8px;color:#64748b;"><?= e($lbl) ?></span>
                            <strong style="color:#082653;font-size:.95rem;overflow-wrap:anywhere;"><?= $val ?></strong>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($event['description'])): ?>
                <div style="background:#f8fafc;border:1px solid #e2e8f0;border-left:4px solid #00aeb6;border-radius:14px;padding:18px 20px;margin-bottom:22px;">
                    <h2 style="margin:0 0 8px;font-size:1rem;color:#082653;">📝 Description</h2>
                    <p style="margin:0;color:#334155;line-height:1.65;"><?= nl2br(e($event['description'])) ?></p>
                </div>
            <?php endif; ?>

            <div style="display:flex;flex-wrap:wrap;gap:12px;align-items:center;margin-bottom:22px;">
                <?php if ($isOnline && !empty($event['lien'])): ?>
                    <a href="<?= e($event['lien']) ?>" target="_blank" rel="noopener noreferrer" style="display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:11px;background:#f32972;color:#fff;font-weight:700;text-decoration:none;">🎯 Participer en ligne →</a>
                <?php endif; ?>
                <a href="?page=public_events" style="display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:11px;background:#fff;color:#082653;border:1.5px solid #cbd5e1;font-weight:700;text-decoration:none;">← Retour aux événements</a>
            </div>

            <?php if (!empty($sponsors)): ?>
                <div style="border-top:1px solid #f0dce5;padding-top:20px;">
                    <h2 style="margin:0 0 14px;font-size:1.1rem;color:#082653;">🤝 Partenaires &amp; Sponsors associés</h2>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
                        <?php foreach ($sponsors as $sponsor): ?>
                            <div style="display:flex;align-items:center;gap:12px;background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:12px;">
                                <?php if (!empty($sponsor['logo'])): ?>
                                    <img src="<?= e(spResolveAsset((string) $sponsor['logo'])) ?>" alt="<?= e($sponsor['nom']) ?>" style="width:48px;height:36px;object-fit:contain;">
                                <?php endif; ?>
                                <div>
                                    <strong style="display:block;color:#082653;font-size:.92rem;"><?= e($sponsor['nom']) ?></strong>
                                    <span style="font-size:.78rem;color:#64748b;">Prospect à confirmer</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </article>
</section>
