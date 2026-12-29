<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../controllers/ReclamationController.php';
$uCheck = rsUtilisateur();
if ($uCheck && in_array($uCheck['role'], ['administrateur', 'responsable_service'], true)) {
    header('Location: ../BackOffice/reclamations.php');
    exit;
}
$utilisateur = rsExigerRole(['patient', 'medecin'], '../../../../index.php?action=login');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$erreurs = [];
$valeurs = ['objet' => '', 'contenu' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($valeurs as $champ => $valeur) {
        $valeurs[$champ] = trim((string)($_POST[$champ] ?? $valeur));
    }
    if (!hash_equals($_SESSION['csrf_token'], (string)($_POST['csrf_token'] ?? ''))) {
        $erreurs[] = 'Le formulaire a expiré. Rechargez la page et réessayez.';
    }
    if ($valeurs['objet'] === '' || strlen($valeurs['objet']) > 160) {
        $erreurs[] = 'Choisissez un objet (160 caractères maximum).';
    }
    $fichierRecu = $_FILES['note_vocale'] ?? null;
    $avecVocal = $fichierRecu && (int)$fichierRecu['error'] !== UPLOAD_ERR_NO_FILE;
    $nomFichierVocal = null;
    $extensionVocale = null;
    if ($valeurs['contenu'] === '' && !$avecVocal) {
        $erreurs[] = 'Écrivez un message ou joignez un enregistrement vocal.';
    } elseif (strlen($valeurs['contenu']) > 10000) {
        $erreurs[] = 'Le message ne peut pas dépasser 10 000 caractères.';
    }
    if ($avecVocal) {
        if ((int)$fichierRecu['error'] !== UPLOAD_ERR_OK) {
            $erreurs[] = 'Le fichier vocal n’a pas été reçu correctement. Réessaie avec un fichier de moins de 2 Mo.';
        } elseif ((int)$fichierRecu['size'] < 1 || (int)$fichierRecu['size'] > 2 * 1024 * 1024) {
            $erreurs[] = 'L’enregistrement vocal doit peser au maximum 2 Mo.';
        } else {
            $mimeVocal = (new finfo(FILEINFO_MIME_TYPE))->file((string)$fichierRecu['tmp_name']);
            $extensionsVocales = [
                'audio/webm' => 'webm', 'video/webm' => 'webm', 'audio/ogg' => 'ogg', 'video/ogg' => 'ogg', 'application/ogg' => 'ogg', 'audio/mp4' => 'm4a', 'video/mp4' => 'm4a',
                'audio/mpeg' => 'mp3', 'audio/wav' => 'wav', 'audio/x-wav' => 'wav',
                'audio/aac' => 'aac', 'audio/x-m4a' => 'm4a',
            ];
            if (!isset($extensionsVocales[$mimeVocal])) {
                $erreurs[] = 'Format vocal non pris en charge. Utilise WebM, OGG, MP4, MP3 ou WAV.';
            } else {
                $extensionVocale = $extensionsVocales[$mimeVocal];
            }
        }
    }

    if (empty($erreurs)) {
        $cheminStockageVocal = __DIR__ . '/../../storage/voice';
        if ($avecVocal) {
            if (!is_dir($cheminStockageVocal) && !mkdir($cheminStockageVocal, 0700, true) && !is_dir($cheminStockageVocal)) {
                $erreurs[] = 'Le stockage des enregistrements vocaux n’est pas disponible.';
            } else {
                $nomFichierVocal = bin2hex(random_bytes(20)) . '.' . $extensionVocale;
                if (!move_uploaded_file((string)$fichierRecu['tmp_name'], $cheminStockageVocal . DIRECTORY_SEPARATOR . $nomFichierVocal)) {
                    $erreurs[] = 'Impossible d’enregistrer le fichier vocal.';
                    $nomFichierVocal = null;
                }
            }
        }
    }

    if (empty($erreurs)) {
        try {
            $reclamation = new Reclamation(
                (int)$utilisateur['id'],
                $utilisateur['nom'],
                $utilisateur['email'],
                $valeurs['objet'],
                $valeurs['contenu'],
                'nouvelle',
                null,
                $nomFichierVocal
            );
            (new ReclamationController())->creer($reclamation);
            header('Location: messages.php?created=1');
            exit;
        } catch (Throwable $e) {
            if ($nomFichierVocal !== null && is_file($cheminStockageVocal . DIRECTORY_SEPARATOR . $nomFichierVocal)) {
                unlink($cheminStockageVocal . DIRECTORY_SEPARATOR . $nomFichierVocal);
            }
            $erreurs[] = 'Impossible d’enregistrer votre demande. Vérifiez que la base est installée puis réessayez.';
        }
    }
}

if (!function_exists('e')) { function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES, 'UTF-8'); } }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle réclamation — Répit Santé</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../../../../Views/assets/css/global-header.css">
</head>
<body class="messages-page has-rs-bar" >
<?php
require_once dirname(__DIR__, 4) . '/Views/shared/sidebar-shell.php';
$rsShellOpen = rsRenderSidebarHeader('../../../../', 'reclamation-new');
?>

<div class="rs-universal-bar">
    <a class="rs-universal-brand" href="../../../../index.php?action=home">
        <img src="../../../../Views/assets/img/logo-repit-sante.png" alt="Répit Santé">
        <span>Répit <strong>Santé</strong></span>
    </a>
    <nav class="rs-universal-links" aria-label="Navigation Répit Santé">
        <a href="../../../../index.php?action=home">Accueil</a>
        <a href="../../../../index.php?action=accueil">Rendez-vous</a>
        <a href="../../../../Modules/ActivitiesComplaints/views/FrontOffice/index.php">Activités</a>
        <a href="../../../../Modules/ActivitiesComplaints/views/FrontOffice/messages.php">Réclamations</a>
        <a href="../../../../Modules/SponsorsEvents/index.php?page=public_events">Événements</a>
        <a href="../../../../Modules/SponsorsEvents/index.php?page=public_sponsors">Sponsors</a>
        <a href="../../../../index.html">Articles</a>
        <a href="../../../../dons.html">Dons</a>
        <a class="rs-cta" href="../../../../index.php?action=login">Mon espace</a>
    </nav>
</div>
    <header class="messages-header">
        <nav class="messages-nav" aria-label="Navigation principale">
            <a class="messages-brand" href="index.php"><img src="../assets/img/repit-sante-logo.png" alt="Répit Santé"></a>
            <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="form-nav-links">Menu</button>
            <ul class="messages-nav__links" id="form-nav-links">
                <li><a class="active" href="messages.php">Messages</a></li>
                <li><a href="messages.php#notifications">Notifications</a></li>
                <li><a href="../../../../index.php?action=dashboard">Mon profil</a></li>
            </ul>
        </nav>
    </header>
    <main class="messages-main form-main">
        <a class="back-link" href="messages.php">← Retour à mes messages</a>
        <section class="form-hero">
            <p class="eyebrow">Équipe Répit Santé</p>
            <h1>Nouvelle réclamation</h1>
            <p>Présentez votre demande. L’équipe pourra vous répondre et mettre à jour son suivi.</p>
        </section>
        <section class="patient-form-card">
            <?php if (!empty($erreurs)): ?>
                <div class="module-alert" role="alert"><ul><?php foreach ($erreurs as $erreur): ?><li><?= e($erreur) ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <div class="field-group">
                    <label for="objet">Objet de votre demande</label>
                    <input id="objet" name="objet" maxlength="160" value="<?= e($valeurs['objet']) ?>" placeholder="Ex. Question sur le suivi d’un rendez-vous" required>
                </div>
                <div class="field-group">
                    <label for="contenu">Votre message (texte ou vocal)</label>
                    <textarea id="contenu" name="contenu" rows="7" maxlength="10000" placeholder="Expliquez votre demande à l’équipe…"><?= e($valeurs['contenu']) ?></textarea>
                    <div class="speech-control"><button class="speech-button" type="button" data-speech-target="contenu" aria-pressed="false">🎙 Dicter</button><span class="speech-status" data-speech-status="contenu" aria-live="polite">Dictée française traitée sur cet appareil.</span></div>
                    <p class="field-hint">Tu peux écrire, dicter le texte ou envoyer seulement un enregistrement. Maximum vocal : 2 Mo.</p>
                </div>
                <section class="voice-upload-card" aria-label="Enregistrement vocal">
                    <div><h2>Envoyer une réclamation vocale</h2><p>Enregistre jusqu’à deux minutes ou choisis un fichier audio.</p></div>
                    <div class="voice-control-row"><button class="voice-record-button" type="button" data-voice-record>● Enregistrer ma voix</button><span class="voice-record-status" data-voice-status aria-live="polite">L’enregistrement sera envoyé à l’application Répit Santé.</span></div>
                    <audio class="voice-preview" data-voice-preview controls preload="metadata" hidden></audio>
                    <div class="field-group voice-file-field"><label for="note_vocale">Ou choisir un fichier audio</label><input id="note_vocale" name="note_vocale" type="file" accept="audio/*" data-voice-file></div>
                </section>
                <div class="form-actions">
                    <a class="quiet-button" href="messages.php">Annuler</a>
                    <button class="pink-button" type="submit">Envoyer la demande <span aria-hidden="true">→</span></button>
                </div>
            </form>
        </section>
    </main>
    <footer class="messages-footer"><span>Répit Santé</span><span>Un parcours de soins coordonné, moins de déplacements.</span></footer>
    <script>
        const toggle = document.querySelector('.nav-toggle');
        if (toggle) toggle.addEventListener('click', () => {
            const open = toggle.getAttribute('aria-expanded') === 'true';
            toggle.setAttribute('aria-expanded', String(!open));
            document.getElementById('form-nav-links').classList.toggle('is-open', !open);
        });
    </script>
    <script src="../assets/js/speech-to-text.js"></script>
    <script src="../assets/js/voice-recording.js"></script>
    <script src="../assets/js/notifications.js" data-stream-url="../api/notifications-stream.php"></script>
<?php if (!empty($rsShellOpen)) { rsRenderSidebarFooter(true); } ?>
</body>
</html>

