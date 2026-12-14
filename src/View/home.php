<?php
/**
 * Vue : page d'accueil
 *
 * @var array<int, array{nom: string, slug: string, couleur: string, icone: string, quiz: int}> $categories
 * @var array{categories: int, quiz: int, questions: int} $statistiques
 * @var string|null $erreur
 */

use App\Core\View;

?>
<?php if ($erreur !== null): ?>
    <div class="container" style="padding-top: var(--space-4)">
        <p class="alert alert-danger" role="alert">
            <?= View::e($erreur) ?> Vérifie que WAMP (MySQL) est démarré.
        </p>
    </div>
<?php endif; ?>

<!-- =====================================================================
     HÉROS
     ===================================================================== -->
<section class="hero">
    <div class="hero-glow hero-glow--violet" aria-hidden="true"></div>
    <div class="hero-glow hero-glow--turquoise" aria-hidden="true"></div>

    <div class="container hero-inner">
        <p class="eyebrow anim" style="--d: 0ms">
            <span class="eyebrow-dot" aria-hidden="true"></span>
            <?= (int) $statistiques['categories'] ?> catégories ·
            <?= (int) $statistiques['quiz'] ?> quiz ·
            <?= (int) $statistiques['questions'] ?> questions
        </p>

        <h1 class="hero-title anim" style="--d: 80ms">
            Testez vos connaissances.<br>
            <span class="text-gradient">Grimpez au classement.</span>
        </h1>

        <p class="hero-sub anim" style="--d: 160ms">
            Des quiz chronométrés, une correction expliquée après chaque partie
            et un classement mis à jour en temps réel.
        </p>

        <div class="hero-actions anim" style="--d: 240ms">
            <a class="btn btn-primary btn-lg" href="<?= BASE_URL ?>/categories">
                Commencer un quiz
            </a>
            <a class="btn btn-secondary btn-lg" href="<?= BASE_URL ?>/classement">
                Voir le classement
            </a>
        </div>

        <dl class="hero-stats anim" style="--d: 320ms">
            <div class="stat">
                <dt>Catégories</dt>
                <dd><?= (int) $statistiques['categories'] ?></dd>
            </div>
            <div class="stat">
                <dt>Quiz</dt>
                <dd><?= (int) $statistiques['quiz'] ?></dd>
            </div>
            <div class="stat">
                <dt>Questions</dt>
                <dd><?= (int) $statistiques['questions'] ?></dd>
            </div>
        </dl>
    </div>
</section>

<!-- =====================================================================
     CATÉGORIES
     ===================================================================== -->
<section class="section" aria-labelledby="titre-categories">
    <div class="container">
        <div class="section-head">
            <p class="section-kicker">Explorer</p>
            <h2 id="titre-categories">Choisissez votre catégorie</h2>
            <p class="muted">Cinq quiz par catégorie, dix questions par quiz.</p>
        </div>

        <ul class="category-grid">
            <?php foreach ($categories as $index => $categorie): ?>
                <li>
                    <!--
                        --cat : la couleur d'accent de la catégorie (donnée en base).
                        --i   : l'index, utilisé pour décaler l'animation d'entrée
                                de chaque carte (effet cascade).
                        Un style inline est ici légitime : ce sont des DONNÉES,
                        pas des règles de mise en forme.
                    -->
                    <a class="category-card"
                       href="<?= BASE_URL ?>/categories/<?= View::e($categorie['slug']) ?>"
                       style="--cat: <?= View::e($categorie['couleur']) ?>; --i: <?= (int) $index ?>">
                        <span class="category-glow" aria-hidden="true"></span>
                        <span class="category-head">
                            <span class="category-dot" aria-hidden="true"></span>
                            <span class="category-name"><?= View::e($categorie['nom']) ?></span>
                        </span>
                        <span class="category-meta">
                            <?php if ((int) $categorie['quiz'] > 0): ?>
                                <?= (int) $categorie['quiz'] ?> quiz · 10 questions
                            <?php else: ?>
                                Bientôt disponible
                            <?php endif; ?>
                        </span>
                        <span class="category-arrow" aria-hidden="true">Jouer →</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<!-- =====================================================================
     COMMENT ÇA MARCHE
     ===================================================================== -->
<section class="section section--alt" aria-labelledby="titre-etapes">
    <div class="container">
        <div class="section-head">
            <p class="section-kicker">Le principe</p>
            <h2 id="titre-etapes">Trois étapes, dix minutes</h2>
        </div>

        <ol class="steps">
            <li class="step">
                <span class="step-number" aria-hidden="true">01</span>
                <h3>Choisissez un quiz</h3>
                <p>Une catégorie, un quiz, dix questions tirées au hasard à chaque partie.</p>
            </li>
            <li class="step">
                <span class="step-number" aria-hidden="true">02</span>
                <h3>Répondez avant le chrono</h3>
                <p>Quatre propositions, une seule bonne réponse. Le temps est compté.</p>
            </li>
            <li class="step">
                <span class="step-number" aria-hidden="true">03</span>
                <h3>Comparez-vous</h3>
                <p>Score, correction expliquée, et votre place dans le classement général.</p>
            </li>
        </ol>
    </div>
</section>

<!-- =====================================================================
     APPEL À L'ACTION FINAL
     ===================================================================== -->
<section class="section">
    <div class="container">
        <div class="cta-band">
            <div>
                <h2>Prêt à tester votre niveau ?</h2>
                <p class="muted">Créez votre compte en 30 secondes, gratuitement.</p>
            </div>
            <a class="btn btn-primary btn-lg" href="<?= BASE_URL ?>/inscription">Créer un compte</a>
        </div>
    </div>
</section>
