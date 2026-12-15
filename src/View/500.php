<?php
/**
 * Vue : erreur 500 (erreur serveur)
 *
 * Affichée UNIQUEMENT quand app.debug = false.
 * En développement, le détail de l'erreur s'affiche à la place
 * (avec le fichier et la ligne) pour pouvoir corriger.
 *
 * @var string $title
 */
?>
<section class="section error-page">
    <div class="container">
        <p class="error-code">500</p>
        <h1>Une erreur est survenue</h1>
        <p class="muted">
            Le problème a été enregistré dans les journaux du serveur.
            Merci de réessayer dans un instant.
        </p>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/">Retour à l'accueil</a>
    </div>
</section>
