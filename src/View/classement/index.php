<?php
/**
 * Vue : classement général + podium
 *
 * @var array<int, array{id: int, pseudo: string, total: int, quiz_joues: int, meilleur: int, rang: int}> $podium
 * @var array<int, array{id: int, pseudo: string, total: int, quiz_joues: int, meilleur: int, rang: int}> $reste
 * @var int $totalJoueurs
 * @var array{id: int, pseudo: string, total: int, quiz_joues: int, meilleur: int, rang: int}|null $maPosition
 * @var array<int, array{id: int, titre: string, categorie: string, joueurs: int, meilleur: int}> $quizJoues
 */

use App\Core\View;

?>
<section class="section">
    <div class="container">

        <div class="section-head">
            <p class="section-kicker">Classement</p>
            <h1>Les meilleurs joueurs</h1>
            <p class="muted">
                Somme du meilleur score de chaque joueur sur chaque quiz.
                <?= (int) $totalJoueurs ?> joueur<?= $totalJoueurs > 1 ? 's' : '' ?> classé<?= $totalJoueurs > 1 ? 's' : '' ?>.
            </p>
        </div>

        <?php if ($podium === []): ?>
            <p class="alert alert-info">
                Aucune partie jouée pour l'instant. Sois le premier à ouvrir le classement !
            </p>
        <?php else: ?>

            <!-- ============ PODIUM ============ -->
            <ol class="podium">
                <?php foreach ($podium as $joueur): ?>
                    <li class="podium-place podium-<?= (int) $joueur['rang'] ?>">
                        <span class="podium-rank" aria-hidden="true"><?= (int) $joueur['rang'] ?></span>
                        <span class="podium-name"><?= View::e($joueur['pseudo']) ?></span>
                        <span class="podium-score"><?= (int) $joueur['total'] ?> pts</span>
                        <span class="podium-detail"><?= (int) $joueur['quiz_joues'] ?> quiz</span>
                    </li>
                <?php endforeach; ?>
            </ol>

            <!-- ============ MA POSITION ============ -->
            <?php if ($maPosition !== null): ?>
                <p class="my-rank">
                    Ta position : <strong>#<?= (int) $maPosition['rang'] ?></strong>
                    — <?= (int) $maPosition['total'] ?> points
                    sur <?= (int) $maPosition['quiz_joues'] ?> quiz.
                </p>
            <?php endif; ?>

            <!-- ============ TABLEAU COMPLET ============ -->
            <div class="table-wrap">
                <table class="recap rank-table">
                    <caption class="sr-only">Classement général des joueurs</caption>
                    <thead>
                        <tr>
                            <th scope="col">Rang</th>
                            <th scope="col">Joueur</th>
                            <th scope="col">Quiz joués</th>
                            <th scope="col">Meilleur score</th>
                            <th scope="col">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_merge($podium, $reste) as $joueur): ?>
                            <tr class="<?= ($maPosition !== null && $maPosition['id'] === $joueur['id']) ? 'is-me' : '' ?>">
                                <td class="rank-cell"><?= (int) $joueur['rang'] ?></td>
                                <td><?= View::e($joueur['pseudo']) ?></td>
                                <td><?= (int) $joueur['quiz_joues'] ?></td>
                                <td><?= (int) $joueur['meilleur'] ?>/10</td>
                                <td><strong><?= (int) $joueur['total'] ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endif; ?>

        <!-- ============ SCORES PAR QUIZ ============ -->
        <div class="section-head section-head--mt">
            <h2>Les scores par quiz</h2>
            <p class="muted">Clique sur un quiz pour voir le détail des participants.</p>
        </div>

        <?php if ($quizJoues === []): ?>
            <p class="alert alert-info">Aucun quiz n'a encore été joué.</p>
        <?php else: ?>
            <ul class="quiz-grid">
                <?php foreach ($quizJoues as $index => $unQuiz): ?>
                    <li>
                        <a class="quiz-card"
                           href="<?= BASE_URL ?>/classement/quiz/<?= (int) $unQuiz['id'] ?>"
                           style="--i: <?= (int) $index ?>">
                            <span class="quiz-main">
                                <span class="quiz-title"><?= View::e($unQuiz['titre']) ?></span>
                                <span class="quiz-desc"><?= View::e($unQuiz['categorie']) ?></span>
                            </span>
                            <span class="quiz-side">
                                <span class="badge" style="--badge: var(--violet-light)">
                                    <?= (int) $unQuiz['joueurs'] ?> joueur<?= $unQuiz['joueurs'] > 1 ? 's' : '' ?>
                                </span>
                                <span class="quiz-meta">record <?= (int) $unQuiz['meilleur'] ?>/10</span>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
