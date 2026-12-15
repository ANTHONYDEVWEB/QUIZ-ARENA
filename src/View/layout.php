<?php
/**
 * Gabarit commun à toutes les pages : en-tête, contenu, pied de page.
 *
 * Variables reçues de App\Core\View::render() :
 *   $content : le HTML de la vue (déjà capturé)
 *   $title   : le titre de l'onglet
 *
 * @var string $content
 * @var string $title
 */

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Session;
use App\Core\View;

$flashes = Session::prendreFlashes();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Quiz Arena — testez vos connaissances : 10 catégories, 500 questions, classement en temps réel.">
    <meta name="theme-color" content="#07080F">
    <title><?= View::e($title) ?> — Quiz Arena</title>

    <!-- Polices : preconnect AVANT le chargement (gain de ~100 ms).
         Si le réseau est absent, la pile system-ui prend le relais. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">

    <!-- Le design system TOUJOURS en premier : il définit les variables. -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/design-system.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/quiz.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/classement.css">
    <!-- responsive.css EN DERNIER : il corrige les derniers détails d'écran -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/responsive.css">
</head>
<body>
    <!-- Lien d'évitement : premier élément focusable au clavier (WCAG 2.4.1) -->
    <a class="skip-link" href="#contenu">Aller au contenu principal</a>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="<?= BASE_URL ?>/">
                <span class="brand-mark" aria-hidden="true">Q</span>
                <span class="brand-text">Quiz<span class="brand-accent">Arena</span></span>
            </a>

            <?php
            // Lien actif calculé à partir de l'URL courante : plus de
            // "is-active" codé en dur qui resterait sur Accueil partout.
            $chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';

            if (BASE_URL !== '' && str_starts_with($chemin, BASE_URL)) {
                $chemin = substr($chemin, strlen(BASE_URL));
            }

            $chemin = '/' . trim($chemin, '/');

            $actif = static function (string $prefixe) use ($chemin): string {
                if ($prefixe === '/') {
                    return $chemin === '/' ? 'is-active' : '';
                }

                return str_starts_with($chemin, $prefixe) ? 'is-active' : '';
            };
            ?>
            <nav class="main-nav" aria-label="Navigation principale">
                <a href="<?= BASE_URL ?>/" class="<?= $actif('/') ?>">Accueil</a>
                <a href="<?= BASE_URL ?>/categories" class="<?= $actif('/categories') ?>">Catégories</a>
                <a href="<?= BASE_URL ?>/classement" class="<?= $actif('/classement') ?>">Classement</a>
            </nav>

            <div class="header-actions">
                <?php if (Auth::estConnecte()): ?>
                    <?php
                    // Le rôle est relu en base : si on retire les droits à
                    // quelqu'un, le lien disparaît immédiatement.
                    $monId    = Auth::utilisateurId();
                    $estAdmin = $monId !== null && \App\Model\Administration::estAdmin($monId);
                    ?>
                    <?php if ($estAdmin): ?>
                        <a class="btn btn-ghost" href="<?= BASE_URL ?>/admin">Admin</a>
                    <?php endif; ?>
                    <a class="btn btn-ghost" href="<?= BASE_URL ?>/tableau-de-bord">
                        <?= View::e((string) Auth::pseudo()) ?>
                    </a>
                    <form class="logout-form" method="post" action="<?= BASE_URL ?>/deconnexion">
                        <?= Csrf::champ() ?>
                        <button type="submit" class="btn btn-secondary">Déconnexion</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-ghost" href="<?= BASE_URL ?>/connexion">Connexion</a>
                    <a class="btn btn-primary" href="<?= BASE_URL ?>/inscription">Créer un compte</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main id="contenu">
        <?php if ($flashes !== []): ?>
            <div class="container flash-zone">
                <?php foreach ($flashes as $flash): ?>
                    <p class="alert alert-<?= View::e($flash['type']) ?>" role="status">
                        <?= View::e($flash['message']) ?>
                    </p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container footer-inner">
            <p>© <?= date('Y') ?> Quiz Arena — Anthony PORTE</p>
            <p class="footer-note">Projet PHP / MySQL — architecture MVC sans framework</p>
        </div>
    </footer>
</body>
</html>
