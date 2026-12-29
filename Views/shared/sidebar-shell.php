<?php
declare(strict_types=1);

/**
 * Coque latérale permanente partagée pour les modules externes (Sponsors/Événements,
 * Activités/Réclamations, Articles/Commentaires/Dons/Comptes).
 * Lorsque l'utilisateur est connecté, affiche EXACTEMENT la même barre latérale que
 * l'espace médecin/admin/utilisateur/service. Sinon affiche le header public horizontal.
 */
require_once dirname(__DIR__, 2) . '/config/http.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

function rsShellUser(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        startSession();
    }
    $uid = (int) ($_SESSION['user_id'] ?? 0);
    if ($uid <= 0) {
        return null;
    }
    try {
        $st = Database::getConnection()->prepare(
            'SELECT id, username, first_name, last_name, email, role, profile_photo, is_blocked FROM users WHERE id = ? LIMIT 1'
        );
        $st->execute([$uid]);
        $row = $st->fetch();
        if (!$row || (int) $row['is_blocked'] === 1) {
            return null;
        }
        $fullName = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
        $row['full_name'] = $fullName !== '' ? $fullName : (string) $row['username'];
        $row['role_label'] = match ($row['role']) {
            'admin' => 'Administrateur',
            'medecin' => 'Médecin',
            'responsable_service' => 'Responsable de service',
            default => 'Utilisateur',
        };
        return $row;
    } catch (Throwable) {
        return null;
    }
}

function rsRenderSidebarHeader(string $basePrefix, string $activeKey = '', string $pageTitle = 'Répit Santé'): bool
{
    $user = rsShellUser();
    if (!$user) {
        return false; // Visiteur public -> garder la barre horizontale publique
    }

    $rsRole = (string) $user['role'];
    $rsCurrent = $activeKey !== '' ? $activeKey : (string) ($_GET['action'] ?? $_GET['page'] ?? 'home');
    $rsNavPrefix = $basePrefix;
    $csrf = csrfToken();
    $initial = mb_strtoupper(mb_substr((string) $user['full_name'], 0, 1));
    $homeLink = match ($rsRole) {
        'admin' => $basePrefix . 'index.php?action=admin',
        'medecin' => $basePrefix . 'index.php?action=medical',
        'responsable_service' => $basePrefix . 'Modules/ActivitiesComplaints/views/BackOffice/reclamations.php',
        default => $basePrefix . 'index.php?action=dashboard',
    };
    ?>
    <link rel="stylesheet" href="<?= e($basePrefix . 'Views/assets/css/unified-shell.css') ?>">
    <style>
        body.rs-shell-active {
            display: flex !important;
            flex-direction: row !important;
            align-items: stretch !important;
            min-height: 100vh !important;
            background: #fff2f8 !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        body.rs-shell-active > .rs-universal-bar,
        body.rs-shell-active > header.site-header,
        body.rs-shell-active > header.front-header,
        body.rs-shell-active > header.admin-topbar,
        body.rs-shell-active > header.messages-header,
        body.rs-shell-active > header.service-header,
        body.rs-shell-active > aside.admin-sidebar,
        body.rs-shell-active > .admin-footer,
        body.rs-shell-active .rs-shell-main > .rs-universal-bar,
        body.rs-shell-active .rs-shell-main > header.site-header,
        body.rs-shell-active .rs-shell-main > header.front-header,
        body.rs-shell-active .rs-shell-main > header.admin-topbar,
        body.rs-shell-active .rs-shell-main > header.messages-header,
        body.rs-shell-active .rs-shell-main > header.service-header,
        body.rs-shell-active .rs-shell-main .service-shell > header.service-header,
        body.rs-shell-active .rs-shell-main .messages-shell > header.messages-header,
        body.rs-shell-active .rs-shell-main .service-sidebar,
        body.rs-shell-active .rs-shell-main aside.sidebar,
        body.rs-shell-active .rs-shell-main aside.admin-sidebar {
            display: none !important;
        }
        body.rs-shell-active .rs-shell-main .service-layout,
        body.rs-shell-active .rs-shell-main .backoffice-layout,
        body.rs-shell-active .rs-shell-main .admin-layout,
        body.rs-shell-active .rs-shell-main .dashboard-layout,
        body.rs-shell-active .rs-shell-main .layout {
            display: block !important;
            grid-template-columns: 1fr !important;
            margin-left: 0 !important;
            width: 100% !important;
        }
        body.rs-shell-active .rs-shell-main .service-main,
        body.rs-shell-active .rs-shell-main .main-content {
            margin-left: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            padding: 0 !important;
        }
        body.rs-shell-active > .rs-shell-sidebar {
            position: sticky !important;
            top: 0 !important;
            height: 100vh !important;
            width: 268px !important;
            min-width: 268px !important;
            display: flex !important;
            flex-direction: column !important;
            overflow: hidden !important;
            background: #ffffff !important;
            border-right: 1px solid #f0dce5 !important;
            box-shadow: 4px 0 24px rgba(8, 38, 83, 0.04) !important;
            padding: 18px 14px 16px !important;
            box-sizing: border-box !important;
            z-index: 50 !important;
        }
        body.rs-shell-active > .rs-shell-main {
            flex: 1 1 auto !important;
            min-width: 0 !important;
            padding: 24px clamp(16px, 3vw, 38px) 52px !important;
            margin: 0 !important;
            box-sizing: border-box !important;
        }
        body.rs-shell-active > .rs-shell-main main,
        body.rs-shell-active > .rs-shell-main .conteneur,
        body.rs-shell-active > .rs-shell-main .admin-content,
        body.rs-shell-active > .rs-shell-main .service-shell,
        body.rs-shell-active > .rs-shell-main .messages-shell {
            margin-left: 0 !important;
            max-width: 100% !important;
            padding: 0 !important;
            background: transparent !important;
        }
        @media (max-width: 960px) {
            body.rs-shell-active { display: block !important; }
            body.rs-shell-active > .rs-shell-sidebar {
                position: static !important;
                width: 100% !important;
                min-width: 0 !important;
                height: auto !important;
            }
            body.rs-shell-active > .rs-shell-sidebar .sidebar-nav {
                max-height: 300px !important;
            }
        }
    </style>
    <aside class="sidebar rs-shell-sidebar">
        <a class="sidebar-brand" href="<?= e($homeLink) ?>" aria-label="Répit Santé">
            <img src="<?= e($basePrefix . 'Views/assets/img/logo-repit-sante.png') ?>" alt="Répit Santé" width="292" height="269">
        </a>
        <nav class="sidebar-nav" id="rs-nav" aria-label="Navigation de l’espace connecté">
            <?php require __DIR__ . '/sidebar-nav.php'; ?>
        </nav>
        <div class="rs-sidebar-footer">
            <div class="rs-sidebar-user">
                <span class="rs-avatar" aria-hidden="true"><?= e($initial) ?></span>
                <div class="rs-sidebar-user-meta">
                    <strong><?= e((string) $user['full_name']) ?></strong>
                    <span><?= e((string) $user['role_label']) ?></span>
                </div>
            </div>
            <form method="post" action="<?= e($basePrefix . 'index.php?action=logout') ?>" style="margin:0;">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <button type="submit" class="rs-sidebar-logout">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h7a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-7"/></svg>
                    <span>Se déconnecter</span>
                </button>
            </form>
            <a class="rs-sidebar-home-link" href="<?= e($basePrefix . 'index.php?action=home') ?>">← Retour à l’accueil</a>
        </div>
    </aside>
    <div class="rs-shell-main">
    <script>
        document.body.classList.add('rs-shell-active', 'admin-body');
        document.body.classList.remove('has-rs-bar');
    </script>
    <?php
    $GLOBALS['rsShellMeta'] = [
        'base' => $basePrefix,
        'csrf' => $csrf,
        'role' => $rsRole,
    ];
    ?>
    <?php if (is_file(dirname(__DIR__, 2) . '/Views/assets/js/rs-form-validate.js')): ?>
        <script src="<?= e($basePrefix . 'Views/assets/js/rs-form-validate.js') ?>" defer></script>
    <?php endif; ?>
    <?php
    return true;
}

function rsRenderSidebarFooter(bool $opened): void
{
    if ($opened) {
        echo '</div>';
        $meta = $GLOBALS['rsShellMeta'] ?? null;
        $chatbotJs = dirname(__DIR__, 2) . '/Modules/Appointments/repitsante/assets/js/chatbot.js';
        if (is_array($meta) && is_file($chatbotJs)) {
            $base = (string) ($meta['base'] ?? '');
            $csrf = (string) ($meta['csrf'] ?? csrfToken());
            $role = (string) ($meta['role'] ?? 'user');
            ?>
            <button type="button" id="chat-btn" aria-label="Ouvrir l’assistant Répit Santé" title="Assistant Répit Santé">💬</button>
            <div id="chat-box" data-csrf="<?= e($csrf) ?>" data-url="<?= e($base . 'index.php?action=chatbot') ?>" data-api-base="<?= e($base) ?>" data-role="<?= e($role) ?>" role="dialog" aria-label="Assistant Répit Santé">
                <div class="chat-head">
                    <div class="chat-head-title">
                        <span class="chat-head-avatar" aria-hidden="true">🤖</span>
                        <div>
                            Assistant Répit Santé
                            <span class="chat-head-sub">Aide instantanée · RDV, dons, articles</span>
                        </div>
                    </div>
                    <div class="chat-head-actions">
                        <button type="button" id="chat-clear" title="Nouvelle conversation" aria-label="Nouvelle conversation">🗑</button>
                        <button type="button" id="chat-close" title="Fermer" aria-label="Fermer">✕</button>
                    </div>
                </div>
                <div class="chat-log" id="chat-log"></div>
                <div class="chat-sug" id="chat-sug">
                    <button type="button">Créneaux libres</button>
                    <button type="button">Médecins</button>
                    <button type="button">Dons de sang</button>
                    <button type="button">Articles</button>
                </div>
                <form class="chat-form" id="chat-form" autocomplete="off">
                    <input type="text" id="chat-input" maxlength="200" placeholder="Posez votre question…">
                    <button type="submit">Envoyer</button>
                </form>
            </div>
            <script src="<?= e($base . 'Modules/Appointments/repitsante/assets/js/chatbot.js?v=' . filemtime($chatbotJs)) ?>" defer></script>
            <?php
        }
    }
}
