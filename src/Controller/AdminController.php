<?php

/**
 * =====================================================================
 *  App\Controller\AdminController — espace administrateur
 * ---------------------------------------------------------------------
 *  RÉSERVÉ AUX COMPTES `role = 'admin'`.
 *
 *  Chaque action vérifie TROIS choses, dans cet ordre :
 *    1. l'utilisateur est connecté      (Auth::exigerConnexion)
 *    2. son rôle est bien 'admin'       (Administration::estAdmin, relu en base)
 *    3. le jeton CSRF est valide        (sur chaque POST)
 *
 *  Le rôle est relu en BASE à chaque requête : si on retire les droits
 *  à quelqu'un, l'effet est immédiat, même s'il est déjà connecté.
 * =====================================================================
 */

declare(strict_types=1);

namespace App\Controller;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Http;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Model\Administration;

final class AdminController
{
    public function index(): void
    {
        $this->exigerAdmin();

        View::render('admin/index', [
            'title'        => 'Administration',
            'utilisateurs' => Administration::tousLesUtilisateurs(),
            'monId'        => Auth::utilisateurId(),
        ]);
    }

    /** Supprime un compte (et ses parties, par cascade). */
    public function supprimer(string $id): void
    {
        $this->exigerAdmin();
        $this->verifierCsrf();

        $cible = (int) $id;

        if ($cible === Auth::utilisateurId()) {
            Session::flash('danger', 'Impossible de supprimer ton propre compte.');
            Http::redirect('/admin');
        }

        $utilisateur = Administration::parId($cible);

        if ($utilisateur === null) {
            Session::flash('danger', 'Ce compte n\'existe pas.');
            Http::redirect('/admin');
        }

        Administration::supprimer($cible);

        Session::flash('success', 'Le compte « ' . $utilisateur['pseudo'] . ' » a été supprimé.');
        Http::redirect('/admin');
    }

    /** Réinitialise le mot de passe d'un compte. */
    public function reinitialiserMotDePasse(string $id): void
    {
        $this->exigerAdmin();
        $this->verifierCsrf();

        $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

        $validator = new Validator();
        $validator
            ->requis('mot_de_passe', $motDePasse, 'Saisis un nouveau mot de passe.')
            ->longueurMin('mot_de_passe', $motDePasse, 8, '8 caractères minimum.');

        if (!$validator->valide()) {
            Session::flash('danger', 'Mot de passe trop court (8 caractères minimum).');
            Http::redirect('/admin');
        }

        $utilisateur = Administration::parId((int) $id);

        if ($utilisateur === null) {
            Session::flash('danger', 'Ce compte n\'existe pas.');
            Http::redirect('/admin');
        }

        Administration::reinitialiserMotDePasse((int) $id, $motDePasse);

        Session::flash(
            'success',
            'Mot de passe de « ' . $utilisateur['pseudo'] . ' » réinitialisé. Pense à le lui communiquer.'
        );
        Http::redirect('/admin');
    }

    /** Promeut ou rétrograde un compte. */
    public function changerRole(string $id): void
    {
        $this->exigerAdmin();
        $this->verifierCsrf();

        $cible = (int) $id;

        if ($cible === Auth::utilisateurId()) {
            Session::flash('danger', 'Tu ne peux pas modifier ton propre rôle.');
            Http::redirect('/admin');
        }

        $utilisateur = Administration::parId($cible);

        if ($utilisateur === null) {
            Session::flash('danger', 'Ce compte n\'existe pas.');
            Http::redirect('/admin');
        }

        $nouveauRole = $utilisateur['role'] === 'admin' ? 'joueur' : 'admin';
        Administration::changerRole($cible, $nouveauRole);

        Session::flash(
            'success',
            '« ' . $utilisateur['pseudo'] . ' » est maintenant ' . $nouveauRole . '.'
        );
        Http::redirect('/admin');
    }

    // -----------------------------------------------------------------
    //  Garde-fous
    // -----------------------------------------------------------------

    private function exigerAdmin(): void
    {
        Auth::exigerConnexion();

        $id = Auth::utilisateurId();

        if ($id === null || !Administration::estAdmin($id)) {
            Session::flash('danger', 'Cette page est réservée aux administrateurs.');
            Http::redirect('/');
        }
    }

    private function verifierCsrf(): void
    {
        if (!Csrf::verifier($_POST['_csrf'] ?? null)) {
            Session::flash('danger', 'Session expirée. Merci de réessayer.');
            Http::redirect('/admin');
        }
    }
}
