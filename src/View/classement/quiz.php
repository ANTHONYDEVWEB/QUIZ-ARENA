<?php
/**
 * Vue : classement d'un quiz
 *
 * @var array{id: int, titre: string, description: string|null, categorie: string, difficulte: int} $quiz
 * @var array<int, array{pseudo: string, meilleur: int, duree: int, tentatives: int, rang: int}> $classement
 */

use App\Core\View;

$meilleur = $classement !== [] ? $classement[0]['meilleur'] : 0;

?>
<section class="section">
    <div class="container">

        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <a href="<?= BASE_URL ?>/classement">Classement</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= View::e($quiz['titre']) ?></span>
        </nav>

        <div class="section-head">
            <p class="section-kicker"><?= View::e($quiz['categorie']) ?></p>
            <h1><?= View::e($quiz['titre']) ?></h1>
            <p class="muted">
                <?= count($classement) ?> participant<?= count($classement) > 1 ? 's' : '' ?>
                — record : <strong><?= (int) $meilleur ?>/10</strong>
            </p>
        </div>

        <?php if ($classement === []): ?>
            <p class="alert alert-info">
                Personne n'a encore joué ce quiz.
                <a href="<?= BASE_URL ?>/quiz/<?= (int) $quiz['id'] ?>">Sois le premier !</a>
            </p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="recap rank-table">
                    <caption class="sr-only">Meilleurs scores pour ce quiz</caption>
                    <thead>
                        <tr>
                            <th scope="col">Rang</th>
                            <th scope="col">Joueur</th>
                            <th scope="col">Meilleur score</th>
                            <th scope="col">Meilleure durée</th>
                            <th scope="col">Tentatives</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($classement as $ligne): ?>
                            <tr>
                                <td class="rank-cell"><?= (int) $ligne['rang'] ?></td>
                                <td><?= View::e($ligne['pseudo']) ?></td>
                                <td><strong><?= (int) $ligne['meilleur'] ?>/10</strong></td>
                                <td>
                                    <?= (int) floor($ligne['duree'] / 60) ?> min
                                    <?= (int) $ligne['duree'] % 60 ?> s
                                </td>
                                <td><?= (int) $ligne['tentatives'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="dashboard-actions">
                <a class="btn btn-primary" href="<?= BASE_URL ?>/quiz/<?= (int) $quiz['id'] ?>">
                    Jouer ce quiz
                </a>
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/classement">Classement général</a>
            </div>
        <?php endif; ?>
    </div>
</section>
