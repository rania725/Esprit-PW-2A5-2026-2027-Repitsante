<?php
$spStatusMeta = static function (string $st): array {
    return match ($st) {
        'en_cours' => ['En cours', '#007d81', '#dcf8f6', '#a7ebe7'],
        'termine' => ['Terminé', '#475569', '#f1f5f9', '#cbd5e1'],
        'annule' => ['Annulé', '#b42350', '#ffe8ee', '#f9c2d1'],
        default => ['À venir', '#1d4ed8', '#eff6ff', '#bfdbfe'],
    };
};
?>
<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:20px;">
    <div>
        <h2 style="margin:0 0 4px;font-size:1.55rem;color:#082653;display:flex;align-items:center;gap:10px;">📅 Administration des événements</h2>
        <p style="margin:0;color:#64748b;font-size:.95rem;">Planifiez, consultez et gérez l’ensemble des événements Répit Santé.</p>
    </div>
    <a href="?page=event_create" style="display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:12px;background:linear-gradient(120deg,#f32972,#c5215c);color:#fff;font-weight:700;text-decoration:none;box-shadow:0 8px 20px rgba(243,41,114,.25);white-space:nowrap;">＋ Ajouter un événement</a>
</div>

<?php if (!$events): ?>
    <div style="background:#fff;border:1px dashed #e2cdd8;border-radius:20px;padding:42px 24px;text-align:center;color:#64748b;">
        <p style="margin:0 0 12px;font-size:1.05rem;">Aucun événement enregistré pour le moment.</p>
        <a href="?page=event_create" style="display:inline-flex;align-items:center;gap:6px;padding:10px 18px;border-radius:10px;background:#f32972;color:#fff;font-weight:700;text-decoration:none;">＋ Créer le premier événement</a>
    </div>
<?php else: ?>
    <div style="background:#fff;border:1px solid #f0dce5;border-radius:20px;box-shadow:0 10px 28px rgba(8,38,83,.06);overflow:hidden;">
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;min-width:860px;font-family:'Segoe UI',system-ui,Arial,sans-serif;">
                <thead>
                    <tr style="background:#fff4f9;border-bottom:1px solid #f0dce5;text-align:left;font-size:.78rem;text-transform:uppercase;letter-spacing:.7px;color:#082653;">
                        <th style="padding:14px 16px;white-space:nowrap;">📅 Date</th>
                        <th style="padding:14px 16px;">🎉 Événement</th>
                        <th style="padding:14px 16px;">🏷️ Catégorie</th>
                        <th style="padding:14px 16px;">📍 Lieu</th>
                        <th style="padding:14px 16px;white-space:nowrap;">📊 Statut</th>
                        <th style="padding:14px 16px;">🤝 Sponsor</th>
                        <th style="padding:14px 16px;text-align:right;white-space:nowrap;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($events as $event):
                        [$stTxt, $stCol, $stBg, $stBrd] = $spStatusMeta((string) $event['statut']);
                        $ts = strtotime((string) $event['date']);
                        $dateFr = $ts !== false ? date('d/m/Y', $ts) : (string) $event['date'];
                    ?>
                        <tr style="border-bottom:1px solid #f5e6ee;transition:background .15s;" onmouseover="this.style.background='#fff9fc'" onmouseout="this.style.background='transparent'">
                            <td style="padding:14px 16px;white-space:nowrap;font-weight:700;color:#082653;font-variant-numeric:tabular-nums;"><?= e($dateFr) ?></td>
                            <td style="padding:14px 16px;font-weight:700;color:#082653;"><?= e($event['sujet']) ?></td>
                            <td style="padding:14px 16px;color:#475569;"><?= e($event['type']) ?></td>
                            <td style="padding:14px 16px;color:#475569;"><?= e($event['lieu'] ?: 'En ligne') ?></td>
                            <td style="padding:14px 16px;white-space:nowrap;">
                                <span style="display:inline-flex;align-items:center;padding:4px 11px;border-radius:999px;font-size:.8rem;font-weight:700;color:<?= $stCol ?>;background:<?= $stBg ?>;border:1px solid <?= $stBrd ?>;"><?= e($stTxt) ?></span>
                            </td>
                            <td style="padding:14px 16px;color:#334155;"><?= e($event['sponsor_nom'] ?? 'Aucun') ?></td>
                            <td style="padding:12px 16px;text-align:right;white-space:nowrap;">
                                <div style="display:inline-flex;align-items:center;gap:6px;flex-wrap:nowrap;">
                                    <a href="?page=event_show&amp;id=<?= (int) $event['idE'] ?>" style="display:inline-flex;align-items:center;gap:4px;padding:7px 11px;border-radius:9px;background:#e1fbfc;color:#007d81;border:1px solid #b4eaec;font-size:.82rem;font-weight:700;text-decoration:none;white-space:nowrap;">👁️ Détails</a>
                                    <a href="?page=event_edit&amp;id=<?= (int) $event['idE'] ?>" style="display:inline-flex;align-items:center;gap:4px;padding:7px 11px;border-radius:9px;background:#fff0f7;color:#c5215c;border:1px solid #f5bfd4;font-size:.82rem;font-weight:700;text-decoration:none;white-space:nowrap;">✏️ Modifier</a>
                                    <form method="post" action="?page=event_delete&amp;id=<?= (int) $event['idE'] ?>" style="display:inline;margin:0;" onsubmit="return confirm('Voulez-vous vraiment supprimer l’événement « <?= e(addslashes((string) $event['sujet'])) ?> » ?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                        <button type="submit" style="display:inline-flex;align-items:center;gap:4px;padding:7px 11px;border-radius:9px;background:#fee2e2;color:#b91c1c;border:1px solid #fca5a5;font-size:.82rem;font-weight:700;cursor:pointer;white-space:nowrap;">🗑️ Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
