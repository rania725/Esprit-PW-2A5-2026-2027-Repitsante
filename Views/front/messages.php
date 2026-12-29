<section style="display:grid;grid-template-columns:minmax(290px,360px) minmax(0,1fr);gap:18px;align-items:stretch;min-height:540px;">
    <!-- Colonne gauche : conversations -->
    <aside style="background:#fff;border:1px solid #f0dce5;border-radius:20px;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 10px 26px rgba(8,38,83,.06);">
        <div style="padding:16px 18px;border-bottom:1px solid #f4e5ec;display:flex;align-items:center;justify-content:space-between;gap:10px;">
            <div>
                <h2 style="margin:0;font-size:1.15rem;color:#082653;">💬 Conversations</h2>
                <span style="font-size:.8rem;color:#64748b;"><?= count($conversations) ?> échange(s)</span>
            </div>
            <a href="<?= e(url('message-new')) ?>" style="display:inline-flex;align-items:center;gap:6px;padding:8px 13px;border-radius:10px;background:#f32972;color:#fff;font-size:.86rem;font-weight:700;text-decoration:none;white-space:nowrap;">✏️ Nouveau</a>
        </div>
        <form action="index.php" method="get" role="search" style="padding:12px 14px;border-bottom:1px solid #f4e5ec;display:flex;gap:8px;">
            <input type="hidden" name="action" value="messages">
            <input type="search" name="q" value="<?= e($query) ?>" maxlength="150" placeholder="🔍 Rechercher une conversation…" style="flex:1;min-width:0;padding:9px 12px;border:1.5px solid #e2cdd8;border-radius:10px;font-size:.9rem;">
            <button type="submit" style="padding:9px 12px;border:0;border-radius:10px;background:#e1fbfc;color:#007d81;font-weight:700;cursor:pointer;">OK</button>
        </form>
        <div style="flex:1;overflow-y:auto;padding:10px;display:flex;flex-direction:column;gap:6px;">
            <?php if ($conversations === []): ?>
                <p style="text-align:center;color:#64748b;font-size:.9rem;padding:24px 14px;margin:0;"><?= $query === '' ? 'Aucune conversation pour le moment.' : 'Aucun résultat pour cette recherche.' ?></p>
            <?php else: ?>
                <?php foreach ($conversations as $conversation):
                    $unread = (int) $conversation['unread_count'];
                    $peerRoleLabel = match ((string) $conversation['peer_role']) {
                        'admin' => 'Administrateur',
                        'medecin' => 'Médecin',
                        'responsable_service' => 'Resp. service',
                        default => 'Utilisateur',
                    };
                ?>
                    <a href="<?= e(url('conversation', ['id' => $conversation['id']])) ?>" style="display:flex;align-items:center;gap:12px;padding:11px 12px;border-radius:14px;text-decoration:none;border:1px solid <?= $unread > 0 ? '#f3c4d7' : 'transparent' ?>;background:<?= $unread > 0 ? '#fff5fa' : '#f8fafc' ?>;transition:background .15s;">
                        <span style="width:42px;height:42px;flex:0 0 42px;border-radius:50%;background:linear-gradient(135deg,#e1fbfc,#fff0f7);color:#082653;font-weight:800;display:grid;place-items:center;font-size:.95rem;"><?= e(mb_strtoupper(mb_substr($conversation['peer_name'], 0, 2))) ?></span>
                        <span style="flex:1;min-width:0;">
                            <strong style="display:block;color:#082653;font-size:.94rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($conversation['peer_name']) ?></strong>
                            <span style="display:block;font-size:.76rem;color:#007d81;font-weight:700;"><?= e($peerRoleLabel) ?></span>
                            <span style="display:block;font-size:.82rem;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= e($conversation['last_message'] ?? 'Ouvrir la conversation…') ?></span>
                        </span>
                        <?php if ($unread > 0): ?>
                            <span style="background:#f32972;color:#fff;font-size:.75rem;font-weight:800;padding:3px 8px;border-radius:999px;"><?= $unread ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>

    <!-- Colonne droite : état vide accueillant -->
    <div style="background:#fff;border:1px solid #f0dce5;border-radius:20px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:42px 28px;box-shadow:0 10px 26px rgba(8,38,83,.06);">
        <div style="width:92px;height:92px;border-radius:28px;background:linear-gradient(145deg,#fff0f7,#e1fbfc);display:grid;place-items:center;font-size:2.6rem;margin-bottom:18px;box-shadow:0 12px 26px rgba(8,38,83,.08);">💌</div>
        <h2 style="margin:0 0 8px;color:#082653;font-size:1.45rem;">Votre messagerie médicale</h2>
        <p style="margin:0 0 22px;color:#64748b;max-width:420px;line-height:1.6;">Sélectionnez une conversation à gauche ou démarrez un nouvel échange sécurisé avec votre équipe de soins, un médecin ou l’administration.</p>
        <a href="<?= e(url('message-new')) ?>" style="display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border-radius:12px;background:linear-gradient(120deg,#f32972,#c5215c);color:#fff;font-weight:700;text-decoration:none;box-shadow:0 10px 22px rgba(243,41,114,.25);">✏️ Commencer une conversation</a>
    </div>
</section>
