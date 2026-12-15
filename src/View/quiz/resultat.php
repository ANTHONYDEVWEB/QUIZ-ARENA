<?php
/**
 * Vue : résultat d'une partie
 *
 * @var array{id: int, id_utilisateur: int, id_quiz: int, score: int, nb_questions: int, duree_secondes: int, date_partie: string} $partie
 * @var array{id: int, titre: string, description: string|null, categorie: string, difficulte: int}|null $quiz
 * @var array<int, array{libelle: string, correcte: bool, donnee: string|null, bonne: string, explication: string|null}> $details
 */

use App\Core\View;

$score    = (int) $partie['score'];
$total    = max(1, (int) $partie['nb_questions']);
$pourcent = (int) round(($score / $total) * 100);

if ($pourcent >= 80) {
    $mention  = 'Excellent';
    $couleur  = '#34D399';
} elseif ($pourcent >= 50) {
    $mention  = 'Bien joué';
    $couleur  = '#FBBF24';
} else {
    $mention  = 'À retravailler';
    $couleur  = '#FF5C7A';
}

?>
<section class="section">
    <div class="container result-container">

        <p class="section-kicker">Résultat</p>
        <h1><?= View::e($quiz['titre'] ?? 'Quiz terminé') ?></h1>
        <p class="muted">
            <?= View::e(date('d/m/Y à H:i', strtotime($partie['date_partie']))) ?>
            · durée <?= (int) floor($partie['duree_secondes'] / 60) ?> min <?= (int) $partie['duree_secondes'] % 60 ?> s
        </p>

        <div class="result-head">
            <div class="result-score">
                <span class="score-value"><?= $score ?></span>
                <span class="score-total">/ <?= (int) $partie['nb_questions'] ?></span>
            </div>
            <div class="result-meta">
                <span class="badge" style="--badge: <?= View::e($couleur) ?>"><?= View::e($mention) ?></span>
                <span class="result-pourcent"><?= $pourcent ?> % de réussite</span>
            </div>
        </div>

        <!-- ============ GRAPHIQUE EN BARRES (CSS pur) ============ -->
        <figure class="chart">
            <div class="chart-bars" role="img"
                 aria-label="Graphique : <?= $score ?> bonnes réponses sur <?= (int) $partie['nb_questions'] ?>">
                <?php foreach ($details as $index => $detail): ?>
                    <div class="chart-col">
                        <span class="chart-bar <?= $detail['correcte'] ? 'is-correct' : 'is-wrong' ?>"
                              style="height: <?= $detail['correcte'] ? 100 : 35 ?>%"></span>
                        <span class="chart-label"><?= $index + 1 ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <figcaption class="chart-caption">
                <span class="legend"><span class="legend-dot is-correct"></span> Bonne réponse</span>
                <span class="legend"><span class="legend-dot is-wrong"></span> Mauvaise réponse</span>
            </figcaption>
        </figure>

        <!-- ============ TABLEAU RÉCAPITULATIF ============ -->
        <div class="table-wrap">
            <table class="recap">
                <caption class="sr-only">Détail des réponses question par question</caption>
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Question</th>
                        <th scope="col">Ta réponse</th>
                        <th scope="col">Bonne réponse</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($details as $index => $detail): ?>
                        <tr class="<?= $detail['correcte'] ? 'is-correct' : 'is-wrong' ?>">
                            <td><?= $index + 1 ?></td>
                            <td><?= View::e($detail['libelle']) ?></td>
                            <td>
                                <?php if ($detail['donnee'] === null): ?>
                                    <em>Pas de réponse</em>
                                <?php else: ?>
                                    <?= View::e($detail['donnee']) ?>
                                <?php endif; ?>
                            </td>
                            <td><?= View::e($detail['bonne']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="dashboard-actions">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/quiz/<?= (int) $partie['id_quiz'] ?>">
                Rejouer ce quiz
            </a>
            <a class="btn btn-secondary" href="<?= BASE_URL ?>/classement/quiz/<?= (int) $partie['id_quiz'] ?>">
                Classement de ce quiz
            </a>
            <a class="btn btn-secondary" href="<?= BASE_URL ?>/categories">Autres quiz</a>
            <a class="btn btn-ghost" href="<?= BASE_URL ?>/tableau-de-bord">Mon tableau de bord</a>
        </div>
    </div>
</section>
