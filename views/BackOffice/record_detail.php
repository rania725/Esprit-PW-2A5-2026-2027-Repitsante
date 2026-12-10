<?php $title = 'Consulter une fiche'; $activePage = 'records'; ?>
<div class="page-heading"><div><a class="back-link" href="<?= e(url('records')) ?>">← Fiches médicales</a><span class="eyebrow">FICHE N°<?= e($record['id_fiche']) ?></span><h1>Détails de la fiche médicale</h1></div><a class="button button-primary" href="<?= e(url('record-edit', ['id' => $record['id_fiche']])) ?>">Modifier</a></div>
<div class="detail-grid"><section class="card detail-card"><h2>Informations de la fiche</h2><dl class="detail-list">
    <div><dt>Utilisateur fictif</dt><dd><?= e($record['id_user']) ?></dd></div><div><dt>Groupe sanguin</dt><dd><span class="blood-pill"><?= e($record['type_sanguin']) ?></span></dd></div>
    <div><dt>Maladies / antécédents</dt><dd><?= nl2br(e($record['maladies'])) ?></dd></div><div><dt>Description</dt><dd><?= nl2br(e($record['description'])) ?></dd></div><div><dt>Date</dt><dd><?= e($record['date']) ?></dd></div>
</dl></section><section class="card detail-card"><h2>Ordonnances liées (<?= e($record['ordonnance_count']) ?>)</h2>
    <?php if (!$prescriptions): ?><p class="small-muted">Aucune ordonnance.</p><?php else: ?><ul class="simple-list"><?php foreach ($prescriptions as $item): if ((int) $item['id_fiche'] !== (int) $record['id_fiche']) continue; ?><li><div><strong>Ordonnance #<?= e($item['id_ordonnance']) ?></strong><span><?= e($item['date']) ?> · <?= e($item['medicaments']) ?></span></div><a href="<?= e(url('prescription-detail', ['id' => $item['id_ordonnance']])) ?>">Consulter →</a></li><?php endforeach; ?></ul><?php endif; ?>
    <a class="button button-secondary button-spaced" href="<?= e(url('prescription-create')) ?>">＋ Ajouter une ordonnance</a>
</section></div>
<section class="card ai-summary-card">
    <div class="ai-summary-intro">
        <span class="eyebrow">ASSISTANCE GEMINI</span>
        <h2>Résumé intelligent</h2>
        <p>Un brouillon factuel est généré à partir des informations de cette fiche. Il ne constitue ni un diagnostic ni une prescription.</p>
    </div>
    <form method="post" action="<?= e(url('generate-summary')) ?>" class="ai-summary-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id_fiche" value="<?= e($record['id_fiche']) ?>">
        <label class="ai-summary-consent">
            <input type="checkbox" name="external_confirmation" value="1" required>
            <span>Je confirme que cette fiche contient uniquement des données fictives et j’autorise l’envoi de ses informations médicales à Google Gemini pour créer un brouillon.</span>
        </label>
        <button class="button button-primary" type="submit">Générer un résumé intelligent</button>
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
            <p><?= nl2br(e($geminiSummary['resume_factuel'] ?? '')) ?></p>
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
            <p class="ai-summary-disclaimer">Le résumé reste dans la session du médecin et n’est pas enregistré dans la base. Vérifiez-le avant toute utilisation.</p>
        </div>
    <?php endif; ?>
</section>
