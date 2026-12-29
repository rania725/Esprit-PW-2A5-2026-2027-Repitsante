<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:20px;">
    <div>
        <h2 style="margin:0 0 4px;font-size:1.55rem;color:#082653;display:flex;align-items:center;gap:10px;">🤝 Administration des sponsors</h2>
        <p style="margin:0;color:#64748b;font-size:.95rem;">Gérez vos partenaires, prospects et événements associés.</p>
    </div>
    <a href="?page=sponsor_create" style="display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:12px;background:linear-gradient(120deg,#f32972,#c5215c);color:#fff;font-weight:700;text-decoration:none;box-shadow:0 8px 20px rgba(243,41,114,.25);white-space:nowrap;">＋ Ajouter un sponsor</a>
</div>

<?php if (!$sponsors): ?>
    <div style="background:#fff;border:1px dashed #e2cdd8;border-radius:20px;padding:42px 24px;text-align:center;color:#64748b;">
        <p style="margin:0 0 12px;">Aucun sponsor enregistré.</p>
    </div>
<?php else: ?>
    <div style="background:#fff;border:1px solid #f0dce5;border-radius:20px;box-shadow:0 10px 28px rgba(8,38,83,.06);overflow:hidden;">
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;min-width:860px;font-family:'Segoe UI',system-ui,Arial,sans-serif;">
                <thead>
                    <tr style="background:#fff4f9;border-bottom:1px solid #f0dce5;text-align:left;font-size:.78rem;text-transform:uppercase;letter-spacing:.7px;color:#082653;">
                        <th style="padding:14px 16px;">Logo</th>
                        <th style="padding:14px 16px;">🤝 Nom</th>
                        <th style="padding:14px 16px;">🏷️ Catégorie</th>
                        <th style="padding:14px 16px;">Type</th>
                        <th style="padding:14px 16px;">📊 Statut</th>
                        <th style="padding:14px 16px;text-align:center;">🎉 Évén.</th>
                        <th style="padding:14px 16px;text-align:right;white-space:nowrap;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sponsors as $sponsor): ?>
                        <tr style="border-bottom:1px solid #f5e6ee;transition:background .15s;" onmouseover="this.style.background='#fff9fc'" onmouseout="this.style.background='transparent'">
                            <td style="padding:12px 16px;">
                                <?php if (!empty($sponsor['logo'])): ?>
                                    <img src="<?= e(spResolveAsset((string) $sponsor['logo'])) ?>" alt="Logo de <?= e($sponsor['nom']) ?>" style="width:52px;height:36px;object-fit:contain;border-radius:8px;background:#f8fafc;padding:3px;border:1px solid #e2e8f0;">
                                <?php else: ?>
                                    <span style="display:inline-grid;place-items:center;width:44px;height:36px;border-radius:8px;background:#fff0f7;color:#c5215c;font-weight:800;">S</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:14px 16px;font-weight:700;color:#082653;"><?= e($sponsor['nom']) ?></td>
                            <td style="padding:14px 16px;color:#475569;"><?= e($sponsor['categorie']) ?></td>
                            <td style="padding:14px 16px;color:#475569;"><?= e($sponsor['type_partenariat']) ?></td>
                            <td style="padding:14px 16px;white-space:nowrap;">
                                <?php if ($sponsor['est_prospect']): ?>
                                    <span style="display:inline-flex;padding:4px 11px;border-radius:999px;font-size:.8rem;font-weight:700;color:#1d4ed8;background:#eff6ff;border:1px solid #bfdbfe;">Prospect</span>
                                <?php else: ?>
                                    <span style="display:inline-flex;padding:4px 11px;border-radius:999px;font-size:.8rem;font-weight:700;color:#007d81;background:#dcf8f6;border:1px solid #a7ebe7;">Partenaire</span>
                                <?php endif; ?>
                            </td>
                            <td style="padding:14px 16px;text-align:center;font-weight:800;color:#082653;"><?= (int) $sponsor['nombre_evenements'] ?></td>
                            <td style="padding:12px 16px;text-align:right;white-space:nowrap;">
                                <div style="display:inline-flex;align-items:center;gap:6px;flex-wrap:nowrap;">
                                    <a href="?page=sponsor_show&amp;id=<?= (int) $sponsor['idS'] ?>" style="display:inline-flex;align-items:center;gap:4px;padding:7px 11px;border-radius:9px;background:#e1fbfc;color:#007d81;border:1px solid #b4eaec;font-size:.82rem;font-weight:700;text-decoration:none;white-space:nowrap;">👁️ Détails</a>
                                    <a href="?page=sponsor_edit&amp;id=<?= (int) $sponsor['idS'] ?>" style="display:inline-flex;align-items:center;gap:4px;padding:7px 11px;border-radius:9px;background:#fff0f7;color:#c5215c;border:1px solid #f5bfd4;font-size:.82rem;font-weight:700;text-decoration:none;white-space:nowrap;">✏️ Modifier</a>
                                    <form method="post" action="?page=sponsor_delete&amp;id=<?= (int) $sponsor['idS'] ?>" style="display:inline;margin:0;" onsubmit="return confirm('Supprimer ce sponsor ? Les événements associés seront conservés.');">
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
