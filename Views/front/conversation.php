<?php
$peerRoleLabel = match ((string) ($conversation['peer_role'] ?? 'user')) {
    'admin' => 'Administrateur',
    'medecin' => 'Médecin',
    'responsable_service' => 'Responsable de service',
    default => 'Utilisateur',
};
$currentUserId = $account->getId();
$messages = $conversation['messages'] ?? [];
?>
<section style="background:#fff;border:1px solid #f0dce5;border-radius:22px;overflow:hidden;box-shadow:0 12px 30px rgba(8,38,83,.07);display:flex;flex-direction:column;min-height:520px;max-width:980px;margin-bottom:84px;">
    <div style="padding:14px 20px;background:linear-gradient(115deg,#082653,#0c3c73);color:#fff;display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:12px;">
            <a href="<?= e(url('messages')) ?>" style="color:#fff;text-decoration:none;background:rgba(255,255,255,.16);padding:7px 12px;border-radius:10px;font-weight:700;font-size:.86rem;">← Retour</a>
            <span style="width:42px;height:42px;border-radius:50%;background:rgba(0,174,182,.35);display:grid;place-items:center;font-weight:800;"><?= e(mb_strtoupper(mb_substr((string) ($conversation['peer_name'] ?? 'U'), 0, 2))) ?></span>
            <div>
                <strong style="display:block;font-size:1.02rem;"><?= e($conversation['peer_name'] ?? '') ?></strong>
                <span style="font-size:.8rem;opacity:.85;"><?= e($peerRoleLabel) ?></span>
            </div>
        </div>
        <span style="font-size:.8rem;background:rgba(255,255,255,.15);padding:5px 12px;border-radius:999px;">🔒 Échange sécurisé</span>
    </div>

    <div id="rs-conv-log" style="flex:1;padding:20px;background:#fff9fc;overflow-y:auto;max-height:420px;display:flex;flex-direction:column;gap:12px;">
        <?php if (empty($messages)): ?>
            <p style="text-align:center;color:#64748b;margin:auto;">Aucun message pour le moment. Écrivez votre premier message ci-dessous 👋</p>
        <?php else: ?>
            <?php foreach ($messages as $m):
                $mine = ((int) $m['sender_id'] === $currentUserId);
            ?>
                <div style="align-self:<?= $mine ? 'flex-end' : 'flex-start' ?>;max-width:78%;background:<?= $mine ? 'linear-gradient(135deg,#f32972,#d62062)' : '#ffffff' ?>;color:<?= $mine ? '#fff' : '#082653' ?>;border:<?= $mine ? '0' : '1px solid #eedbe4' ?>;padding:11px 15px;border-radius:16px;<?= $mine ? 'border-bottom-right-radius:4px;' : 'border-bottom-left-radius:4px;' ?>box-shadow:0 4px 12px rgba(8,38,83,.06);">
                    <p style="margin:0;line-height:1.5;white-space:pre-wrap;overflow-wrap:anywhere;"><?= e($m['body']) ?></p>
                    <span style="display:block;margin-top:5px;font-size:.72rem;opacity:.78;text-align:<?= $mine ? 'right' : 'left' ?>;"><?= e($m['date_label'] ?? $m['created_at'] ?? '') ?><?= $mine ? ' ✓' : '' ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (!empty($errors['body'])): ?>
        <p role="alert" style="margin:0;padding:8px 18px;background:#fff0f4;color:#b42350;font-weight:700;font-size:.88rem;border-top:1px solid #f3bfd0;"><?= e($errors['body']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= e(url('message-send')) ?>" style="padding:12px 16px;border-top:1px solid #f0dce5;background:#fff;display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0;">
        <?php require __DIR__ . '/../layouts/csrf.php'; ?>
        <input type="hidden" name="id" value="<?= (int) $conversation['id'] ?>">
        <button type="button" id="rs-emoji-btn" title="Insérer un emoji" style="background:#fff0f7;color:#c5215c;border:1px solid #f3c4d7;border-radius:10px;padding:9px 11px;cursor:pointer;font-size:1.05rem;">😊</button>
        <button type="button" id="rs-dict-btn" title="Dictée vocale" style="background:#e1fbfc;color:#007d81;border:1px solid #b9ecee;border-radius:10px;padding:9px 11px;cursor:pointer;font-size:1.05rem;">🎙️</button>
        <input type="text" id="rs-msg-input" name="body" value="<?= e($body ?? '') ?>" maxlength="5000" required placeholder="Écrivez votre message…" style="flex:1;min-width:180px;padding:11px 14px;border:1.5px solid #e2cdd8;border-radius:12px;font-size:.95rem;">
        <button type="submit" style="background:linear-gradient(120deg,#f32972,#c5215c);color:#fff;border:0;border-radius:12px;padding:11px 18px;font-weight:700;cursor:pointer;white-space:nowrap;">Envoyer ➤</button>
    </form>
    <p id="rs-dict-status" role="status" aria-live="polite" hidden style="margin:0;padding:6px 16px 10px;font-size:.82rem;color:#b42350;background:#fff;"></p>
</section>
<script>
(function(){
    const log = document.getElementById('rs-conv-log');
    if (log) log.scrollTop = log.scrollHeight;
    const inp = document.getElementById('rs-msg-input');
    const dictStatus = document.getElementById('rs-dict-status');
    const emojis = ['😊','🙏','👍','❤️','🩺','📅','✅','👋'];
    let idx = 0;
    document.getElementById('rs-emoji-btn')?.addEventListener('click', () => {
        if (!inp) return;
        inp.value += (inp.value ? ' ' : '') + emojis[idx++ % emojis.length];
        inp.focus();
    });
    document.getElementById('rs-dict-btn')?.addEventListener('click', (ev) => {
        const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SR) {
            if (dictStatus) { dictStatus.textContent = 'Dictée vocale non disponible sur ce navigateur.'; dictStatus.hidden = false; }
            return;
        }
        if (dictStatus) dictStatus.hidden = true;
        const rec = new SR();
        rec.lang = 'fr-FR';
        ev.currentTarget.textContent = '🔴';
        rec.onresult = (e) => {
            const t = e.results?.[0]?.[0]?.transcript || '';
            if (inp && t) inp.value += (inp.value ? ' ' : '') + t;
        };
        rec.onend = () => { ev.currentTarget.textContent = '🎙️'; };
        rec.onerror = () => {
            ev.currentTarget.textContent = '🎙️';
            if (dictStatus) { dictStatus.textContent = 'Microphone indisponible ou permission refusée.'; dictStatus.hidden = false; }
        };
        rec.start();
    });
})();
</script>
