<?php
$title = 'Consulter une fiche';
$activePage = 'records';
$timelineItems = [[
    'date' => (string) $record['date'],
    'title' => 'Fiche médicale',
    'description' => (string) $record['maladies'],
    'kind' => 'record',
    'id' => null,
]];
foreach ($prescriptions as $item) {
    if ((int) $item['id_fiche'] !== (int) $record['id_fiche']) {
        continue;
    }
    $timelineItems[] = [
        'date' => (string) $item['date'],
        'title' => 'Ordonnance',
        'description' => (string) $item['medicaments'],
        'kind' => 'prescription',
        'id' => (int) $item['id_ordonnance'],
    ];
}
usort($timelineItems, static fn(array $first, array $second): int => strcmp($first['date'], $second['date']));
?>
<div class="page-heading"><div><a class="back-link" href="<?= e(url('records')) ?>">← Fiches médicales</a><span class="eyebrow">FICHE N°<?= e($record['id_fiche']) ?></span><h1>Détails de la fiche médicale</h1></div><div class="hero-actions"><a class="button button-secondary" title="Télécharger la fiche médicale en PDF" href="<?= e(url('download-record', ['id' => $record['id_fiche']])) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M5 17v3h14v-3"/></svg>Télécharger la fiche médicale en PDF</a><a class="button button-primary" title="Modifier la fiche" href="<?= e(url('record-edit', ['id' => $record['id_fiche']])) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5 5 5M4 20l4-.8L19 8a2.1 2.1 0 0 0-3-3L5 16l-1 4Z"/></svg>Modifier</a></div></div>
<div class="detail-grid"><section class="card detail-card"><h2>Informations de la fiche</h2><dl class="detail-list">
    <div><dt>Utilisateur fictif</dt><dd><?= e($record['id_user']) ?></dd></div><div><dt>Groupe sanguin</dt><dd><span class="blood-pill"><?= e($record['type_sanguin']) ?></span></dd></div>
    <div><dt>Maladies / antécédents</dt><dd><?= nl2br(e($record['maladies'])) ?></dd></div><div><dt>Description</dt><dd><?= nl2br(e($record['description'])) ?></dd></div><div><dt>Date</dt><dd><?= e($record['date']) ?></dd></div>
</dl></section><section class="card detail-card"><h2>Chronologie médicale</h2>
    <?php if (!$prescriptions): ?><p class="small-muted">Aucune ordonnance n’est associée à cette fiche.</p><?php endif; ?>
    <div class="medical-timeline" aria-label="Chronologie de la fiche et des ordonnances"><?php foreach ($timelineItems as $item): ?><article class="timeline-entry">
        <span class="timeline-marker" aria-hidden="true"><svg viewBox="0 0 24 24"><?php if ($item['kind'] === 'record'): ?><path d="M7 3h8l4 4v14H7a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3Z"/><path d="M15 3v5h5M8 13h8M8 17h8"/><?php else: ?><path d="M7 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M9 8h6M9 12h6M9 16h2m2 0h2"/><?php endif; ?></svg></span>
        <div class="timeline-content"><div class="timeline-meta"><time datetime="<?= e($item['date']) ?>"><?= e($item['date']) ?></time><span class="timeline-badge"><?= $item['kind'] === 'record' ? 'Fiche médicale' : 'Ordonnance' ?></span></div><h3><?= e($item['title']) ?></h3><p><?= e($item['description']) ?></p>
            <?php if ($item['id'] !== null): ?><a class="timeline-link" title="Consulter l’ordonnance" href="<?= e(url('prescription-detail', ['id' => $item['id']])) ?>">Consulter l’ordonnance <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a><?php endif; ?>
        </div></article><?php endforeach; ?></div>
    <a class="button button-secondary button-spaced" href="<?= e(url('prescription-create')) ?>">＋ Ajouter une ordonnance</a>
</section></div>
<section class="card ai-summary-card">
    <div class="ai-summary-intro">
        <span class="eyebrow">ASSISTANCE GEMINI</span>
        <h2>Résumé intelligent</h2>
        <p>Un brouillon factuel est généré à partir des informations de cette fiche. Il ne constitue ni un diagnostic ni une prescription.</p>
    </div>
    <form method="post" action="<?= e(url('generate-summary')) ?>" class="ai-summary-form" data-gemini-summary-form>
        <?= csrf_field() ?>
        <input type="hidden" name="id_fiche" value="<?= e($record['id_fiche']) ?>">
        <label class="ai-summary-consent">
            <input type="checkbox" name="external_confirmation" value="1" required>
            <span>Je confirme que cette fiche contient uniquement des données fictives et j’autorise l’envoi de ses informations médicales à Google Gemini pour créer un brouillon.</span>
        </label>
        <button class="button button-primary" type="submit" data-summary-generate>Générer un résumé intelligent</button>
        <p class="ai-chat-loading" data-summary-loading hidden><span aria-hidden="true"></span>Gemini prépare le résumé…</p>
    </form>
    <?php if (is_array($geminiSummary ?? null)): ?>
        <div class="ai-summary-result">
            <div class="ai-summary-result-heading">
                <h3>Résumé factuel proposé</h3>
                <?php if (!empty($geminiSummary['validated'])): ?>
                    <span class="ai-summary-badge ai-summary-badge-validated">Validé par le médecin</span>
                <?php else: ?>
                    <span class="ai-summary-badge">À valider</span>
                <?php endif; ?>
            </div>
            <p id="ai-summary-text"><?= nl2br(e($geminiSummary['resume_factuel'] ?? '')) ?></p>
            <h4>Points à vérifier</h4>
            <?php if (!empty($geminiSummary['points_a_verifier'])): ?>
                <ul><?php foreach ($geminiSummary['points_a_verifier'] as $point): ?><li><?= e($point) ?></li><?php endforeach; ?></ul>
            <?php else: ?>
                <p class="small-muted">Aucun point à vérifier n’a été retourné.</p>
            <?php endif; ?>
            <?php if (empty($geminiSummary['validated'])): ?>
                <form method="post" action="<?= e(url('validate-summary')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_fiche" value="<?= e($record['id_fiche']) ?>">
                    <button class="button button-secondary" type="submit">Valider ce résumé</button>
                </form>
            <?php endif; ?>
            <button class="button button-outline button-small" type="button" data-copy-summary="#ai-summary-text">Copier le résumé</button>
            <span class="small-muted" data-copy-summary-status role="status" aria-live="polite"></span>
            <p class="ai-summary-disclaimer">Le résumé reste dans la session du médecin et n’est pas enregistré dans la base. Vérifiez-le avant toute utilisation.</p>
        </div>
    <?php endif; ?>
    <section class="ai-chat-panel" aria-labelledby="ai-chat-title">
        <div class="ai-chat-heading">
            <div><h3 id="ai-chat-title">Discuter avec Gemini</h3><p>Réponses limitées aux informations de cette fiche et à ses ordonnances associées.</p></div>
            <?php if ($geminiChatHistory ?? []): ?>
                <form method="post" action="<?= e(url('clear-gemini-chat')) ?>" data-confirm="Effacer cette conversation temporaire ?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_fiche" value="<?= e($record['id_fiche']) ?>">
                    <button class="button button-outline button-small" type="submit">Effacer la conversation</button>
                </form>
            <?php endif; ?>
        </div>
        <div class="ai-chat-transcript" aria-live="polite" aria-relevant="additions text">
            <?php if (empty($geminiChatHistory)): ?>
                <p class="ai-chat-empty">Posez une question sur les informations enregistrées. Les éléments absents seront signalés.</p>
            <?php else: ?>
                <?php foreach ($geminiChatHistory as $turn): ?>
                    <article class="ai-chat-turn">
                        <div class="ai-chat-message ai-chat-message-user"><strong>Vous</strong><p><?= nl2br(e($turn['question'])) ?></p></div>
                        <div class="ai-chat-message ai-chat-message-gemini"><strong>Gemini</strong><p><?= nl2br(e($turn['answer'])) ?></p></div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <form class="ai-chat-form" method="post" action="<?= e(url('ask-gemini')) ?>" data-gemini-chat-form>
            <?= csrf_field() ?>
            <input type="hidden" name="id_fiche" value="<?= e($record['id_fiche']) ?>">
            <label class="ai-summary-consent">
                <input type="checkbox" name="external_confirmation" value="1" required>
                <span>Je confirme que le dossier est fictif et que ma question ne contient aucune donnée personnelle identifiante.</span>
            </label>
            <label for="gemini-question">Votre question</label>
            <div class="ai-chat-controls">
                <textarea id="gemini-question" name="question" maxlength="1200" rows="3" required placeholder="Posez une question sur cette fiche ou ses ordonnances..."></textarea>
                <button class="button button-primary" type="submit" data-chat-send>Envoyer</button>
            </div>
            <p class="ai-chat-loading" data-chat-loading hidden><span aria-hidden="true"></span>Gemini prépare une réponse à partir du dossier…</p>
        </form>
        <p class="ai-summary-disclaimer">Assistant documentaire uniquement : aucun diagnostic, traitement, dosage ou conseil thérapeutique n’est généré. Le médecin doit vérifier toute réponse.</p>
    </section>
</section>
