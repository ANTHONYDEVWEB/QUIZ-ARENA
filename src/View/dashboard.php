<?php
/**
 * Vue : tableau de bord du joueur (page privée)
 *
 * @var array{id: int, pseudo: string, date_creation: string, derniere_connexion: string|null} $utilisateur
 * @var array{parties: int, bonnes_reponses: int, questions_jouees: int, meilleur_score: int, derniere_partie: string|null} $statistiques
 */

use App\Core\View;

$dateCreation = date('d/m/Y', strtotime((string) $utilisateur['date_creation']));

?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <p class="section-kicker">Mon espace</p>
            <h1>Bonjour <?= View::e($utilisateur['pseudo']) ?></h1>
            <p class="muted">Compte créé le <?= View::e($dateCreation) ?>.</p>
        </div>

        <dl class="stats-grid">
            <div class="stat-card">
                <dt>Parties jouées</dt>
                <dd><?= (int) $statistiques['parties'] ?></dd>
            </div>
            <div class="stat-card">
                <dt>Bonnes réponses</dt>
                <dd><?= (int) $statistiques['bonnes_reponses'] ?></dd>
            </div>
            <div class="stat-card">
                <dt>Meilleur score</dt>
                <dd><?= (int) $statistiques['meilleur_score'] ?><span class="stat-unit">/10</span></dd>
            </div>
            <div class="stat-card">
                <dt>Questions vues</dt>
                <dd><?= (int) $statistiques['questions_jouees'] ?></dd>
            </div>
        </dl>

        <div class="dashboard-actions">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/categories">Jouer un quiz</a>
            <a class="btn btn-secondary" href="<?= BASE_URL ?>/classement">Voir le classement</a>
        </div>

        <p class="alert alert-info">
            Le moteur de quiz arrive à la prochaine étape : tes statistiques se
            rempliront dès ta première partie.
        </p>
    </div>
</section>
