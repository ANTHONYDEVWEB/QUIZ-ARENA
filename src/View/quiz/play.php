<?php
/**
 * Vue : écran de jeu
 *
 * @var array{id: int, titre: string, description: string|null, categorie: string, difficulte: int} $quiz
 * @var array{id: int, libelle: string, explication: string|null} $question
 * @var array<int, array{id: int, libelle: string}> $propositions
 * @var array{id_proposition: int|null, correcte: bool, id_bonne: int, libelle_bonne: string, temps_ecoule: bool}|null $reponse
 * @var int $numero
 * @var int $total
 * @var bool $derniere
 * @var int $tempsParQuestion
 * @var int $secondesRestantes
 */

use App\Core\Csrf;
use App\Core\View;

$progression = (int) round((($numero - 1) / max(1, $total)) * 100);

?>
<section class="section quiz-section">
    <div class="container quiz-container">

        <div class="quiz-top">
            <span class="quiz-step">Question <?= (int) $numero ?> sur <?= (int) $total ?></span>

            <?php if ($reponse === null): ?>
                <span class="chrono" data-chrono="<?= (int) $secondesRestantes ?>">
                    <span class="chrono-num"><?= (int) $secondesRestantes ?></span><span class="chrono-unit">s</span>
                </span>
            <?php endif; ?>
        </div>

        <div class="progress" role="progressbar"
             aria-valuemin="0" aria-valuemax="<?= (int) $total ?>"
             aria-valuenow="<?= (int) $numero - 1 ?>"
             aria-label="Progression du quiz">
            <span class="progress-fill" style="width: <?= $progression ?>%"></span>
        </div>

        <h1 class="quiz-question"><?= View::e($question['libelle']) ?></h1>

        <?php if ($reponse === null): ?>

            <!-- ============ QUESTION PAS ENCORE TRAITÉE ============ -->
            <form method="post"
                  action="<?= BASE_URL ?>/quiz/<?= (int) $quiz['id'] ?>/repondre"
                  id="form-reponse"
                  class="options">

                <?= Csrf::champ() ?>

                <?php foreach ($propositions as $index => $proposition): ?>
                    <label class="option">
                        <input type="radio" name="proposition_id"
                               value="<?= (int) $proposition['id'] ?>" required>
                        <span class="option-letter"><?= chr(65 + (int) $index) ?></span>
                        <span class="option-label"><?= View::e($proposition['libelle']) ?></span>
                    </label>
                <?php endforeach; ?>

                <!-- Sans JavaScript, ce bouton reste indispensable -->
                <noscript>
                    <button type="submit" class="btn btn-primary btn-lg">Valider ma réponse</button>
                </noscript>
            </form>

            <script src="<?= BASE_URL ?>/assets/js/quiz.js" defer></script>

        <?php else: ?>

            <!-- ============ QUESTION DÉJÀ TRAITÉE : VERROUILLÉE ====== -->
            <ul class="options options--locked">
                <?php foreach ($propositions as $index => $proposition):
                    $idProposition = (int) $proposition['id'];
                    $classe        = 'option';
                    $marque        = '';

                    if ($idProposition === (int) $reponse['id_bonne']) {
                        $classe  .= ' is-correct';
                        $marque   = '✓';
                    } elseif ($reponse['id_proposition'] !== null && $idProposition === (int) $reponse['id_proposition']) {
                        $classe  .= ' is-wrong';
                        $marque   = '✗';
                    }
                    ?>
                    <li class="<?= $classe ?>">
                        <span class="option-letter"><?= chr(65 + (int) $index) ?></span>
                        <span class="option-label"><?= View::e($proposition['libelle']) ?></span>
                        <span class="option-mark" aria-hidden="true"><?= $marque ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <?php if (!empty($reponse['temps_ecoule'])): ?>
                <p class="feedback feedback--wrong" role="status">
                    ⏱ Temps écoulé. La bonne réponse était :
                    <strong><?= View::e($reponse['libelle_bonne']) ?></strong>
                </p>
            <?php elseif ($reponse['correcte']): ?>
                <p class="feedback feedback--correct" role="status">✓ Bonne réponse !</p>
            <?php else: ?>
                <p class="feedback feedback--wrong" role="status">
                    ✗ Mauvaise réponse. La bonne réponse était :
                    <strong><?= View::e($reponse['libelle_bonne']) ?></strong>
                </p>
            <?php endif; ?>

            <?php if (!empty($question['explication'])): ?>
                <p class="explication">
                    <strong>Pourquoi ?</strong> <?= View::e($question['explication']) ?>
                </p>
            <?php endif; ?>

            <form method="post" action="<?= BASE_URL ?>/quiz/<?= (int) $quiz['id'] ?>/suivant">
                <?= Csrf::champ() ?>

                <button type="submit" class="btn btn-primary btn-lg">
                    <?= $derniere ? 'Voir mes résultats' : 'Question suivante' ?>
                </button>
            </form>

        <?php endif; ?>

        <p class="quiz-quit">
            <a href="<?= BASE_URL ?>/categories">Quitter le quiz</a>
        </p>
    </div>
</section>
