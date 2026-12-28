<?php
/**
 * config/helpers.php
 * Petites fonctions utilisées par les contrôleurs et les vues.
 */

/** Protège l'affichage contre le XSS. */
function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function isPost(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function redirect(string $action, array $params = []): never
{
    header('Location: index.php?' . http_build_query(['action' => $action] + $params));
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(AuthController::csrfToken()) . '">';
}

function showErrors(array $errors): void
{
    if ($errors) {
        echo '<div class="alert alert-error">';
        foreach ($errors as $err) {
            echo '<div>' . e($err) . '</div>';
        }
        echo '</div>';
    }
}

function dateFr(string $d): string
{
    return date('d/m/Y', strtotime($d));
}

/** Affiche une vue (Views/<$view>.php) dans un habillage (Views/Layouts/<$layout>.php). */
function render(string $view, array $vars = [], string $layout = 'front'): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/../Views/' . $view . '.php';
    $content = ob_get_clean();
    require __DIR__ . '/../Views/Layouts/' . $layout . '.php';
}
