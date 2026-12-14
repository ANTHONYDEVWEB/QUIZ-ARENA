<?php
/**
 * Vue : formulaire d'inscription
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
            <h1>Créer un compte</h1>
            <p class="auth-sub">Un pseudo, un mot de passe, et c'est parti.</p>

            <?php if (isset($erreurs['general'])): ?>
                <p class="alert alert-danger" role="alert">
                    <?= View::e($erreurs['general']) ?>
                </p>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/inscription" novalidate>
                <?= Csrf::champ() ?>

                <div class="field">
                    <label for="pseudo">Pseudo</label>
                    <input
                        type="text"
                        id="pseudo"
                        name="pseudo"
                        value="<?= View::e($ancien['pseudo'] ?? '') ?>"
                        autocomplete="username"
                        maxlength="20"
                        required
                        aria-describedby="hint-pseudo<?= isset($erreurs['pseudo']) ? ' err-pseudo' : '' ?>"
                        <?= isset($erreurs['pseudo']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <span class="hint" id="hint-pseudo">3 à 20 caractères : lettres, chiffres, tirets, underscores.</span>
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
                        autocomplete="new-password"
                        required
                        aria-describedby="hint-mdp<?= isset($erreurs['mot_de_passe']) ? ' err-mdp' : '' ?>"
                        <?= isset($erreurs['mot_de_passe']) ? 'aria-invalid="true"' : '' ?>
                    >
                    <span class="hint" id="hint-mdp">8 caractères minimum.</span>
                    <?php if (isset($erreurs['mot_de_passe'])): ?>
                        <span class="error" id="err-mdp"><?= View::e($erreurs['mot_de_passe']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="confirmation">Confirmer le mot de passe</label>
                    <input
                        type="password"
                        id="confirmation"
                        name="confirmation"
                        autocomplete="new-password"
                        required
                        <?= isset($erreurs['confirmation']) ? 'aria-invalid="true" aria-describedby="err-conf"' : '' ?>
                    >
                    <?php if (isset($erreurs['confirmation'])): ?>
                        <span class="error" id="err-conf"><?= View::e($erreurs['confirmation']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary btn-lg">Créer mon compte</button>
            </form>

            <p class="auth-alt">
                Déjà inscrit ?
                <a href="<?= BASE_URL ?>/connexion">Se connecter</a>
            </p>
        </div>
    </div>
</section>
