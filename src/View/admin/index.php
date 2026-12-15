<?php
/**
 * Vue : espace administrateur
 *
 * @var array<int, array{id: int, pseudo: string, role: string, date_creation: string, derniere_connexion: string|null, parties: int, meilleur: int}> $utilisateurs
 * @var int|null $monId
 */

use App\Core\Csrf;
use App\Core\View;

?>
<section class="section">
    <div class="container">

        <div class="section-head">
            <p class="section-kicker">Administration</p>
            <h1>Gestion des comptes</h1>
            <p class="muted">
                <?= count($utilisateurs) ?> compte<?= count($utilisateurs) > 1 ? 's' : '' ?>.
                Les actions sont immédiates et irréversibles pour la suppression.
            </p>
        </div>

        <div class="table-wrap">
            <table class="recap admin-table">
                <caption class="sr-only">Liste des comptes de la plateforme</caption>
                <thead>
                    <tr>
                        <th scope="col">Pseudo</th>
                        <th scope="col">Rôle</th>
                        <th scope="col">Parties</th>
                        <th scope="col">Meilleur</th>
                        <th scope="col">Inscription</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($utilisateurs as $utilisateur): ?>
                        <?php $estMoi = $utilisateur['id'] === $monId; ?>
                        <tr>
                            <td>
                                <?= View::e($utilisateur['pseudo']) ?>
                                <?php if ($estMoi): ?>
                                    <span class="badge" style="--badge: var(--turquoise)">moi</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge"
                                      style="--badge: <?= $utilisateur['role'] === 'admin' ? 'var(--warning)' : 'var(--muted)' ?>">
                                    <?= View::e($utilisateur['role']) ?>
                                </span>
                            </td>
                            <td><?= (int) $utilisateur['parties'] ?></td>
                            <td><?= (int) $utilisateur['meilleur'] ?>/10</td>
                            <td><?= View::e(date('d/m/Y', strtotime($utilisateur['date_creation']))) ?></td>
                            <td class="admin-actions">

                                <?php if (!$estMoi): ?>
                                    <!-- Changer le rôle -->
                                    <form method="post"
                                          action="<?= BASE_URL ?>/admin/utilisateur/<?= (int) $utilisateur['id'] ?>/role">
                                        <?= Csrf::champ() ?>
                                        <button type="submit" class="btn btn-secondary btn-sm">
                                            <?= $utilisateur['role'] === 'admin' ? 'Passer joueur' : 'Passer admin' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <!-- Réinitialiser le mot de passe (replié par défaut) -->
                                <details class="admin-details">
                                    <summary>Réinitialiser</summary>
                                    <form method="post"
                                          action="<?= BASE_URL ?>/admin/utilisateur/<?= (int) $utilisateur['id'] ?>/mot-de-passe"
                                          class="admin-inline-form">
                                        <?= Csrf::champ() ?>
                                        <label class="sr-only" for="mdp-<?= (int) $utilisateur['id'] ?>">
                                            Nouveau mot de passe pour <?= View::e($utilisateur['pseudo']) ?>
                                        </label>
                                        <input type="text"
                                               id="mdp-<?= (int) $utilisateur['id'] ?>"
                                               name="mot_de_passe"
                                               placeholder="Nouveau mot de passe"
                                               minlength="8"
                                               required>
                                        <button type="submit" class="btn btn-primary btn-sm">Valider</button>
                                    </form>
                                </details>

                                <?php if (!$estMoi): ?>
                                    <!-- Supprimer (confirmation native du navigateur) -->
                                    <form method="post"
                                          action="<?= BASE_URL ?>/admin/utilisateur/<?= (int) $utilisateur['id'] ?>/supprimer"
                                          onsubmit="return confirm('Supprimer definitivement le compte « <?= View::e($utilisateur['pseudo']) ?> » et toutes ses parties ?');">
                                        <?= Csrf::champ() ?>
                                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="alert alert-info">
            <strong>Rappel :</strong> un compte supprimé emporte ses parties et ses réponses
            (suppression en cascade). Un mot de passe réinitialisé doit être communiqué
            à l'apprenant par un autre canal (oral, ENT, courrier…).
        </p>
    </div>
</section>
