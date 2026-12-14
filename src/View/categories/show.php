<?php
/**
 * Vue : les quiz d'une catégorie
 *
 * @var array{nom: string, slug: string, couleur: string, icone: string, quiz: int} $categorie
 * @var array<int, array{id: int, titre: string, description: string|null, difficulte: int, difficulte_libelle: string, difficulte_couleur: string, nb_questions: int}> $quiz
 */

use App\Core\View;

?>
<section class="section">
    <div class="container">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <a href="<?= BASE_URL ?>/">Accueil</a>
            <span aria-hidden="true">/</span>
            <a href="<?= BASE_URL ?>/categories">Catégories</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= View::e($categorie['nom']) ?></span>
        </nav>

        <div class="section-head" style="--cat: <?= View::e($categorie['couleur']) ?>">
            <p class="section-kicker category-kicker">
                <span class="category-dot" aria-hidden="true"></span>
                <?= View::e($categorie['nom']) ?>
            </p>
            <h1>Choisis ton quiz</h1>
            <p class="muted">
                <?= count($quiz) ?> quiz disponibles dans cette catégorie.
            </p>
        </div>

        <?php if ($quiz === []): ?>
            <p class="alert alert-info">
                Aucun quiz dans cette catégorie pour le moment.
            </p>
        <?php else: ?>
            <ul class="quiz-grid">
                <?php foreach ($quiz as $index => $unQuiz): ?>
                    <li>
                        <a class="quiz-card"
                           href="<?= BASE_URL ?>/quiz/<?= (int) $unQuiz['id'] ?>"
                           style="--i: <?= (int) $index ?>">
                            <span class="quiz-main">
                                <span class="quiz-title"><?= View::e($unQuiz['titre']) ?></span>
                                <?php if ($unQuiz['description'] !== null && $unQuiz['description'] !== ''): ?>
                                    <span class="quiz-desc"><?= View::e($unQuiz['description']) ?></span>
                                <?php endif; ?>
                            </span>

                            <span class="quiz-side">
                                <span class="badge"
                                      style="--badge: <?= View::e($unQuiz['difficulte_couleur']) ?>">
                                    <?= View::e($unQuiz['difficulte_libelle']) ?>
                                </span>
                                <span class="quiz-meta">
                                    <?= (int) $unQuiz['nb_questions'] ?> questions
                                </span>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
