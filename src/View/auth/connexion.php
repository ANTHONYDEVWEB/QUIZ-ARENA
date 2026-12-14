<?php
/**
 * Vue : formulaire de connexion
 *
 * @var array<string, string> $erreurs
 * @var array<string, string> $ancien
 */

use App\Core\Csrf;
use App\Core\View;

?>
<section class="section">
    <div class="container">
        <div class="auth-card">
            <h1>Connexion</h1>
            <p class="auth-sub">Accède à ton tableau de bord et à ton classement.</p>

            <?php if (isset($erreurs['general'])): ?>
                <p class="alert alert-danger" role="alert">
                    <?= View::e($erreurs['general']) ?>
                </p>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/connexion" novalidate>
                <?= Csrf::champ() ?>

                <div class="field">
                    <label for="pseudo">Pseudo</label>
                    <input
                        type="text"
                        id="pseudo"
                        name="pseudo"
                        value="<?= View::e($ancien['pseudo'] ?? '') ?>"
                        autocomplete="username"
                        required
                        <?= isset($erreurs['pseudo']) ? 'aria-invalid="true" aria-describedby="err-pseudo"' : '' ?>
                    >
                    <?php if (isset($erreurs['pseudo'])): ?>
                        <span class="error" id="err-pseudo"><?= View::e($erreurs['pseudo']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="mot_de_passe">Mot de passe</label>
                    <input
                        type="password"
                        id="mot_de_passe"
                        name="mot_de_passe"
                        autocomplete="current-password"
                        required
                        <?= isset($erreurs['mot_de_passe']) ? 'aria-invalid="true" aria-describedby="err-mdp"' : '' ?>
                    >
                    <?php if (isset($erreurs['mot_de_passe'])): ?>
                        <span class="error" id="err-mdp"><?= View::e($erreurs['mot_de_passe']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary btn-lg">Se connecter</button>
            </form>

            <p class="auth-alt">
                Pas encore de compte ?
                <a href="<?= BASE_URL ?>/inscription">Créer un compte</a>
            </p>
        </div>
    </div>
</section>
