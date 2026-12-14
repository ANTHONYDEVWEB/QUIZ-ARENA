<?php
/**
 * Vue : liste des catégories
 *
 * @var array<int, array{nom: string, slug: string, couleur: string, icone: string, quiz: int}> $categories
 * @var int $nombreQuiz
 */

use App\Core\View;

?>
<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <a href="<?= BASE_URL ?>/">Accueil</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Catégories</span>
        </nav>

        <div class="section-head">
            <p class="section-kicker">Explorer</p>
            <h1>Les <?= count($categories) ?> catégories</h1>
            <p class="muted">
                <?= (int) $nombreQuiz ?> quiz au total, dix questions par quiz.
            </p>
        </div>

        <ul class="category-grid">
            <?php foreach ($categories as $index => $categorie): ?>
                <li>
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
                        <span class="category-arrow" aria-hidden="true">Voir les quiz →</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
